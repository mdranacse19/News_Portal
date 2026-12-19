<?php

namespace App\Http\Resources\V1;

use App\Models\Category;
use App\Support\Locales;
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
        $translation = $this->translation($locale);

        return [
            'id' => $this->id,
            'parent_id' => $this->parent_id,
            'name' => $translation?->name,
            'slug' => $translation?->slug,
            'description' => $translation?->description,
            'color' => $this->color,
            'show_in_menu' => $this->show_in_menu,
        ];
    }
}
