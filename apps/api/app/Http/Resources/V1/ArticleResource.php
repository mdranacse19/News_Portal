<?php

namespace App\Http\Resources\V1;

use App\Models\Article;
use App\Models\ArticleTranslation;
use App\Models\Tag;
use App\Support\Locales;
use App\Support\PublicUrl;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Full article page.
 *
 * @mixin Article
 */
class ArticleResource extends JsonResource
{
    public const RELATIONS = [
        'translations',
        'category.translations',
        'category.parent.translations',
        'author.translations',
        'author.photo',
        'featuredMedia',
        'videoMedia',
        'tags.translations',
    ];

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $locale = Locales::resolve($request->string('locale')->value());
        $translation = $this->translation($locale);

        return [
            ...(new ArticleCardResource($this->resource))->toArray($request),
            'body' => $translation?->body,
            'status' => $this->status->value,
            'updated_at' => $this->updated_at?->toIso8601String(),
            'available_locales' => $this->availableLocales(),
            'alternates' => self::alternates($this->resource),
            'author' => AuthorResource::reference($this->author, $locale),
            'video' => $this->video(),
            'tags' => $this->tags
                ->map(fn (Tag $tag) => TagResource::reference($tag, $locale))
                ->filter()
                ->values()
                ->all(),
        ];
    }

    /**
     * Path of this article in every locale it is written in (for hreflang and the locale switcher).
     *
     * @return array<string, string>
     */
    public static function alternates(Article $article): array
    {
        return $article->translations
            ->mapWithKeys(fn (ArticleTranslation $translation) => [
                $translation->locale => PublicUrl::article($translation->locale, $translation->slug),
            ])
            ->all();
    }

    /**
     * @return array{provider: string, embed_url: string|null, url: string|null}|null
     */
    private function video(): ?array
    {
        if ($this->video_provider !== null) {
            return [
                'provider' => $this->video_provider->value,
                'embed_url' => $this->embedUrl(),
                'url' => $this->video_url,
            ];
        }

        if ($this->videoMedia !== null) {
            return ['provider' => 'upload', 'embed_url' => null, 'url' => $this->videoMedia->url()];
        }

        return null;
    }
}
