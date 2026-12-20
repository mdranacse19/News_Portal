<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\V1\TagResource;
use App\Models\Tag;
use App\Models\TagTranslation;
use App\Services\PublicApi\ArticleFeed;
use App\Services\PublicApi\PublicCache;
use App\Support\PublicUrl;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TagController extends ApiController
{
    public function show(Request $request, string $slug, ArticleFeed $feed): JsonResponse
    {
        $locale = $this->locale($request);
        $paging = $this->paging($request);
        $tag = Tag::query()->whereCurrentOrOldSlug($slug, $locale)->with('translations')->firstOrFail();

        return $this->cached([PublicCache::ARTICLES], 'tag', [$tag->id, $locale, $paging], function () use ($tag, $locale, $paging, $feed): array {
            $reference = TagResource::reference($tag, $locale);

            abort_if($reference === null, 404);

            $alternates = $tag->translations
                ->mapWithKeys(fn (TagTranslation $translation) => [$translation->locale => PublicUrl::tag($translation->locale, $translation->slug)])
                ->all();
            $articles = $feed->query($locale)
                ->whereHas('tags', fn (Builder $query) => $query->whereKey($tag->id))
                ->paginate($paging['per_page'], ['*'], 'page', $paging['page']);

            return [
                'data' => [...$reference, 'alternates' => $alternates],
                'articles' => [
                    'data' => $feed->cards($articles->getCollection()),
                    'pagination' => $this->pagination($articles),
                ],
                'meta' => [
                    'locale' => $locale,
                    'seo' => $this->seo->build($locale, [
                        'path' => $reference['url'],
                        'title' => $reference['name'],
                        'alternates' => $alternates,
                        ...$this->pageSeo($paging['page']),
                    ]),
                ],
            ];
        });
    }
}
