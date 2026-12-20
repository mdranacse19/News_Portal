<?php

namespace App\Services\PublicApi;

use App\Http\Resources\V1\MediaPayload;
use App\Models\SeoDefault;
use App\Support\AppearanceSettings;
use App\Support\Locales;
use App\Support\PublicUrl;
use Illuminate\Support\Str;

/**
 * The `meta.seo` block Nuxt turns into <title>, meta, Open Graph and hreflang tags.
 */
class SeoBuilder
{
    public const ROBOTS_INDEX = 'index, follow, max-image-preview:large';

    public const ROBOTS_NOINDEX = 'noindex, follow';

    /** @var array<string, SeoDefault|null> */
    private array $defaults = [];

    /**
     * @param  array{
     *     path: string,
     *     title?: string|null,
     *     description?: string|null,
     *     query?: array<string, scalar>,
     *     type?: string,
     *     image?: array<string, mixed>|null,
     *     alternates?: array<string, string>,
     *     robots?: string,
     *     article?: array<string, mixed>|null,
     * }  $page  `alternates` maps locale => path of the same page in that locale
     * @return array<string, mixed>
     */
    public function build(string $locale, array $page): array
    {
        $defaults = $this->defaults($locale);
        $siteName = AppearanceSettings::siteName($locale) ?? ($defaults?->site_name ?: (string) config('app.name'));
        $pageTitle = filled($page['title'] ?? null) ? trim((string) $page['title']) : null;
        $title = $pageTitle === null
            ? ($defaults?->default_title ?: $siteName)
            : $pageTitle.' '.trim($defaults?->title_separator ?: '|').' '.$siteName;
        $description = $this->description($page['description'] ?? null) ?? $defaults?->default_description;
        $query = isset($page['query']) && $page['query'] !== [] ? '?'.http_build_query($page['query']) : '';
        $canonical = PublicUrl::absolute($page['path']).$query;
        $image = $page['image'] ?? MediaPayload::og($defaults?->ogImage, $locale);
        $alternates = $page['alternates'] ?? [$locale => $page['path']];

        return [
            'title' => $title,
            'description' => $description,
            'canonical' => $canonical,
            'robots' => $page['robots'] ?? self::ROBOTS_INDEX,
            'hreflang' => $this->hreflang($alternates),
            'og' => [
                'type' => $page['type'] ?? 'website',
                'site_name' => $siteName,
                'title' => $pageTitle ?? $title,
                'description' => $description,
                'url' => $canonical,
                'locale' => $this->ogLocale($locale),
                'locale_alternate' => array_values(array_map(
                    fn (string $other) => $this->ogLocale($other),
                    array_diff(array_keys($alternates), [$locale]),
                )),
                'image' => $image,
            ],
            'twitter' => [
                'card' => $image === null ? 'summary' : 'summary_large_image',
                'site' => $defaults?->twitter_handle,
            ],
            'article' => $page['article'] ?? null,
        ];
    }

    /**
     * @param  array<string, string>  $alternates
     * @return list<array{hreflang: string, href: string}>
     */
    private function hreflang(array $alternates): array
    {
        $links = [];

        foreach (Locales::public() as $locale) {
            if (isset($alternates[$locale])) {
                $links[] = ['hreflang' => Locales::language($locale), 'href' => PublicUrl::absolute($alternates[$locale])];
            }
        }

        $default = $alternates[Locales::default()] ?? reset($alternates);

        if ($default !== false) {
            $links[] = ['hreflang' => 'x-default', 'href' => PublicUrl::absolute($default)];
        }

        return $links;
    }

    private function description(?string $text): ?string
    {
        if ($text === null) {
            return null;
        }

        $plain = Str::squish(html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5));

        return $plain === '' ? null : Str::limit($plain, 160);
    }

    private function ogLocale(string $locale): string
    {
        return str_replace('-', '_', Locales::language($locale));
    }

    private function defaults(string $locale): ?SeoDefault
    {
        if (! array_key_exists($locale, $this->defaults)) {
            $this->defaults[$locale] = SeoDefault::query()->with('ogImage')->where('locale', $locale)->first();
        }

        return $this->defaults[$locale];
    }
}
