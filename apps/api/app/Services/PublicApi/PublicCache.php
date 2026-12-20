<?php

namespace App\Services\PublicApi;

use App\Enums\ArticleStatus;
use App\Jobs\WarmPublicCache;
use App\Models\Advertisement;
use App\Models\Article;
use App\Models\ArticleTranslation;
use App\Models\Banner;
use App\Models\Gallery;
use App\Models\GalleryItem;
use App\Models\GalleryTranslation;
use App\Models\HomepageSection;
use Closure;
use Illuminate\Cache\Repository;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Tagged cache for public API payloads, purged when content changes.
 *
 * Tags: every entry carries ROOT; article lists carry ARTICLES; an article page
 * carries article:{id}. Rare, wide-reaching edits (categories, authors, SEO
 * defaults, media metadata) flush ROOT.
 */
class PublicCache
{
    public const ROOT = 'public-api';

    public const ARTICLES = 'articles';

    public const HOME = 'home';

    public const GALLERIES = 'galleries';

    public const ADS = 'ads';

    public static function article(int $id): string
    {
        return "article:{$id}";
    }

    /**
     * @template TValue
     *
     * @param  list<string>  $tags
     * @param  Closure(): TValue  $callback
     * @return TValue
     */
    public function remember(array $tags, string $key, Closure $callback): mixed
    {
        $ttl = (int) config('news.cache.ttl');
        $store = $this->store();

        if ($ttl <= 0 || ! $store->supportsTags()) {
            return $callback();
        }

        return $store->tags([self::ROOT, ...$tags])->remember(config('news.cache.prefix').':'.$key, $ttl, $callback);
    }

    /**
     * @param  list<string>  $tags
     */
    public function flush(array $tags): void
    {
        $store = $this->store();

        if ($store->supportsTags()) {
            $store->tags($tags)->flush();

            if (config('news.cache.warm_after_purge')) {
                WarmPublicCache::dispatch();
            }
        }

        app(FrontendCache::class)->purgeSoon();
    }

    /**
     * Flush what a model change affects, once the surrounding transaction commits.
     */
    public function purgeFor(Model $model): void
    {
        $tags = $this->tagsFor($model);

        if ($tags !== []) {
            DB::afterCommit(fn () => $this->flush($tags));
        }
    }

    /**
     * @return list<string>
     */
    private function tagsFor(Model $model): array
    {
        return match (true) {
            $model instanceof Article => $this->wasPublic($model) ? [self::ARTICLES, self::article($model->id)] : [],
            $model instanceof ArticleTranslation => $this->articleIsPublic($model->article_id)
                ? [self::ARTICLES, self::article($model->article_id)]
                : [],
            $model instanceof Gallery, $model instanceof GalleryTranslation, $model instanceof GalleryItem => [self::GALLERIES],
            $model instanceof Banner, $model instanceof Advertisement => [self::ADS],
            $model instanceof HomepageSection => [self::HOME],
            default => [self::ROOT],
        };
    }

    /**
     * Drafts never reach the public API, so editing one leaves the cache alone.
     */
    private function wasPublic(Article $article): bool
    {
        return $article->status === ArticleStatus::PUBLISHED
            || $article->getOriginal('status') === ArticleStatus::PUBLISHED;
    }

    private function articleIsPublic(int $articleId): bool
    {
        return Article::withTrashed()->whereKey($articleId)->where('status', ArticleStatus::PUBLISHED)->exists();
    }

    private function store(): Repository
    {
        /** @var Repository $store */
        $store = Cache::store();

        return $store;
    }
}
