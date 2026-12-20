<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\V1\ArticleResource;
use App\Http\Resources\V1\AuthorResource;
use App\Http\Resources\V1\MediaPayload;
use App\Models\Article;
use App\Models\Author;
use App\Models\Category;
use App\Models\Tag;
use App\Models\TagTranslation;
use App\Services\PublicApi\ArticleFeed;
use App\Services\PublicApi\Breadcrumbs;
use App\Services\PublicApi\PublicCache;
use App\Services\PublicApi\SeoBuilder;
use App\Support\PublicUrl;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

class ArticleController extends ApiController
{
    private const RELATED = 6;

    private const VIEW_WINDOW_MINUTES = 30;

    /**
     * Filterable article list: ?category=&tag=&author= (slugs), featured, breaking, video, exclude=1,2.
     */
    public function index(Request $request, ArticleFeed $feed): JsonResponse
    {
        $locale = $this->locale($request);
        $paging = $this->paging($request);
        $filters = $request->validate([
            'category' => ['nullable', 'string', 'max:190'],
            'tag' => ['nullable', 'string', 'max:190'],
            'author' => ['nullable', 'string', 'max:190'],
            'featured' => ['nullable', 'boolean'],
            'breaking' => ['nullable', 'boolean'],
            'video' => ['nullable', 'boolean'],
            'exclude' => ['nullable', 'string', 'max:200', 'regex:/^\d+(,\d+)*$/'],
        ]);

        return $this->cached([PublicCache::ARTICLES], 'articles', [$locale, $paging, $filters], function () use ($feed, $locale, $paging, $filters): array {
            $query = $feed->query($locale);
            $this->applyFilters($query, $filters, $locale);
            $articles = $query->paginate($paging['per_page'], ['*'], 'page', $paging['page']);

            return [
                'data' => $feed->cards($articles->getCollection()),
                'meta' => ['locale' => $locale, 'pagination' => $this->pagination($articles)],
            ];
        });
    }

    public function show(Request $request, string $slug, ArticleFeed $feed): JsonResponse
    {
        $locale = $this->locale($request);
        $id = Article::query()->published()->whereCurrentOrOldSlug($slug, $locale)->firstOrFail(['id'])->id;

        return $this->cached([PublicCache::article($id)], 'article', [$id, $locale], function () use ($id, $locale, $feed, $request): array {
            $article = Article::query()->with(ArticleResource::RELATIONS)->findOrFail($id);

            return [
                'data' => (new ArticleResource($article))->resolve($request),
                'related' => $feed->cards($feed->related($article, $locale, self::RELATED)),
                'meta' => $this->pageMeta($article, $locale),
            ];
        });
    }

    /**
     * Unpublished article opened from the admin "Preview" button. Never cached.
     */
    public function preview(Request $request, string $token): JsonResponse
    {
        $locale = $this->locale($request);
        $article = Article::query()->where('preview_token', $token)->with(ArticleResource::RELATIONS)->firstOrFail();
        $meta = $this->pageMeta($article, $locale);
        $meta['seo']['robots'] = 'noindex, nofollow';

        return $this->json([
            'data' => (new ArticleResource($article))->resolve($request),
            'related' => [],
            'meta' => [...$meta, 'preview' => true],
        ]);
    }

    /**
     * Count a read. Repeat hits from the same visitor within the window are ignored.
     */
    public function view(Request $request, int $article): Response
    {
        $id = Article::query()->published()->whereKey($article)->firstOrFail(['id'])->id;
        $visitor = sha1($request->ip().'|'.$request->userAgent());

        if (Cache::add("article-view:{$id}:{$visitor}", true, now()->addMinutes(self::VIEW_WINDOW_MINUTES))) {
            Article::query()->whereKey($id)->toBase()->increment('view_count');
        }

        return response()->noContent();
    }

    /**
     * @return array<string, mixed>
     */
    private function pageMeta(Article $article, string $locale): array
    {
        $translation = $article->translation($locale);
        $byline = AuthorResource::reference($article->author, $locale);

        return [
            'locale' => $locale,
            'breadcrumbs' => Breadcrumbs::category($article->category, $locale),
            'seo' => $this->seo->build($locale, [
                'path' => PublicUrl::article($locale, (string) $translation?->slug),
                'title' => $translation?->seo_title ?: $translation?->title,
                'description' => $translation?->seo_description ?: ($translation?->summary ?: $translation?->body),
                'type' => 'article',
                'image' => MediaPayload::og($article->featuredMedia, $locale),
                'alternates' => ArticleResource::alternates($article),
                'robots' => SeoBuilder::ROBOTS_INDEX,
                'article' => [
                    'published_time' => $article->published_at?->toIso8601String(),
                    'modified_time' => $article->updated_at?->toIso8601String(),
                    'section' => $article->category?->translation($locale, false)?->name,
                    'tags' => $article->tags
                        ->map(fn (Tag $tag) => $tag->translation($locale, false))
                        ->filter()
                        ->map(fn (TagTranslation $tag) => $tag->name)
                        ->values()
                        ->all(),
                    'author' => $byline['name'] ?? null,
                    'author_url' => isset($byline['url']) ? PublicUrl::absolute($byline['url']) : null,
                ],
            ]),
        ];
    }

    /**
     * @param  Builder<Article>  $query
     * @param  array<string, mixed>  $filters
     */
    private function applyFilters(Builder $query, array $filters, string $locale): void
    {
        if (filled($filters['category'] ?? null)) {
            $category = Category::query()->active()->whereTranslatedSlug((string) $filters['category'], $locale)->first();
            $query->whereIn('category_id', $category === null ? [] : [$category->id, ...$category->descendantIds()]);
        }

        if (filled($filters['tag'] ?? null)) {
            $tagId = Tag::query()->whereTranslatedSlug((string) $filters['tag'], $locale)->value('id');
            $query->whereHas('tags', fn (Builder $inner) => $inner->whereKey($tagId ?? 0));
        }

        if (filled($filters['author'] ?? null)) {
            $authorId = Author::query()->where('is_active', true)->whereTranslatedSlug((string) $filters['author'], $locale)->value('id');
            $query->where('author_id', $authorId ?? 0);
        }

        if (isset($filters['featured'])) {
            $query->where('is_featured', (bool) $filters['featured']);
        }

        if (isset($filters['breaking'])) {
            $query->where('is_breaking', (bool) $filters['breaking']);
        }

        if (isset($filters['video']) && (bool) $filters['video']) {
            $query->where(fn (Builder $inner) => $inner->whereNotNull('video_provider')->orWhereNotNull('video_media_id'));
        } elseif (isset($filters['video'])) {
            $query->whereNull('video_provider')->whereNull('video_media_id');
        }

        if (filled($filters['exclude'] ?? null)) {
            $query->whereKeyNot(array_map('intval', explode(',', (string) $filters['exclude'])));
        }
    }
}
