<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\V1\AuthorResource;
use App\Http\Resources\V1\MediaPayload;
use App\Models\Author;
use App\Models\AuthorTranslation;
use App\Services\PublicApi\ArticleFeed;
use App\Services\PublicApi\PublicCache;
use App\Support\PublicUrl;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthorController extends ApiController
{
    public function show(Request $request, string $slug, ArticleFeed $feed): JsonResponse
    {
        $locale = $this->locale($request);
        $paging = $this->paging($request);
        $author = Author::query()->where('is_active', true)->whereCurrentOrOldSlug($slug, $locale)->firstOrFail();

        return $this->cached([PublicCache::ARTICLES], 'author', [$author->id, $locale, $paging], function () use ($author, $locale, $paging, $feed, $request): array {
            $author->load(['translations', 'photo']);

            /** @var AuthorTranslation $translation */
            $translation = $author->translation($locale, false);
            $alternates = $author->translations
                ->mapWithKeys(fn (AuthorTranslation $row) => [$row->locale => PublicUrl::author($row->locale, $row->slug)])
                ->all();
            $articles = $feed->query($locale)
                ->where('author_id', $author->id)
                ->paginate($paging['per_page'], ['*'], 'page', $paging['page']);

            return [
                'data' => [...(new AuthorResource($author))->resolve($request), 'alternates' => $alternates],
                'articles' => [
                    'data' => $feed->cards($articles->getCollection()),
                    'pagination' => $this->pagination($articles),
                ],
                'meta' => [
                    'locale' => $locale,
                    'seo' => $this->seo->build($locale, [
                        'path' => PublicUrl::author($locale, $translation->slug),
                        'title' => $translation->name,
                        'description' => $translation->bio ?: $translation->designation,
                        'type' => 'profile',
                        'image' => MediaPayload::og($author->photo, $locale),
                        'alternates' => $alternates,
                        ...$this->pageSeo($paging['page']),
                    ]),
                ],
            ];
        });
    }
}
