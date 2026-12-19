<?php

namespace App\Http\Resources\V1;

use App\Models\Article;
use App\Models\MediaFile;
use App\Models\Tag;
use App\Support\Locales;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Article
 */
class ArticleResource extends JsonResource
{
    public const RELATIONS = [
        'translations',
        'category.translations',
        'author.translations',
        'author.photo',
        'featuredMedia',
        'videoMedia',
        'tags.translations',
    ];

    private ?string $locale = null;

    public function forLocale(string $locale): static
    {
        $this->locale = $locale;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $locale = Locales::resolve($this->locale ?? $request->string('locale')->value());
        $translation = $this->translation($locale);

        return [
            'id' => $this->id,
            'locale' => $translation?->locale,
            'available_locales' => $this->availableLocales(),
            'title' => $translation?->title,
            'slug' => $translation?->slug,
            'kicker' => $translation?->kicker,
            'summary' => $translation?->summary,
            'body' => $translation?->body,
            'seo' => [
                'title' => $translation?->seo_title ?: $translation?->title,
                'description' => $translation?->seo_description ?: $translation?->summary,
            ],
            'status' => $this->status->value,
            'published_at' => $this->published_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'reading_time' => $this->reading_time,
            'is_featured' => $this->is_featured,
            'is_breaking' => $this->is_breaking,
            'category' => $this->category ? [
                'id' => $this->category->id,
                'name' => $this->category->translated('name', $locale),
                'slug' => $this->category->translated('slug', $locale),
            ] : null,
            'author' => $this->author ? [
                'id' => $this->author->id,
                'name' => $this->author->translated('name', $locale),
                'slug' => $this->author->translated('slug', $locale),
                'designation' => $this->author->translated('designation', $locale),
                'photo' => $this->author->photo?->variantUrl('thumb'),
            ] : null,
            'image' => $this->image($this->featuredMedia, $locale),
            'video' => $this->video_provider ? [
                'provider' => $this->video_provider->value,
                'embed_url' => $this->embedUrl(),
                'url' => $this->video_url,
            ] : ($this->videoMedia ? [
                'provider' => 'upload',
                'embed_url' => null,
                'url' => $this->videoMedia->url(),
            ] : null),
            'tags' => $this->tags->map(fn (Tag $tag): array => [
                'id' => $tag->id,
                'name' => $tag->translated('name', $locale),
                'slug' => $tag->translated('slug', $locale),
            ])->values(),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function image(?MediaFile $media, string $locale): ?array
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
}
