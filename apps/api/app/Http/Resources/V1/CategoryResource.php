<?php

namespace App\Http\Resources\V1;

use App\Models\Category;
use App\Support\Locales;
use App\Support\PublicUrl;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Category
 */
class CategoryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $locale = Locales::resolve($request->string('locale')->value());
        $translation = $this->translation($locale, false);

        return [
            ...(self::reference($this->resource, $locale) ?? ['id' => $this->id, 'name' => null, 'slug' => null, 'url' => null, 'color' => $this->color]),
            'parent_id' => $this->parent_id,
            'description' => $translation?->description,
            'show_in_menu' => $this->show_in_menu,
        ];
    }

    /**
     * Compact link to a category, or null when it has no version in this locale.
     *
     * @return array{id: int, name: string, slug: string, url: string, color: string|null}|null
     */
    public static function reference(?Category $category, string $locale): ?array
    {
        $translation = $category?->translation($locale, false);

        if ($category === null || $translation === null) {
            return null;
        }

        return [
            'id' => $category->id,
            'name' => $translation->name,
            'slug' => $translation->slug,
            'url' => PublicUrl::category($locale, $translation->slug),
            'color' => $category->color,
        ];
    }
}
