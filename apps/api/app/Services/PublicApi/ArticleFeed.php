<?php

namespace App\Services\PublicApi;

use App\Http\Resources\V1\ArticleCardResource;
use App\Models\Article;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Published articles that exist in a locale, loaded for cards (no body text).
 */
class ArticleFeed
{
    private const CARD_COLUMNS = ['id', 'article_id', 'locale', 'title', 'slug', 'kicker', 'summary'];

    private const POPULAR_WINDOW_DAYS = 7;

    /**
     * @return Builder<Article>
     */
    public function query(string $locale): Builder
    {
        return Article::query()
            ->published()
            ->whereHas('translations', fn (Builder $query) => $query->where('locale', $locale))
            ->with([
                'translations' => fn ($query) => $query->where('locale', $locale)->select(self::CARD_COLUMNS),
                'category.translations',
                'featuredMedia',
            ])
            ->orderByDesc('published_at')
            ->orderByDesc('id');
    }

    /**
     * Most read in the last week, topped up with all-time most read.
     *
     * @return Collection<int, Article>
     */
    public function popular(string $locale, int $limit): Collection
    {
        $recent = $this->byViews($this->query($locale)->where('published_at', '>=', now()->subDays(self::POPULAR_WINDOW_DAYS)))
            ->limit($limit)
            ->get();

        if ($recent->count() >= $limit) {
            return $recent;
        }

        $older = $this->byViews($this->query($locale)->whereKeyNot($recent->modelKeys()))
            ->limit($limit - $recent->count())
            ->get();

        return $recent->concat($older)->values();
    }

    /**
     * Same category first, then the latest news.
     *
     * @return Collection<int, Article>
     */
    public function related(Article $article, string $locale, int $limit): Collection
    {
        $related = $article->category_id === null
            ? new Collection
            : $this->query($locale)->where('category_id', $article->category_id)->whereKeyNot($article->id)->limit($limit)->get();

        if ($related->count() >= $limit) {
            return $related;
        }

        $latest = $this->query($locale)
            ->whereKeyNot([$article->id, ...$related->modelKeys()])
            ->limit($limit - $related->count())
            ->get();

        return $related->concat($latest)->values();
    }

    /**
     * @param  iterable<int, Article>  $articles
     * @return list<array<string, mixed>>
     */
    public function cards(iterable $articles): array
    {
        /** @var list<array<string, mixed>> $cards */
        $cards = ArticleCardResource::collection(collect($articles))->resolve();

        return $cards;
    }

    /**
     * @param  Builder<Article>  $query
     * @return Builder<Article>
     */
    private function byViews(Builder $query): Builder
    {
        return $query->reorder()->orderByDesc('view_count')->orderByDesc('published_at')->orderByDesc('id');
    }
}
