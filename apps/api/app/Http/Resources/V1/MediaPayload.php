<?php

namespace App\Http\Resources\V1;

use App\Models\MediaFile;

/**
 * Image fields shared by every public payload (cards, articles, galleries, ads).
 */
class MediaPayload
{
    /**
     * @return array<string, mixed>|null
     */
    public static function image(?MediaFile $media, string $locale): ?array
    {
        if ($media === null) {
            return null;
        }

        return [
            'url' => $media->url(),
            'thumb' => $media->variantUrl('thumb'),
            'card' => $media->variantUrl('card'),
            'hero' => $media->variantUrl('hero'),
            'og' => $media->variantUrl('og'),
            'width' => $media->width,
            'height' => $media->height,
            'alt' => $media->altText($locale),
            'caption' => $media->captionText($locale),
            'credit' => $media->credit,
        ];
    }

    /**
     * Open Graph image with the dimensions crawlers expect.
     *
     * @return array{url: string, width: int|null, height: int|null, alt: string|null}|null
     */
    public static function og(?MediaFile $media, string $locale): ?array
    {
        if ($media === null || ! $media->isImage()) {
            return null;
        }

        $hasVariant = isset($media->variants['og']);
        [$width, $height] = config('news.media.variants.og');

        return [
            'url' => $media->variantUrl('og'),
            'width' => $hasVariant ? (int) $width : $media->width,
            'height' => $hasVariant ? (int) $height : $media->height,
            'alt' => $media->altText($locale),
        ];
    }
}
