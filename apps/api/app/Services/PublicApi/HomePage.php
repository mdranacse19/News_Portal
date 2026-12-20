<?php

namespace App\Services\PublicApi;

use App\Enums\AdPlacement;
use App\Enums\HomepageSectionType;
use App\Http\Resources\V1\AdPayload;
use App\Http\Resources\V1\CategoryResource;
use App\Models\Banner;
use App\Models\Gallery;
use App\Models\HomepageSection;
use App\Support\AppearanceSettings;
use App\Support\InterfaceCatalog;
use Illuminate\Database\Eloquent\Builder;

/**
 * Everything the homepage renders, in one payload.
 */
class HomePage
{
    private const FEATURED = 7;

    private const LATEST = 12;

    private const POPULAR = 10;

    private const SECTION_DEFAULT_LIMIT = 6;

    private const SECTION_MAX_LIMIT = 20;

    private const BANNER_PLACEMENTS = [AdPlacement::HEADER, AdPlacement::HOME_TOP, AdPlacement::HOME_MIDDLE, AdPlacement::HOME_BOTTOM];

    public function __construct(
        private readonly ArticleFeed $articles,
        private readonly GalleryFeed $galleries,
        private readonly BreakingNewsFeed $breaking,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function build(string $locale): array
    {
        $homeConfig = AppearanceSettings::group('homepage');
        $pinnedId = ! empty($homeConfig['pinned_lead_article_id']) ? (int) $homeConfig['pinned_lead_article_id'] : null;

        $featured = $this->articles->query($locale)->where('is_featured', true)->limit(self::FEATURED)->get();

        if ($pinnedId !== null) {
            $pinned = $featured->firstWhere('id', $pinnedId)
                ?? $this->articles->query($locale)->whereKey($pinnedId)->first();

            if ($pinned !== null) {
                $featured = collect([$pinned])
                    ->concat($featured->reject(fn ($item) => $item->id === $pinned->id))
                    ->take(self::FEATURED)
                    ->values();
            }
        }

        $featuredKeys = $featured->map(fn ($article): int => (int) $article->id)->all();

        return [
            'breaking' => $this->breaking->build($locale),
            'featured' => $this->articles->cards($featured),
            'latest' => $this->articles->cards(
                $this->articles->query($locale)->whereKeyNot($featuredKeys)->limit(self::LATEST)->get(),
            ),
            'popular' => $this->articles->cards($this->articles->popular($locale, self::POPULAR)),
            'sections' => $this->sections($locale),
            'banners' => $this->banners($locale),
            'layout' => [
                'hero_layout' => (string) ($homeConfig['hero_layout'] ?? 'split'),
                'show_latest' => (bool) ($homeConfig['show_latest'] ?? true),
                'show_popular' => (bool) ($homeConfig['show_popular'] ?? true),
                'show_trending_strip' => (bool) ($homeConfig['show_trending_strip'] ?? false),
            ],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function sections(string $locale): array
    {
        $sections = HomepageSection::query()
            ->where('is_active', true)
            ->with('category.translations')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $payload = [];

        foreach ($sections as $section) {
            $block = $this->section($section, $locale);

            if ($block !== null) {
                $payload[] = $block;
            }
        }

        return $payload;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function section(HomepageSection $section, string $locale): ?array
    {
        $limit = max(1, min(self::SECTION_MAX_LIMIT, (int) ($section->settings['limit'] ?? self::SECTION_DEFAULT_LIMIT)));
        $category = $section->category?->is_active ? CategoryResource::reference($section->category, $locale) : null;

        $items = match ($section->type) {
            HomepageSectionType::CATEGORY => $category === null
                ? []
                : $this->articles->cards($this->articles->query($locale)
                    ->whereIn('category_id', [$section->category->id, ...$section->category->descendantIds()])
                    ->limit($limit)
                    ->get()),
            HomepageSectionType::LATEST => $this->articles->cards($this->articles->query($locale)->limit($limit)->get()),
            HomepageSectionType::FEATURED => $this->articles->cards($this->articles->query($locale)->where('is_featured', true)->limit($limit)->get()),
            HomepageSectionType::POPULAR => $this->articles->cards($this->articles->popular($locale, $limit)),
            HomepageSectionType::VIDEO => $this->articles->cards($this->articles->query($locale)
                ->where(fn (Builder $query) => $query->whereNotNull('video_provider')->orWhereNotNull('video_media_id'))
                ->limit($limit)
                ->get()),
            HomepageSectionType::PHOTO_GALLERY => $this->galleries->cards($this->galleries->query($locale, Gallery::TYPE_PHOTO)->limit($limit)->get()),
            HomepageSectionType::VIDEO_GALLERY => $this->galleries->cards($this->galleries->query($locale, Gallery::TYPE_VIDEO)->limit($limit)->get()),
        };

        if ($items === []) {
            return null;
        }

        return [
            'id' => $section->id,
            'type' => $section->type->value,
            'title' => $this->sectionTitle($section, $locale, $category['name'] ?? null),
            'layout' => $section->settings['layout'] ?? 'grid',
            'tone' => $section->settings['tone'] ?? 'flat',
            'category' => $category,
            'item_type' => $section->type->listsGalleries() ? 'gallery' : 'article',
            'items' => $items,
        ];
    }

    /**
     * The title typed for this language, else the category name or the
     * built-in label in this language, so English pages never show Bangla
     * headings.
     */
    private function sectionTitle(HomepageSection $section, string $locale, ?string $categoryName): ?string
    {
        $typed = $section->title[$locale] ?? null;

        if (filled($typed)) {
            return (string) $typed;
        }

        $key = match ($section->type) {
            HomepageSectionType::CATEGORY => null,
            HomepageSectionType::LATEST => 'home.latest',
            HomepageSectionType::FEATURED => 'home.featured',
            HomepageSectionType::POPULAR => 'home.popular',
            HomepageSectionType::VIDEO, HomepageSectionType::VIDEO_GALLERY => 'gallery.videos',
            HomepageSectionType::PHOTO_GALLERY => 'gallery.photos',
        };

        return $categoryName ?? ($key ? app(InterfaceCatalog::class)->text($key, $locale) : null);
    }

    /**
     * @return array<string, list<array<string, mixed>>>
     */
    private function banners(string $locale): array
    {
        $banners = Banner::query()
            ->live($locale)
            ->whereIn('placement', self::BANNER_PLACEMENTS)
            ->with('media')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $grouped = [];

        foreach ($banners as $banner) {
            $grouped[$banner->placement->value][] = AdPayload::banner($banner, $locale);
        }

        return $grouped;
    }
}
