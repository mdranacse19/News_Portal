<?php

namespace App\Http\Resources\V1;

use App\Models\Author;
use App\Support\Locales;
use App\Support\PublicUrl;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Author
 */
class AuthorResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $locale = Locales::resolve($request->string('locale')->value());
        $translation = $this->translation($locale);

        return [
            ...(self::reference($this->resource, $locale) ?? []),
            'bio' => $translation?->bio,
            'image' => MediaPayload::image($this->photo, $locale),
            'social' => array_filter($this->social ?? [], fn (mixed $url) => filled($url)),
        ];
    }

    /**
     * Byline: the author's name in this locale (falling back to the default locale).
     *
     * @return array{id: int, name: string, slug: string, url: string|null, designation: string|null, photo: string|null}|null
     */
    public static function reference(?Author $author, string $locale): ?array
    {
        $translation = $author?->translation($locale);

        if ($author === null || $translation === null) {
            return null;
        }

        $local = $translation->locale === $locale;

        return [
            'id' => $author->id,
            'name' => $translation->name,
            'slug' => $translation->slug,
            'url' => $local && $author->is_active ? PublicUrl::author($locale, $translation->slug) : null,
            'designation' => $translation->designation,
            'photo' => $author->photo?->variantUrl('thumb'),
        ];
    }
}
