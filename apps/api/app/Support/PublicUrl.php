<?php

namespace App\Support;

/**
 * Paths and absolute URLs on the Nuxt public site.
 *
 * Paths keep slugs readable (Bengali stays Bengali) for the Nuxt router;
 * absolute URLs percent-encode each segment for canonical / hreflang / og:url.
 *
 * The default locale (Bengali) has no prefix (`/article/x`); every other
 * locale does (`/en/article/x`). This must match the Nuxt i18n strategy
 * `prefix_except_default`.
 */
class PublicUrl
{
    public static function home(string $locale): string
    {
        return self::prefix($locale) ?: '/';
    }

    public static function preview(string $locale, string $token): string
    {
        return self::prefix($locale)."/preview/{$token}";
    }

    public static function article(string $locale, string $slug): string
    {
        return self::prefix($locale)."/article/{$slug}";
    }

    public static function category(string $locale, string $slug): string
    {
        return self::prefix($locale)."/category/{$slug}";
    }

    public static function tag(string $locale, string $slug): string
    {
        return self::prefix($locale)."/tag/{$slug}";
    }

    public static function author(string $locale, string $slug): string
    {
        return self::prefix($locale)."/author/{$slug}";
    }

    public static function gallery(string $locale, string $slug): string
    {
        return self::prefix($locale)."/gallery/{$slug}";
    }

    public static function page(string $locale, string $slug): string
    {
        return self::prefix($locale)."/page/{$slug}";
    }

    public static function search(string $locale): string
    {
        return self::prefix($locale).'/search';
    }

    public static function absolute(string $path): string
    {
        $encoded = implode('/', array_map('rawurlencode', explode('/', $path)));

        return config('news.frontend_url').$encoded;
    }

    /** `''` for the default locale, otherwise `/{locale}`. */
    private static function prefix(string $locale): string
    {
        return $locale === Locales::default() ? '' : '/'.$locale;
    }
}
