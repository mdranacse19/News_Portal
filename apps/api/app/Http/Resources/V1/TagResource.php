<?php

namespace App\Http\Resources\V1;

use App\Models\Tag;
use App\Support\PublicUrl;

class TagResource
{
    /**
     * @return array{id: int, name: string, slug: string, url: string}|null
     */
    public static function reference(Tag $tag, string $locale): ?array
    {
        $translation = $tag->translation($locale, false);

        if ($translation === null) {
            return null;
        }

        return [
            'id' => $tag->id,
            'name' => $translation->name,
            'slug' => $translation->slug,
            'url' => PublicUrl::tag($locale, $translation->slug),
        ];
    }
}
