<?php

namespace App\Services\PublicApi;

use App\Http\Resources\V1\CategoryResource;
use App\Http\Resources\V1\MediaPayload;
use App\Models\BreakingNews;
use App\Support\AppearanceSettings;
use App\Support\Locales;
use App\Support\PublicUrl;

/**
 * Resolves live breaking news items for the public ticker by combining
 * managed BreakingNews rows (flash alerts + scheduled/expiring article links)
 * with published articles carrying `is_breaking = true`.
 */
class BreakingNewsFeed
{
    public const LIMIT = 8;

    public function __construct(
        private readonly ArticleFeed $articles,
    ) {}

    /**
     * @return list<array<string, mixed>>
     */
    public function build(string $locale): array
    {
        $config = AppearanceSettings::group('breaking');

        if (! ($config['enabled'] ?? true)) {
            return [];
        }

        $managedRows = BreakingNews::query()
            ->with([
                'translations',
                'article' => fn ($query) => $query->with([
                    'translations',
                    'category.translations',
                    'featuredMedia',
                ]),
            ])
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->limit(25)
            ->get();

        $managedArticleIds = $managedRows
            ->pluck('article_id')
            ->filter()
            ->map(fn (mixed $id): int => (int) $id)
            ->values()
            ->all();

        $items = [];

        foreach ($managedRows as $row) {
            if (! $row->isLive()) {
                continue;
            }

            $formatted = $this->formatManaged($row, $locale);

            if ($formatted !== null) {
                $items[] = $formatted;
            }

            if (count($items) >= self::LIMIT) {
                return $items;
            }
        }

        $remaining = self::LIMIT - count($items);

        if ($remaining > 0) {
            $fallbackArticles = $this->articles->query($locale)
                ->where('is_breaking', true)
                ->when($managedArticleIds !== [], fn ($query) => $query->whereKeyNot($managedArticleIds))
                ->limit($remaining)
                ->get();

            foreach ($this->articles->cards($fallbackArticles) as $card) {
                $card['severity'] = 'breaking';
                $card['open_in_new_tab'] = false;
                $items[] = $card;
            }
        }

        return $items;
    }

    /**
     * @return array<string, list<array<string, mixed>>>
     */
    public function forAllLocales(): array
    {
        $result = [];

        foreach (Locales::all() as $locale) {
            $result[$locale] = $this->build($locale);
        }

        return $result;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function formatManaged(BreakingNews $item, string $locale): ?array
    {
        $customHeadline = $item->translation($locale, false)?->headline;

        if ($item->article_id !== null) {
            $article = $item->article;

            if ($article === null || ! $article->isPublished()) {
                return null;
            }

            $articleTranslation = $article->translation($locale, false);

            if ($articleTranslation === null && blank($customHeadline)) {
                return null;
            }

            $effectiveTranslation = $articleTranslation ?? $article->translation($locale);
            $slug = (string) $effectiveTranslation?->slug;
            $title = filled($customHeadline) ? (string) $customHeadline : (string) $effectiveTranslation?->title;

            if ($title === '') {
                return null;
            }

            return [
                'id' => $article->id,
                'alert_id' => $item->id,
                'locale' => $effectiveTranslation !== null ? $effectiveTranslation->locale : $locale,
                'title' => $title,
                'slug' => $slug,
                'url' => $slug !== '' ? PublicUrl::article($locale, $slug) : PublicUrl::home($locale),
                'kicker' => $effectiveTranslation?->kicker,
                'summary' => $effectiveTranslation?->summary,
                'published_at' => $article->published_at?->toIso8601String(),
                'reading_time' => $article->reading_time,
                'is_breaking' => true,
                'is_featured' => $article->is_featured,
                'has_video' => $article->video_provider !== null || $article->video_media_id !== null,
                'category' => CategoryResource::reference($article->category, $locale),
                'image' => MediaPayload::image($article->featuredMedia, $locale),
                'severity' => $item->severity,
                'open_in_new_tab' => false,
                'expires_at' => $item->expires_at?->toIso8601String(),
            ];
        }

        $headline = $customHeadline ?? (string) $item->translated('headline', $locale);

        if (trim($headline) === '') {
            return null;
        }

        return [
            'id' => 1_000_000 + $item->id,
            'alert_id' => $item->id,
            'locale' => $locale,
            'title' => $headline,
            'slug' => '',
            'url' => $item->external_url ?: PublicUrl::home($locale),
            'kicker' => null,
            'summary' => null,
            'published_at' => ($item->starts_at ?? $item->created_at)?->toIso8601String(),
            'reading_time' => 1,
            'is_breaking' => true,
            'is_featured' => false,
            'has_video' => false,
            'category' => null,
            'image' => null,
            'severity' => $item->severity,
            'open_in_new_tab' => $item->open_in_new_tab,
            'expires_at' => $item->expires_at?->toIso8601String(),
        ];
    }
}
