<?php

namespace App\Http\Controllers\Dashboard\Content;

use App\Http\Controllers\Controller;
use App\Http\Requests\CategoryRequest;
use App\Models\Article;
use App\Models\Category;
use App\Models\CategoryTranslation;
use App\Services\PublicApi\PublicCache;
use App\Support\Locales;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class CategoryController extends Controller
{
    private const FIELDS = ['name', 'slug', 'description', 'seo_title', 'seo_description'];

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Category::class);

        $trashed = $request->boolean('trashed');

        $categories = Category::query()
            ->with('translations')
            ->withCount('articles')
            ->when($trashed, fn ($query) => $query->onlyTrashed())
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $rows = $trashed
            ? $categories->map(fn (Category $category): array => $this->row($category, 0))->all()
            : $this->flattenTree($categories);

        return Inertia::render('dashboard/categories/Index', [
            'categories' => $rows,
            'filters' => ['trashed' => $trashed],
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', Category::class);

        return Inertia::render('dashboard/categories/Create', [
            'parents' => $this->parentOptions(),
        ]);
    }

    public function store(CategoryRequest $request): RedirectResponse
    {
        $category = DB::transaction(function () use ($request): Category {
            $category = Category::query()->create($this->attributes($request));
            $category->syncTranslations($request->translationsFor('category_translations', 'category_id', $category->id, 'name'), 'name');

            return $category;
        });

        $this->toast("{$this->name($category)} was created.");

        return to_route('categories.index');
    }

    public function edit(Category $category): Response
    {
        Gate::authorize('update', $category);

        return Inertia::render('dashboard/categories/Edit', [
            'category' => [
                'id' => $category->id,
                'parent_id' => $category->parent_id,
                'sort_order' => $category->sort_order,
                'is_active' => $category->is_active,
                'show_in_menu' => $category->show_in_menu,
                'color' => $category->color,
                'translations' => $category->translationsForForm(self::FIELDS),
            ],
            'parents' => $this->parentOptions($category),
        ]);
    }

    public function update(CategoryRequest $request, Category $category): RedirectResponse
    {
        DB::transaction(function () use ($request, $category): void {
            $category->update($this->attributes($request));
            $category->syncTranslations($request->translationsFor('category_translations', 'category_id', $category->id, 'name'), 'name');
        });

        $this->toast("{$this->name($category->refresh())} was saved.");

        return to_route('categories.index');
    }

    public function destroy(Request $request, Category $category): RedirectResponse
    {
        Gate::authorize('delete', $category);

        if ($category->children()->exists()) {
            $this->toast('Move or delete its subcategories first.', 'error');

            return back();
        }

        $articles = $category->articles()->count();

        if ($articles === 0) {
            $category->delete();
            $this->toast("{$this->name($category)} was moved to trash.");

            return back();
        }

        $target = Category::query()
            ->whereKey($request->integer('move_to'))
            ->whereKeyNot($category->id)
            ->first();

        if ($target === null) {
            $this->toast("Choose where its {$articles} ".str('story')->plural($articles).' should go first.', 'error');

            return back();
        }

        DB::transaction(function () use ($category, $target): void {
            Article::withTrashed()->where('category_id', $category->id)->update(['category_id' => $target->id]);
            $category->delete();
        });

        app(PublicCache::class)->flush([PublicCache::ROOT]);

        $stories = $articles === 1 ? 'Its story now appears' : "Its {$articles} stories now appear";
        $this->toast("{$this->name($category)} was moved to trash. {$stories} under {$this->name($target)}.");

        return back();
    }

    public function restore(int $id): RedirectResponse
    {
        $category = Category::onlyTrashed()->findOrFail($id);
        Gate::authorize('restore', $category);

        if ($category->parent_id !== null && ! Category::query()->whereKey($category->parent_id)->exists()) {
            $category->parent_id = null;
        }

        $category->restore();

        $this->toast("{$this->name($category)} was restored.");

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    private function attributes(CategoryRequest $request): array
    {
        return [
            'parent_id' => $request->validated('parent_id'),
            'sort_order' => (int) ($request->validated('sort_order') ?? 0),
            'is_active' => $request->boolean('is_active', true),
            'show_in_menu' => $request->boolean('show_in_menu', true),
            'color' => $request->validated('color'),
        ];
    }

    /**
     * Depth-first order so children follow their parent.
     *
     * @param  Collection<int, Category>  $categories
     * @return list<array<string, mixed>>
     */
    private function flattenTree(Collection $categories, ?int $parentId = null, int $depth = 0): array
    {
        $rows = [];

        foreach ($categories->where('parent_id', $parentId) as $category) {
            $rows[] = $this->row($category, $depth);
            $rows = [...$rows, ...$this->flattenTree($categories, $category->id, $depth + 1)];
        }

        return $rows;
    }

    /**
     * @return array<string, mixed>
     */
    private function row(Category $category, int $depth): array
    {
        $names = [];
        $slugs = [];

        foreach (Locales::all() as $locale) {
            /** @var CategoryTranslation|null $translation */
            $translation = $category->translation($locale, false);
            $names[$locale] = $translation?->name;
            $slugs[$locale] = $translation?->slug;
        }

        return [
            'id' => $category->id,
            'depth' => $depth,
            'names' => $names,
            'slugs' => $slugs,
            'is_active' => $category->is_active,
            'show_in_menu' => $category->show_in_menu,
            'color' => $category->color,
            'sort_order' => $category->sort_order,
            'articles_count' => $category->articles_count ?? 0,
        ];
    }

    /**
     * @return list<array{value: int, label: string}>
     */
    private function parentOptions(?Category $except = null): array
    {
        $excluded = $except ? [$except->id, ...$except->descendantIds()] : [];
        $categories = Category::query()->with('translations')->orderBy('sort_order')->orderBy('id')->get();

        return array_values(array_map(
            fn (array $row): array => ['value' => $row['id'], 'label' => str_repeat('— ', $row['depth']).$row['label']],
            array_filter(
                $this->optionTree($categories),
                fn (array $row): bool => ! in_array($row['id'], $excluded, true),
            ),
        ));
    }

    /**
     * @param  Collection<int, Category>  $categories
     * @return list<array{id: int, depth: int, label: string}>
     */
    private function optionTree(Collection $categories, ?int $parentId = null, int $depth = 0): array
    {
        $rows = [];

        foreach ($categories->where('parent_id', $parentId) as $category) {
            $rows[] = ['id' => $category->id, 'depth' => $depth, 'label' => $this->name($category)];
            $rows = [...$rows, ...$this->optionTree($categories, $category->id, $depth + 1)];
        }

        return $rows;
    }

    private function name(Category $category): string
    {
        return (string) ($category->translated('name') ?? "Category #{$category->id}");
    }
}
