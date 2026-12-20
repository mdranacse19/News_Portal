<?php

namespace App\Http\Controllers\Dashboard\Content;

use App\Http\Controllers\Controller;
use App\Http\Requests\PageRequest;
use App\Models\Page;
use App\Models\PageTranslation;
use App\Support\DefaultPages;
use App\Support\PublicUrl;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Stevebauman\Purify\Facades\Purify;

class PageController extends Controller
{
    private const FIELDS = ['title', 'slug', 'body', 'seo_description'];

    public function index(): Response
    {
        Gate::authorize('viewAny', Page::class);

        $pages = Page::query()
            ->with('translations')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (Page $page): array => [
                'id' => $page->id,
                'key' => $page->key,
                'translations' => $page->translationsForForm(['title', 'slug']),
                'is_active' => $page->is_active,
                'show_in_footer' => $page->show_in_footer,
                'is_placeholder' => $page->translations->contains(fn (PageTranslation $row) => DefaultPages::isPlaceholder($row->body)),
                'url' => ($translation = $page->translation()) ? PublicUrl::absolute(PublicUrl::page($translation->locale, $translation->slug)) : null,
                'updated_at' => $page->updated_at?->toIso8601String(),
            ]);

        return Inertia::render('dashboard/pages/Index', ['pages' => $pages]);
    }

    public function create(): Response
    {
        Gate::authorize('create', Page::class);

        return Inertia::render('dashboard/pages/Create');
    }

    public function store(PageRequest $request): RedirectResponse
    {
        $page = DB::transaction(function () use ($request): Page {
            $page = Page::query()->create($this->attributes($request));
            $page->syncTranslations($this->translations($request, null), 'title');

            return $page;
        });

        $this->toast(($page->translated('title') ?? 'The page').' was added.');

        return to_route('pages.index');
    }

    public function edit(Page $page): Response
    {
        Gate::authorize('update', $page);

        return Inertia::render('dashboard/pages/Edit', [
            'page' => [
                'id' => $page->id,
                'key' => $page->key,
                'is_active' => $page->is_active,
                'show_in_footer' => $page->show_in_footer,
                'sort_order' => $page->sort_order,
                'translations' => $page->translationsForForm(self::FIELDS),
            ],
        ]);
    }

    public function update(PageRequest $request, Page $page): RedirectResponse
    {
        DB::transaction(function () use ($request, $page): void {
            $page->update($this->attributes($request));
            $page->syncTranslations($this->translations($request, $page->id), 'title');
        });

        $this->toast(($page->refresh()->translated('title') ?? 'The page').' was saved.');

        return to_route('pages.index');
    }

    public function destroy(Page $page): RedirectResponse
    {
        Gate::authorize('delete', $page);

        $page->delete();

        $this->toast('The page was deleted. Its footer link is gone too.');

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    private function attributes(PageRequest $request): array
    {
        return [
            'is_active' => $request->boolean('is_active', true),
            'show_in_footer' => $request->boolean('show_in_footer', true),
            'sort_order' => (int) ($request->validated('sort_order') ?? 0),
        ];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function translations(PageRequest $request, ?int $pageId): array
    {
        $rows = $request->translationsFor('page_translations', 'page_id', $pageId, 'title');

        foreach ($rows as $locale => $row) {
            if (isset($row['body'])) {
                $rows[$locale]['body'] = Purify::config('article')->clean((string) $row['body']);
            }
        }

        return $rows;
    }
}
