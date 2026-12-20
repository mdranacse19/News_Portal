<?php

namespace App\Http\Controllers\Dashboard\Content;

use App\Http\Controllers\Controller;
use App\Http\Requests\TagRequest;
use App\Models\Tag;
use App\Support\Locales;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class TagController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Tag::class);

        $search = $request->string('search')->trim()->value();
        $trashed = $request->boolean('trashed');

        $tags = Tag::query()
            ->with('translations')
            ->withCount('articles')
            ->when($trashed, fn (Builder $query) => $query->onlyTrashed())
            ->searchTranslations($search)
            ->latest('id')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Tag $tag): array => [
                'id' => $tag->id,
                'translations' => $tag->translationsForForm(['name', 'slug']),
                'articles_count' => $tag->articles_count ?? 0,
            ]);

        return Inertia::render('dashboard/tags/Index', [
            'tags' => $tags,
            'filters' => ['search' => $search, 'trashed' => $trashed],
        ]);
    }

    /**
     * Autocomplete for the article editor.
     */
    public function search(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Tag::class);

        $term = $request->string('q')->trim()->value();

        $tags = Tag::query()
            ->with('translations')
            ->when($term !== '', fn (Builder $query) => $query->searchTranslations($term))
            ->latest('id')
            ->limit(15)
            ->get()
            ->map(fn (Tag $tag): array => self::option($tag));

        return response()->json(['data' => $tags]);
    }

    public function store(TagRequest $request): RedirectResponse
    {
        $tag = DB::transaction(function () use ($request): Tag {
            $tag = Tag::query()->create();
            $tag->syncTranslations($request->translationsFor('tag_translations', 'tag_id', $tag->id, 'name'), 'name');

            return $tag;
        });

        $this->toast('Tag "'.self::option($tag)['label'].'" was created.');

        return back();
    }

    public function update(TagRequest $request, Tag $tag): RedirectResponse
    {
        DB::transaction(fn () => $tag->syncTranslations(
            $request->translationsFor('tag_translations', 'tag_id', $tag->id, 'name'),
            'name',
        ));

        $this->toast('Tag was saved.');

        return back();
    }

    public function destroy(Tag $tag): RedirectResponse
    {
        Gate::authorize('delete', $tag);

        $tag->delete();

        $this->toast('Tag was moved to trash. Stories no longer show it; restore it from Show trash.');

        return back();
    }

    public function restore(int $id): RedirectResponse
    {
        $tag = Tag::onlyTrashed()->findOrFail($id);
        Gate::authorize('restore', $tag);

        $tag->restore();

        $this->toast('Tag was restored.');

        return back();
    }

    /**
     * @return array{value: int, label: string}
     */
    public static function option(Tag $tag): array
    {
        $labels = [];

        foreach (Locales::all() as $locale) {
            $name = $tag->translation($locale, false)?->getAttribute('name');

            if ($name) {
                $labels[] = $name;
            }
        }

        return ['value' => $tag->id, 'label' => implode(' / ', $labels) ?: "#{$tag->id}"];
    }
}
