<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\ArticleTranslation;
use App\Services\PublicApi\ArticleFeed;
use App\Services\PublicApi\PublicCache;
use App\Services\PublicApi\SeoBuilder;
use App\Support\InterfaceCatalog;
use App\Support\PublicUrl;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SearchController extends ApiController
{
    /** Built-in copy when the interface catalog has no "search.title" text. */
    private const LABEL = ['bn' => 'অনুসন্ধান', 'en' => 'Search'];

    /**
     * MySQL FULLTEXT word search (with a headline LIKE fallback for short or
     * partial words); plain LIKE on other databases. Newest first.
     */
    public function __invoke(Request $request, ArticleFeed $feed): JsonResponse
    {
        $locale = $this->locale($request);
        $paging = $this->paging($request);
        $term = Str::squish((string) $request->validate(['q' => ['required', 'string', 'min:2', 'max:100']])['q']);

        return $this->cached([PublicCache::ARTICLES], 'search', [$locale, mb_strtolower($term), $paging], function () use ($feed, $locale, $term, $paging): array {
            $articles = $feed->query($locale)
                ->whereHas('translations', fn (Builder $query) => $this->match($query->where('locale', $locale), $term))
                ->paginate($paging['per_page'], ['*'], 'page', $paging['page']);

            return [
                'data' => $feed->cards($articles->getCollection()),
                'meta' => [
                    'locale' => $locale,
                    'query' => $term,
                    'pagination' => $this->pagination($articles),
                    'seo' => $this->seo->build($locale, [
                        'path' => PublicUrl::search($locale),
                        'title' => app(InterfaceCatalog::class)->text('search.title', $locale, self::LABEL[$locale] ?? 'Search').': '.$term,
                        'robots' => SeoBuilder::ROBOTS_NOINDEX,
                    ]),
                ],
            ];
        });
    }

    /**
     * @param  Builder<ArticleTranslation>  $query
     */
    private function match(Builder $query, string $term): void
    {
        $like = '%'.addcslashes($term, '%_\\').'%';

        $query->where(function (Builder $inner) use ($term, $like): void {
            if ($inner->getModel()->getConnection()->getDriverName() === 'mysql' && mb_strlen($term) >= 3) {
                $inner->whereFullText(['title', 'summary', 'body'], $term)->orWhere('title', 'like', $like);

                return;
            }

            $inner->where('title', 'like', $like)
                ->orWhere('summary', 'like', $like)
                ->orWhere('body', 'like', $like);
        });
    }
}
