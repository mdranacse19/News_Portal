<?php

namespace App\Support;

use App\Enums\MediaType;
use App\Models\Article;
use App\Models\MediaFile;
use App\Models\Setting;
use Illuminate\Validation\Rule;

/**
 * Storefront customization settings managed from the Appearance Studio and Breaking Desk.
 * Stored in the `settings` table by group and exposed safely via `GET /api/v1/site`.
 */
class AppearanceSettings
{
    public const GROUPS = ['theme', 'navigation', 'homepage', 'breaking', 'loader'];

    /** skeleton: placeholders only; spinner: spinners only; both: skeletons for pages and lists, spinners for actions. */
    public const LOADER_MODES = ['both', 'skeleton', 'spinner'];

    public const SPINNER_STYLES = ['ring', 'dots', 'pulse'];

    public const MASTHEAD_LAYOUTS = ['standard', 'centered'];

    public const HERO_LAYOUTS = ['split', 'magazine', 'slider', 'bento'];

    public const BREAKING_PLACEMENTS = ['all_pages', 'home_only'];

    /**
     * @return list<array{key: string, label: string, brand: string, dark: string, tint: string}>
     */
    public static function colorPresets(): array
    {
        return [
            ['key' => 'crimson', 'label' => 'Broadcaster Red', 'brand' => '#b80000', 'dark' => '#8a0000', 'tint' => '#fbeaea'],
            ['key' => 'navy', 'label' => 'Civic Navy', 'brand' => '#0f4c81', 'dark' => '#0a355c', 'tint' => '#e8f1f8'],
            ['key' => 'emerald', 'label' => 'Emerald Press', 'brand' => '#047857', 'dark' => '#065f46', 'tint' => '#ecfdf5'],
            ['key' => 'burgundy', 'label' => 'Editorial Burgundy', 'brand' => '#881337', 'dark' => '#650d28', 'tint' => '#fdf2f4'],
            ['key' => 'slate', 'label' => 'Broadsheet Ink', 'brand' => '#1e293b', 'dark' => '#0f172a', 'tint' => '#f1f5f9'],
        ];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public static function defaults(): array
    {
        $emptyLocaleText = array_fill_keys(Locales::all(), null);

        return [
            'theme' => [
                'brand_color' => '#b80000',
                'brand_dark_color' => '#8a0000',
                'brand_tint_color' => '#fbeaea',
                'footer_bg_color' => '#0f1113',
                'logo_light_id' => null,
                'logo_dark_id' => null,
                'favicon_id' => null,
                'site_name' => $emptyLocaleText,
                'tagline' => $emptyLocaleText,
            ],
            'navigation' => [
                'masthead_layout' => 'standard',
                'sticky_nav' => true,
                'show_date_bar' => false,
                'show_trending_bar' => false,
                'header_links' => [],
                'footer_about' => $emptyLocaleText,
                'footer_copyright' => $emptyLocaleText,
                'footer_links' => [],
            ],
            'homepage' => [
                'hero_layout' => 'split',
                'pinned_lead_article_id' => null,
                'show_latest' => true,
                'show_popular' => true,
                'show_trending_strip' => false,
            ],
            'breaking' => [
                'enabled' => true,
                'placement' => 'all_pages',
                'interval_ms' => 6000,
                'dismissible' => true,
            ],
            'loader' => [
                'public_mode' => 'both',
                'public_top_bar' => true,
                'admin_mode' => 'both',
                'admin_top_bar' => true,
                'spinner_style' => 'ring',
            ],
        ];
    }

    /**
     * @return array<string, list<mixed>>
     */
    public static function rules(string $group): array
    {
        $hex = ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'];
        $imageExists = ['nullable', 'integer', Rule::exists('media_files', 'id')->where('type', MediaType::IMAGE->value)];

        return match ($group) {
            'theme' => [
                'brand_color' => $hex,
                'brand_dark_color' => $hex,
                'brand_tint_color' => $hex,
                'footer_bg_color' => $hex,
                'logo_light_id' => $imageExists,
                'logo_dark_id' => $imageExists,
                'favicon_id' => $imageExists,
                'site_name' => ['nullable', 'array'],
                'tagline' => ['nullable', 'array'],
                ...self::localeStringRules('site_name', 120),
                ...self::localeStringRules('tagline', 190),
            ],
            'navigation' => [
                'masthead_layout' => ['required', Rule::in(self::MASTHEAD_LAYOUTS)],
                'sticky_nav' => ['boolean'],
                'show_date_bar' => ['boolean'],
                'show_trending_bar' => ['boolean'],
                'header_links' => ['nullable', 'array', 'max:8'],
                'header_links.*.url' => ['required', 'string', 'max:255', 'regex:/^(\/|https:\/\/)/'],
                'header_links.*.new_tab' => ['boolean'],
                'header_links.*.label' => ['required', 'array'],
                ...self::localeLinkRules('header_links'),
                'footer_about' => ['nullable', 'array'],
                'footer_copyright' => ['nullable', 'array'],
                ...self::localeStringRules('footer_about', 500),
                ...self::localeStringRules('footer_copyright', 240),
                'footer_links' => ['nullable', 'array', 'max:12'],
                'footer_links.*.url' => ['required', 'string', 'max:255', 'regex:/^(\/|https:\/\/)/'],
                'footer_links.*.new_tab' => ['boolean'],
                'footer_links.*.label' => ['required', 'array'],
                ...self::localeLinkRules('footer_links'),
            ],
            'homepage' => [
                'hero_layout' => ['required', Rule::in(self::HERO_LAYOUTS)],
                'pinned_lead_article_id' => ['nullable', 'integer', Rule::exists('articles', 'id')],
                'show_latest' => ['boolean'],
                'show_popular' => ['boolean'],
                'show_trending_strip' => ['boolean'],
            ],
            'breaking' => [
                'enabled' => ['boolean'],
                'placement' => ['required', Rule::in(self::BREAKING_PLACEMENTS)],
                'interval_ms' => ['required', 'integer', 'min:3000', 'max:20000'],
                'dismissible' => ['boolean'],
            ],
            'loader' => [
                'public_mode' => ['required', Rule::in(self::LOADER_MODES)],
                'public_top_bar' => ['boolean'],
                'admin_mode' => ['required', Rule::in(self::LOADER_MODES)],
                'admin_top_bar' => ['boolean'],
                'spinner_style' => ['required', Rule::in(self::SPINNER_STYLES)],
            ],
            default => [],
        };
    }

    /**
     * The site name typed in Appearance Studio for a language, if any. It is
     * the one place editors set the name; SEO and page titles read it too.
     */
    public static function siteName(string $locale): ?string
    {
        $name = self::group('theme')['site_name'][$locale] ?? null;

        return is_string($name) && trim($name) !== '' ? trim($name) : null;
    }

    /**
     * @return array<string, mixed>
     */
    public static function group(string $group): array
    {
        $defaults = self::defaults()[$group] ?? [];
        $stored = Setting::group("appearance_{$group}");
        $merged = [...$defaults, ...$stored];

        foreach (['site_name', 'tagline', 'footer_about', 'footer_copyright'] as $localizedKey) {
            if (array_key_exists($localizedKey, $defaults)) {
                $merged[$localizedKey] = array_merge(
                    array_fill_keys(Locales::all(), null),
                    is_array($merged[$localizedKey]) ? $merged[$localizedKey] : [],
                );
            }
        }

        return $merged;
    }

    /**
     * @param  array<string, mixed>  $values
     */
    public static function save(string $group, array $values): void
    {
        $defaults = self::defaults()[$group] ?? [];

        foreach (array_keys($defaults) as $key) {
            if (! array_key_exists($key, $values)) {
                continue;
            }

            $value = $values[$key];

            if (in_array($key, ['site_name', 'tagline', 'footer_about', 'footer_copyright'], true) && is_array($value)) {
                $value = array_map(fn (mixed $item) => is_string($item) ? (trim($item) ?: null) : null, $value);
            }

            if (in_array($key, ['header_links', 'footer_links'], true) && is_array($value)) {
                $value = array_values(array_map(fn (array $link): array => [
                    'url' => trim((string) ($link['url'] ?? '')),
                    'new_tab' => (bool) ($link['new_tab'] ?? false),
                    'label' => array_map(
                        fn (mixed $text) => is_string($text) ? (trim($text) ?: null) : null,
                        is_array($link['label'] ?? null) ? $link['label'] : [],
                    ),
                ], $value));
            }

            Setting::put("appearance_{$group}", $key, $value);
        }
    }

    /**
     * Values enriched with resolved MediaFile objects for the Admin Studio.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function adminValues(): array
    {
        $theme = self::group('theme');
        $navigation = self::group('navigation');
        $homepage = self::group('homepage');
        $breaking = self::group('breaking');

        $mediaIds = array_values(array_filter([
            $theme['logo_light_id'] ?? null,
            $theme['logo_dark_id'] ?? null,
            $theme['favicon_id'] ?? null,
        ], fn (mixed $id): bool => is_int($id) || (is_string($id) && ctype_digit($id))));

        $mediaMap = $mediaIds === []
            ? collect()
            : MediaFile::query()->whereKey($mediaIds)->get()->keyBy('id');

        $theme['logo_light'] = isset($theme['logo_light_id']) ? $mediaMap->get((int) $theme['logo_light_id'])?->toAdminArray() : null;
        $theme['logo_dark'] = isset($theme['logo_dark_id']) ? $mediaMap->get((int) $theme['logo_dark_id'])?->toAdminArray() : null;
        $theme['favicon'] = isset($theme['favicon_id']) ? $mediaMap->get((int) $theme['favicon_id'])?->toAdminArray() : null;

        if (! empty($homepage['pinned_lead_article_id']) && ! Article::query()->whereKey($homepage['pinned_lead_article_id'])->exists()) {
            $homepage['pinned_lead_article_id'] = null;
        }

        return [
            'theme' => $theme,
            'navigation' => $navigation,
            'homepage' => $homepage,
            'breaking' => $breaking,
            'loader' => self::loader(),
        ];
    }

    /**
     * How loading is shown, with unknown stored values replaced by the defaults.
     *
     * @return array{public_mode: string, public_top_bar: bool, admin_mode: string, admin_top_bar: bool, spinner_style: string}
     */
    public static function loader(): array
    {
        $loader = self::group('loader');
        $defaults = self::defaults()['loader'];

        $pick = fn (string $key, array $allowed): string => in_array($loader[$key] ?? null, $allowed, true)
            ? (string) $loader[$key]
            : (string) $defaults[$key];

        return [
            'public_mode' => $pick('public_mode', self::LOADER_MODES),
            'public_top_bar' => (bool) ($loader['public_top_bar'] ?? true),
            'admin_mode' => $pick('admin_mode', self::LOADER_MODES),
            'admin_top_bar' => (bool) ($loader['admin_top_bar'] ?? true),
            'spinner_style' => $pick('spinner_style', self::SPINNER_STYLES),
        ];
    }

    /**
     * What the admin interface needs (shared with every dashboard page).
     *
     * @return array{mode: string, topBar: bool, spinner: string}
     */
    public static function adminLoader(): array
    {
        $loader = self::loader();

        return ['mode' => $loader['admin_mode'], 'topBar' => $loader['admin_top_bar'], 'spinner' => $loader['spinner_style']];
    }

    /**
     * Public-safe storefront customization payload included on `/api/v1/site`.
     *
     * @return array<string, mixed>
     */
    public static function publicPayload(): array
    {
        $theme = self::group('theme');
        $navigation = self::group('navigation');
        $homepage = self::group('homepage');
        $breaking = self::group('breaking');
        $loader = self::loader();

        $mediaIds = array_values(array_filter([
            $theme['logo_light_id'] ?? null,
            $theme['logo_dark_id'] ?? null,
            $theme['favicon_id'] ?? null,
        ], fn (mixed $id): bool => is_int($id) || (is_string($id) && ctype_digit($id))));

        $mediaMap = $mediaIds === []
            ? collect()
            : MediaFile::query()->whereKey($mediaIds)->get()->keyBy('id');

        $logoLight = isset($theme['logo_light_id']) ? $mediaMap->get((int) $theme['logo_light_id']) : null;
        $logoDark = isset($theme['logo_dark_id']) ? $mediaMap->get((int) $theme['logo_dark_id']) : null;
        $favicon = isset($theme['favicon_id']) ? $mediaMap->get((int) $theme['favicon_id']) : null;

        return [
            'theme' => [
                'brand_color' => (string) $theme['brand_color'],
                'brand_dark_color' => (string) $theme['brand_dark_color'],
                'brand_tint_color' => (string) $theme['brand_tint_color'],
                'footer_bg_color' => (string) $theme['footer_bg_color'],
                'logo_light_url' => $logoLight?->url(),
                'logo_dark_url' => $logoDark?->url(),
                'favicon_url' => $favicon?->url(),
                'site_name' => $theme['site_name'],
                'tagline' => $theme['tagline'],
            ],
            'navigation' => [
                'masthead_layout' => (string) $navigation['masthead_layout'],
                'sticky_nav' => (bool) $navigation['sticky_nav'],
                'show_date_bar' => (bool) $navigation['show_date_bar'],
                'show_trending_bar' => (bool) $navigation['show_trending_bar'],
                'header_links' => array_values((array) $navigation['header_links']),
                'footer_about' => $navigation['footer_about'],
                'footer_copyright' => $navigation['footer_copyright'],
                'footer_links' => array_values((array) $navigation['footer_links']),
            ],
            'homepage' => [
                'hero_layout' => (string) $homepage['hero_layout'],
                'pinned_lead_article_id' => $homepage['pinned_lead_article_id'] ? (int) $homepage['pinned_lead_article_id'] : null,
                'show_latest' => (bool) $homepage['show_latest'],
                'show_popular' => (bool) $homepage['show_popular'],
                'show_trending_strip' => (bool) $homepage['show_trending_strip'],
            ],
            'breaking' => [
                'enabled' => (bool) $breaking['enabled'],
                'placement' => (string) $breaking['placement'],
                'interval_ms' => (int) $breaking['interval_ms'],
                'dismissible' => (bool) $breaking['dismissible'],
            ],
            'loader' => [
                'mode' => $loader['public_mode'],
                'top_bar' => $loader['public_top_bar'],
                'spinner' => $loader['spinner_style'],
            ],
        ];
    }

    /**
     * @return array<string, list<mixed>>
     */
    private static function localeStringRules(string $field, int $max): array
    {
        $rules = [];

        foreach (Locales::all() as $locale) {
            $rules["{$field}.{$locale}"] = ['nullable', 'string', "max:{$max}"];
        }

        return $rules;
    }

    /**
     * @return array<string, list<mixed>>
     */
    private static function localeLinkRules(string $field): array
    {
        $rules = [];

        foreach (Locales::all() as $locale) {
            $rules["{$field}.*.label.{$locale}"] = ['nullable', 'string', 'max:80'];
        }

        return $rules;
    }
}
