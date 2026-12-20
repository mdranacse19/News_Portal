<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\V1\CategoryResource;
use App\Models\Category;
use App\Models\CategoryTranslation;
use App\Services\PublicApi\ArticleFeed;
use App\Services\PublicApi\Breadcrumbs;
use App\Services\PublicApi\PublicCache;
use App\Support\PublicUrl;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CategoryController extends ApiController
{
    /**
     * Active categories as a tree (for menus). Categories without a version in
     * this locale are left out, together with their children.
     */
    public function index(Request $request): JsonResponse
    {
        $locale = $this->locale($request);

        return $this->cached([], 'categories', [$locale], function () use ($locale, $request): array {
            $categories = Category::query()
                ->active()
                ->with('translations')
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();

            return [
                'data' => $this->branch($categories, null, $request),
                'meta' => ['locale' => $locale],
            ];
        });
    }

    public function show(Request $request, string $slug, ArticleFeed $feed): JsonResponse
    {
        $locale = $this->locale($request);
        $paging = $this->paging($request);
        $category = Category::query()->active()->whereCurrentOrOldSlug($slug, $locale)->firstOrFail();

        return $this->cached([PublicCache::ARTICLES], 'category', [$category->id, $locale, $paging], function () use ($category, $locale, $paging, $feed, $request): array {
            $category->load(['translations', 'parent.translations', 'children' => fn ($query) => $query->active()->with('translations')]);

            /** @var CategoryTranslation $translation */
            $translation = $category->translation($locale, false);
            $articles = $feed->query($locale)
                ->whereIn('category_id', [$category->id, ...$category->descendantIds()])
                ->paginate($paging['per_page'], ['*'], 'page', $paging['page']);

            return [
                'data' => [
                    ...(new CategoryResource($category))->resolve($request),
                    'children' => $category->children
                        ->map(fn (Category $child) => CategoryResource::reference($child, $locale))
                        ->filter()
                        ->values()
                        ->all(),
                    'alternates' => $this->alternates($category),
                ],
                'articles' => [
                    'data' => $feed->cards($articles->getCollection()),
                    'pagination' => $this->pagination($articles),
                ],
                'meta' => [
                    'locale' => $locale,
                    'breadcrumbs' => Breadcrumbs::category($category, $locale),
                    'seo' => $this->seo->build($locale, [
                        'path' => PublicUrl::category($locale, $translation->slug),
                        'title' => $translation->seo_title ?: $translation->name,
                        'description' => $translation->seo_description ?: $translation->description,
                        'alternates' => $this->alternates($category),
                        ...$this->pageSeo($paging['page']),
                    ]),
                ],
            ];
        });
    }

    /**
     * @param  Collection<int, Category>  $categories
     * @return list<array<string, mixed>>
     */
    private function branch(Collection $categories, ?int $parentId, Request $request): array
    {
        $locale = $this->locale($request);
        $nodes = [];

        foreach ($categories->where('parent_id', '===', $parentId) as $category) {
            if ($category->translation($locale, false) === null) {
                continue;
            }

            $nodes[] = [
                ...(new CategoryResource($category))->resolve($request),
                'children' => $this->branch($categories, $category->id, $request),
            ];
        }

        return $nodes;
    }

    /**
     * @return array<string, string>
     */
    private function alternates(Category $category): array
    {
        return $category->translations
            ->mapWithKeys(fn (CategoryTranslation $translation) => [
                $translation->locale => PublicUrl::category($translation->locale, $translation->slug),
            ])
            ->all();
    }
}
