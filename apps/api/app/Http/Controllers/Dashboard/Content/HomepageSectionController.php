<?php

namespace App\Http\Controllers\Dashboard\Content;

use App\Enums\HomepageSectionType;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\HomepageSection;
use App\Support\Locales;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Editor-arranged blocks below the homepage lead (category rows, video,
 * galleries...). The lead story, breaking strip and latest list are automatic.
 */
class HomepageSectionController extends Controller
{
    public const LAYOUTS = ['grid', 'list'];

    public function index(): Response
    {
        Gate::authorize('homepage_section_access');

        $sections = HomepageSection::query()
            ->with('category.translations')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (HomepageSection $section): array => [
                'id' => $section->id,
                'type' => $section->type->value,
                'type_label' => $section->type->label(),
                'title' => array_merge(array_fill_keys(Locales::all(), null), $section->title ?? []),
                'category_id' => $section->category_id,
                'category' => $section->category?->translated('name'),
                'limit' => (int) ($section->settings['limit'] ?? 6),
                'layout' => $section->settings['layout'] ?? 'grid',
                'is_active' => $section->is_active,
            ]);

        return Inertia::render('dashboard/homepage/Index', [
            'sections' => $sections,
            'types' => HomepageSectionType::options(),
            'layouts' => array_map(fn (string $layout) => ['value' => $layout, 'label' => ucfirst($layout)], self::LAYOUTS),
            'categories' => Category::query()
                ->active()
                ->with('translations')
                ->orderBy('sort_order')
                ->get()
                ->map(fn (Category $category) => ['value' => $category->id, 'label' => (string) $category->translated('name')])
                ->values(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('homepage_section_update');

        HomepageSection::query()->create([
            ...$this->validated($request),
            'sort_order' => (int) HomepageSection::query()->max('sort_order') + 1,
        ]);

        $this->toast('Section was added to the homepage.');

        return back();
    }

    public function update(Request $request, HomepageSection $section): RedirectResponse
    {
        Gate::authorize('homepage_section_update');

        $section->update($this->validated($request));

        $this->toast('Section was saved.');

        return back();
    }

    public function destroy(HomepageSection $section): RedirectResponse
    {
        Gate::authorize('homepage_section_update');

        $section->delete();

        $this->toast('Section was removed from the homepage.');

        return back();
    }

    /**
     * Save a new order (ids top to bottom).
     */
    public function reorder(Request $request): RedirectResponse
    {
        Gate::authorize('homepage_section_update');

        $ids = $request->validate([
            'ids' => ['required', 'array', 'max:100'],
            'ids.*' => ['integer', 'distinct', Rule::exists('homepage_sections', 'id')],
        ])['ids'];

        DB::transaction(function () use ($ids): void {
            foreach (array_values($ids) as $position => $id) {
                HomepageSection::query()->whereKey($id)->first()?->update(['sort_order' => $position]);
            }
        });

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        $rules = [
            'type' => ['required', Rule::enum(HomepageSectionType::class)],
            'category_id' => ['exclude_unless:type,category', 'required', 'integer', Rule::exists('categories', 'id')],
            'limit' => ['required', 'integer', 'min:1', 'max:20'],
            'layout' => ['required', Rule::in(self::LAYOUTS)],
            'is_active' => ['boolean'],
            'title' => ['nullable', 'array'],
        ];

        foreach (Locales::all() as $locale) {
            $rules["title.{$locale}"] = ['nullable', 'string', 'max:120'];
        }

        $data = $request->validate($rules);
        $type = HomepageSectionType::from($data['type']);
        $title = array_filter((array) ($data['title'] ?? []), fn (mixed $text) => filled($text));

        return [
            'type' => $type,
            'category_id' => $data['category_id'] ?? null,
            'title' => $title ?: null,
            'settings' => ['limit' => (int) $data['limit'], 'layout' => $data['layout']],
            'is_active' => $request->boolean('is_active'),
        ];
    }
}
