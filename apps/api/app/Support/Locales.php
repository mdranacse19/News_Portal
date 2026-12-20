<?php

namespace App\Support;

/**
 * Content languages, managed in Administration → Languages (languages table)
 * with config/news.php as the fallback for fresh installs.
 *
 * - all(): languages editors can write in (active + editorial)
 * - public(): languages served by the public API, sitemaps and hreflang
 *
 * @phpstan-import-type LanguageDefinition from LanguageRegistry
 */
class Locales
{
    /**
     * @return list<LanguageDefinition>
     */
    public static function definitions(): array
    {
        return app(LanguageRegistry::class)->definitions();
    }

    /**
     * @return LanguageDefinition|null
     */
    public static function definition(string $locale): ?array
    {
        foreach (self::definitions() as $definition) {
            if ($definition['code'] === $locale) {
                return $definition;
            }
        }

        return null;
    }

    /**
     * Languages editors can write content in.
     *
     * @return list<string>
     */
    public static function all(): array
    {
        return self::codesWhere(fn (array $definition): bool => $definition['status'] !== 'archived');
    }

    /**
     * Languages published on the public site.
     *
     * @return list<string>
     */
    public static function public(): array
    {
        return self::codesWhere(fn (array $definition): bool => $definition['status'] === 'active');
    }

    public static function default(): string
    {
        foreach (self::definitions() as $definition) {
            if ($definition['is_default']) {
                return $definition['code'];
            }
        }

        return (string) config('news.default_locale', 'bn');
    }

    public static function isValid(?string $locale): bool
    {
        return $locale !== null && in_array($locale, self::all(), true);
    }

    public static function isPublic(?string $locale): bool
    {
        return $locale !== null && in_array($locale, self::public(), true);
    }

    public static function resolve(?string $locale): string
    {
        return self::isValid($locale) ? (string) $locale : self::default();
    }

    public static function resolvePublic(?string $locale): string
    {
        return self::isPublic($locale) ? (string) $locale : self::default();
    }

    /**
     * Native display name, e.g. "বাংলা".
     */
    public static function name(string $locale): string
    {
        return self::definition($locale)['native_name']
            ?? (string) config("news.locale_names.{$locale}", $locale);
    }

    /**
     * English display name, e.g. "Bengali".
     */
    public static function englishName(string $locale): string
    {
        return self::definition($locale)['name'] ?? self::name($locale);
    }

    /**
     * BCP 47 language tag, e.g. "bn-BD".
     */
    public static function language(string $locale): string
    {
        return self::definition($locale)['bcp47']
            ?? (string) config("news.locale_languages.{$locale}", $locale);
    }

    public static function direction(string $locale): string
    {
        return self::definition($locale)['direction'] ?? 'ltr';
    }

    /**
     * Fallback chain for missing translations: language fallback, then default.
     *
     * @return list<string>
     */
    public static function fallbacks(string $locale): array
    {
        $chain = [];
        $fallback = self::definition($locale)['fallback_code'] ?? null;

        if ($fallback !== null && $fallback !== $locale && self::isValid($fallback)) {
            $chain[] = $fallback;
        }

        if (self::default() !== $locale && ! in_array(self::default(), $chain, true)) {
            $chain[] = self::default();
        }

        return $chain;
    }

    /**
     * Best-matching editable language for a piece of text, judged by its
     * script (Bengali, Arabic, Devanagari, …). Falls back to the default.
     */
    public static function guessFromText(string $text): string
    {
        $scripts = [
            'Beng' => '\p{Bengali}',
            'Arab' => '\p{Arabic}',
            'Deva' => '\p{Devanagari}',
            'Hebr' => '\p{Hebrew}',
            'Cyrl' => '\p{Cyrillic}',
            'Taml' => '\p{Tamil}',
            'Thai' => '\p{Thai}',
            'Hans' => '\p{Han}',
            'Jpan' => '[\p{Hiragana}\p{Katakana}]',
            'Kore' => '\p{Hangul}',
            'Latn' => '\p{Latin}',
        ];

        $editable = array_filter(
            self::definitions(),
            fn (array $definition): bool => in_array($definition['code'], self::all(), true),
        );

        $ascii = preg_match('/^[\x00-\x7F]*$/', $text) === 1;

        foreach ($scripts as $script => $pattern) {
            if (preg_match('/'.$pattern.'/u', $text) !== 1 && ! ($ascii && $script === 'Latn')) {
                continue;
            }

            $matches = array_values(array_filter(
                $editable,
                fn (array $definition): bool => $definition['script'] === $script
                    || ($definition['script'] === null && $script === 'Latn' && $definition['code'] === 'en'),
            ));

            usort($matches, fn (array $a, array $b): int => (int) $b['is_default'] <=> (int) $a['is_default']);

            if ($matches !== []) {
                return $matches[0]['code'];
            }
        }

        return self::default();
    }

    /**
     * Payload shared with the admin UI and the public API.
     *
     * @param  list<string>|null  $codes
     * @return list<array{code: string, name: string, english_name: string, language: string, dir: string, script: string|null, font_stack: string|null, number_system: string|null, fallbacks: list<string>, status: string, is_default: bool}>
     */
    public static function payload(?array $codes = null): array
    {
        $codes ??= self::all();

        return array_values(array_map(fn (array $definition): array => [
            'code' => $definition['code'],
            'name' => $definition['native_name'],
            'english_name' => $definition['name'],
            'language' => $definition['bcp47'],
            'dir' => $definition['direction'],
            'script' => $definition['script'],
            'font_stack' => $definition['font_stack'],
            'number_system' => $definition['number_system'],
            'fallbacks' => self::fallbacks($definition['code']),
            'status' => $definition['status'],
            'is_default' => $definition['is_default'],
        ], array_filter(
            self::definitions(),
            fn (array $definition): bool => in_array($definition['code'], $codes, true),
        )));
    }

    /**
     * @param  callable(LanguageDefinition): bool  $filter
     * @return list<string>
     */
    private static function codesWhere(callable $filter): array
    {
        $codes = [];

        foreach (self::definitions() as $definition) {
            if ($definition['is_default'] || $filter($definition)) {
                $codes[] = $definition['code'];
            }
        }

        return $codes;
    }
}
