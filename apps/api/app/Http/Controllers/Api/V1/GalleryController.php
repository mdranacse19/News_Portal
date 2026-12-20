<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\V1\GalleryResource;
use App\Http\Resources\V1\MediaPayload;
use App\Models\Gallery;
use App\Models\GalleryTranslation;
use App\Services\PublicApi\GalleryFeed;
use App\Services\PublicApi\PublicCache;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class GalleryController extends ApiController
{
    public function index(Request $request, GalleryFeed $feed): JsonResponse
    {
        $locale = $this->locale($request);
        $paging = $this->paging($request);
        $type = $request->validate([
            'type' => ['nullable', Rule::in([Gallery::TYPE_PHOTO, Gallery::TYPE_VIDEO])],
        ])['type'] ?? null;

        return $this->cached([PublicCache::GALLERIES], 'galleries', [$locale, $type, $paging], function () use ($feed, $locale, $type, $paging): array {
            $galleries = $feed->query($locale, $type)->paginate($paging['per_page'], ['*'], 'page', $paging['page']);

            return [
                'data' => $feed->cards($galleries->getCollection()),
                'meta' => ['locale' => $locale, 'type' => $type, 'pagination' => $this->pagination($galleries)],
            ];
        });
    }

    public function show(Request $request, string $slug): JsonResponse
    {
        $locale = $this->locale($request);
        $gallery = Gallery::query()->published()->whereCurrentOrOldSlug($slug, $locale)->firstOrFail();

        return $this->cached([PublicCache::GALLERIES], 'gallery', [$gallery->id, $locale], function () use ($gallery, $locale, $request): array {
            $gallery->load(['translations', 'cover', 'items.media']);

            /** @var GalleryTranslation $translation */
            $translation = $gallery->translation($locale, false);
            $alternates = GalleryResource::alternates($gallery);

            return [
                'data' => (new GalleryResource($gallery))->resolve($request),
                'meta' => [
                    'locale' => $locale,
                    'seo' => $this->seo->build($locale, [
                        'path' => $alternates[$locale],
                        'title' => $translation->title,
                        'description' => $translation->description,
                        'image' => MediaPayload::og($gallery->cover, $locale),
                        'alternates' => $alternates,
                    ]),
                ],
            ];
        });
    }
}
