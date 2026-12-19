<?php

namespace App\Services\PublicApi;

use App\Http\Resources\V1\GalleryResource;
use App\Models\Gallery;
use Illuminate\Database\Eloquent\Builder;

/**
 * Published galleries that exist in a locale.
 */
class GalleryFeed
{
    /**
     * @return Builder<Gallery>
     */
    public function query(string $locale, ?string $type = null): Builder
    {
        return Gallery::query()
            ->published()
            ->when($type, fn (Builder $query) => $query->where('type', $type))
            ->whereHas('translations', fn (Builder $query) => $query->where('locale', $locale))
            ->with(['translations' => fn ($query) => $query->where('locale', $locale), 'cover'])
            ->withCount('items')
            ->orderByDesc('published_at')
            ->orderByDesc('id');
    }

    /**
     * @param  iterable<int, Gallery>  $galleries
     * @return list<array<string, mixed>>
     */
    public function cards(iterable $galleries): array
    {
        /** @var list<array<string, mixed>> $cards */
        $cards = GalleryResource::collection(collect($galleries))->resolve();

        return $cards;
    }
}
