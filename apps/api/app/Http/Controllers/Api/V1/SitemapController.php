<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Article;
use App\Models\ArticleTranslation;
use App\Models\Author;
use App\Models\AuthorTranslation;
use App\Models\Category;
use App\Models\CategoryTranslation;
use App\Models\Gallery;
use App\Models\GalleryTranslation;
use App\Models\Page;
use App\Models\PageTranslation;
use App\Services\PublicApi\PublicCache;
use App\Support\Locales;
use App\Support\PublicUrl;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Data for the XML sitemaps Nuxt renders. Entries carry paths; Nuxt makes them absolute.
 */
class SitemapController extends ApiController
{
    /** URLs per article sitemap file (Google allows 50,000). */
    public const ARTICLES_PER_FILE = 5000;

    /** Google News only wants stories from the last two days, at most 1,000. */
    private const NEWS_HOURS = 48;

    private const NEWS_LIMIT = 1000;

    public function index(): JsonResponse
    {
        return $this->cached([PublicCache::ARTICLES], 'sitemap-index', [], fn (): array => [
            'data' => [
                'article_files' => max(1, (int) ceil($this->articleTranslations()->count() / self::ARTICLES_PER_FILE)),
            ],
        ]);
    }

    /**
     * Homes, categories, galleries and author pages.
     */
    public function pages(): JsonResponse
    {
        return $this->cached([PublicCache::GALLERIES], 'sitemap-pages', [], function (): array {
            $homes = array_combine(Locales::public(), array_map(PublicUrl::home(...), Locales::public()));
            $entries = array_map(fn (string $path) => ['path' => $path, 'lastmod' => null, 'alternates' => $homes], array_values($homes));

            $categories = Category::query()->active()->with('translations')->get();
            $galleries = Gallery::query()->published()->with('translations')->get();
            $pages = Page::query()->active()->with('translations')->get();
            $authors = Author::query()->where('is_active', true)->whereHas('articles', fn (Builder $query) => $query->published())->with('translations')->get();

            return [
                'data' => [
                    ...$entries,
                    ...$this->entries($categories, fn (CategoryTranslation $t) => PublicUrl::category($t->locale, $t->slug)),
                    ...$this->entries($galleries, fn (GalleryTranslation $t) => PublicUrl::gallery($t->locale, $t->slug)),
                    ...$this->entries($authors, fn (AuthorTranslation $t) => PublicUrl::author($t->locale, $t->slug)),
                    ...$this->entries($pages, fn (PageTranslation $t) => PublicUrl::page($t->locale, $t->slug)),
                ],
            ];
        });
    }

    public function articles(Request $request): JsonResponse
    {
        $request->validate(['page' => ['nullable', 'integer', 'min:1', 'max:1000']]);
        $page = max(1, $request->integer('page', 1));

        return $this->cached([PublicCache::ARTICLES], 'sitemap-articles', [$page], function () use ($page): array {
            $translations = $this->articleTranslations()
                ->with(['article.translations:id,article_id,locale,slug'])
                ->orderBy('article_translations.id')
                ->forPage($page, self::ARTICLES_PER_FILE)
                ->get(['article_translations.id', 'article_translations.article_id', 'article_translations.locale', 'article_translations.slug', 'article_translations.updated_at']);

            return [
                'data' => $translations->map(fn (ArticleTranslation $translation) => [
                    'path' => PublicUrl::article($translation->locale, $translation->slug),
                    'lastmod' => $this->lastModified($translation),
                    'alternates' => $this->articleAlternates($translation),
                ])->all(),
            ];
        });
    }

    /**
     * Google News sitemap: recent stories with title and publication date.
     */
    public function news(): JsonResponse
    {
        return $this->cached([PublicCache::ARTICLES], 'sitemap-news', [], function (): array {
            $translations = $this->articleTranslations()
                ->whereHas('article', fn (Builder $query) => $query->where('published_at', '>=', now()->subHours(self::NEWS_HOURS)))
                ->with('article:id,published_at')
                ->latest('article_translations.id')
                ->limit(self::NEWS_LIMIT)
                ->get(['article_translations.id', 'article_translations.article_id', 'article_translations.locale', 'article_translations.slug', 'article_translations.title']);

            return [
                'data' => $translations->map(fn (ArticleTranslation $translation) => [
                    'path' => PublicUrl::article($translation->locale, $translation->slug),
                    'language' => $translation->locale,
                    'title' => $translation->title,
                    'published_at' => $translation->article->published_at?->toIso8601String(),
                ])->all(),
            ];
        });
    }

    /**
     * @return Builder<ArticleTranslation>
     */
    private function articleTranslations(): Builder
    {
        return ArticleTranslation::query()
            ->whereIn('locale', Locales::public())
            ->whereHas('article', fn (Builder $query) => $query->published());
    }

    private function lastModified(ArticleTranslation $translation): ?string
    {
        return $translation->updated_at?->toIso8601String();
    }

    /**
     * @return array<string, string>
     */
    private function articleAlternates(ArticleTranslation $translation): array
    {
        return $translation->article->translations
            ->mapWithKeys(fn (ArticleTranslation $row) => [$row->locale => PublicUrl::article($row->locale, $row->slug)])
            ->all();
    }

    /**
     * One entry per translation, each listing its sibling translations.
     *
     * @template TModel of Model
     *
     * @param  Collection<int, TModel>  $models
     * @param  callable(mixed): string  $path
     * @return list<array{path: string, lastmod: string|null, alternates: array<string, string>}>
     */
    private function entries(Collection $models, callable $path): array
    {
        $entries = [];

        foreach ($models as $model) {
            /** @var \Illuminate\Support\Collection<int, Model> $translations */
            $translations = $model->getRelation('translations');
            $alternates = $translations->mapWithKeys(fn (Model $t) => [(string) $t->getAttribute('locale') => $path($t)])->all();

            foreach ($alternates as $url) {
                $entries[] = ['path' => $url, 'lastmod' => $model->getAttribute('updated_at')?->toIso8601String(), 'alternates' => $alternates];
            }
        }

        return $entries;
    }
}
