<?php

namespace App\Services\PublicApi;

use App\Http\Resources\V1\CategoryResource;
use App\Models\Category;
use App\Support\PublicUrl;

class Breadcrumbs
{
    private const HOME = ['bn' => 'প্রচ্ছদ', 'en' => 'Home'];

    private const MAX_DEPTH = 10;

    /**
     * Home › ancestors › category.
     *
     * @return list<array{name: string, url: string}>
     */
    public static function category(?Category $category, string $locale): array
    {
        $chain = [];
        $current = $category;

        for ($depth = 0; $current !== null && $depth < self::MAX_DEPTH; $depth++) {
            $reference = CategoryResource::reference($current, $locale);

            if ($reference !== null) {
                array_unshift($chain, ['name' => (string) $reference['name'], 'url' => (string) $reference['url']]);
            }

            $current = $current->parent;
        }

        return [['name' => self::HOME[$locale] ?? 'Home', 'url' => PublicUrl::home($locale)], ...$chain];
    }
}
