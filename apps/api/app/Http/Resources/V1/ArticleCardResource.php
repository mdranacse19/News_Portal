<?php

namespace App\Http\Resources\V1;

use App\Models\Article;
use App\Support\Locales;
use App\Support\PublicUrl;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Article teaser used in every list (home, category, search, related…).
 *
 * @mixin Article
 */
class ArticleCardResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $locale = Locales::resolve($request->string('locale')->value());
        $translation = $this->translation($locale);
        $slug = (string) $translation?->slug;

        return [
            'id' => $this->id,
            'locale' => $translation?->locale,
            'title' => $translation?->title,
            'slug' => $slug,
            'url' => PublicUrl::article($locale, $slug),
            'kicker' => $translation?->kicker,
            'summary' => $translation?->summary,
            'published_at' => $this->published_at?->toIso8601String(),
            'reading_time' => $this->reading_time,
            'is_breaking' => $this->is_breaking,
            'is_featured' => $this->is_featured,
            'has_video' => $this->video_provider !== null || $this->video_media_id !== null,
            'category' => CategoryResource::reference($this->category, $locale),
            'image' => MediaPayload::image($this->featuredMedia, $locale),
        ];
    }
}
