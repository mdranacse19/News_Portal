<?php

namespace App\Support;

/**
 * Content locales (bn, en) as configured in config/news.php.
 */
class Locales
{
    /**
     * @return list<string>
     */
    public static function all(): array
    {
        /** @var list<string> $locales */
        $locales = config('news.locales', ['bn', 'en']);

        return $locales;
    }

    public static function default(): string
    {
        return (string) config('news.default_locale', 'bn');
    }

    public static function isValid(?string $locale): bool
    {
        return $locale !== null && in_array($locale, self::all(), true);
    }

    public static function resolve(?string $locale): string
    {
        return self::isValid($locale) ? (string) $locale : self::default();
    }
}
