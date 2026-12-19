<?php

namespace App\Support;

/**
 * Paths and absolute URLs on the Nuxt public site.
 *
 * Paths keep slugs readable (Bengali stays Bengali) for the Nuxt router;
 * absolute URLs percent-encode each segment for canonical / hreflang / og:url.
 */
class PublicUrl
{
    public static function home(string $locale): string
    {
        return '/'.$locale;
    }

    public static function article(string $locale, string $slug): string
    {
        return "/{$locale}/article/{$slug}";
    }

    public static function category(string $locale, string $slug): string
    {
        return "/{$locale}/category/{$slug}";
    }

    public static function tag(string $locale, string $slug): string
    {
        return "/{$locale}/tag/{$slug}";
    }

    public static function author(string $locale, string $slug): string
    {
        return "/{$locale}/author/{$slug}";
    }

    public static function gallery(string $locale, string $slug): string
    {
        return "/{$locale}/gallery/{$slug}";
    }

    public static function search(string $locale): string
    {
        return "/{$locale}/search";
    }

    public static function absolute(string $path): string
    {
        $encoded = implode('/', array_map('rawurlencode', explode('/', $path)));

        return config('news.frontend_url').$encoded;
    }
}
