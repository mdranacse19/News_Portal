<?php

namespace App\Http\Resources\V1;

use App\Models\Gallery;
use App\Models\GalleryItem;
use App\Models\GalleryTranslation;
use App\Support\Locales;
use App\Support\PublicUrl;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Photo or video gallery. Items are included when the relation is loaded.
 *
 * @mixin Gallery
 */
class GalleryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $locale = Locales::resolve($request->string('locale')->value());
        $translation = $this->translation($locale);
        $slug = (string) $translation?->slug;

        $payload = [
            'id' => $this->id,
            'type' => $this->type,
            'title' => $translation?->title,
            'slug' => $slug,
            'url' => PublicUrl::gallery($locale, $slug),
            'description' => $translation?->description,
            'published_at' => $this->published_at?->toIso8601String(),
            'is_featured' => $this->is_featured,
            'item_count' => (int) ($this->items_count ?? ($this->relationLoaded('items') ? $this->items->count() : 0)),
            'cover' => MediaPayload::image($this->cover, $locale),
        ];

        if ($this->relationLoaded('items')) {
            $payload['alternates'] = self::alternates($this->resource);
            $payload['items'] = $this->items
                ->map(fn (GalleryItem $item) => $this->item($item, $locale))
                ->values()
                ->all();
        }

        return $payload;
    }

    /**
     * @return array<string, string>
     */
    public static function alternates(Gallery $gallery): array
    {
        return $gallery->translations
            ->mapWithKeys(fn (GalleryTranslation $translation) => [
                $translation->locale => PublicUrl::gallery($translation->locale, $translation->slug),
            ])
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function item(GalleryItem $item, string $locale): array
    {
        $isVideo = $item->video_provider !== null || ($item->media !== null && ! $item->media->isImage());

        return [
            'id' => $item->id,
            'type' => $isVideo ? 'video' : 'image',
            'caption' => $item->caption[$locale] ?? $item->caption[Locales::default()] ?? null,
            'image' => $item->media?->isImage() ? MediaPayload::image($item->media, $locale) : null,
            'video' => $isVideo ? [
                'provider' => $item->video_provider->value ?? 'upload',
                'embed_url' => $item->video_provider && $item->video_id
                    ? $item->video_provider->embedUrl($item->video_id, $item->video_url)
                    : null,
                'url' => $item->video_url ?? $item->media?->url(),
            ] : null,
        ];
    }
}
