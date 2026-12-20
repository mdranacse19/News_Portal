<?php

namespace App\Support;

use App\Models\InterfaceTranslation;
use Illuminate\Support\Facades\File;

/**
 * Public-site interface text: the built-in Nuxt message files (read-only
 * baseline) merged with editor overrides from interface_translations.
 */
class InterfaceCatalog
{
    /** @var array<string, array<string, string>> */
    private array $baseCache = [];

    /** @var array<string, array<string, string>> */
    private array $overrideCache = [];

    public function flush(): void
    {
        $this->baseCache = [];
        $this->overrideCache = [];
    }

    /**
     * Built-in strings for a locale, flattened to dot keys.
     *
     * @return array<string, string>
     */
    public function base(string $locale): array
    {
        return $this->baseCache[$locale] ??= $this->readBase($locale);
    }

    /**
     * @return array<string, string>
     */
    private function readBase(string $locale): array
    {
        $path = rtrim((string) config('news.interface_source_path'), '/')."/{$locale}.json";

        if (! File::exists($path)) {
            return [];
        }

        $decoded = json_decode((string) File::get($path), true);

        return is_array($decoded) ? $this->flatten($decoded) : [];
    }

    /**
     * Every known key: the default language's built-in file plus any override key.
     *
     * @return list<string>
     */
    public function keys(): array
    {
        $keys = array_keys($this->base(Locales::default()));

        foreach (Locales::all() as $locale) {
            $keys = [...$keys, ...array_keys($this->base($locale))];
        }

        $keys = [...$keys, ...InterfaceTranslation::query()->distinct()->pluck('key')->all()];

        $keys = array_values(array_unique(array_map('strval', $keys)));
        sort($keys);

        return $keys;
    }

    /**
     * @return array<string, string>
     */
    public function overrides(string $locale): array
    {
        if (! isset($this->overrideCache[$locale])) {
            /** @var array<string, string> $overrides */
            $overrides = InterfaceTranslation::query()
                ->where('locale', $locale)
                ->pluck('value', 'key')
                ->all();

            $this->overrideCache[$locale] = $overrides;
        }

        return $this->overrideCache[$locale];
    }

    /**
     * Resolved string for server-side copy (API labels), with fallback.
     */
    public function text(string $key, string $locale, ?string $fallback = null): string
    {
        foreach ([$locale, ...Locales::fallbacks($locale)] as $candidate) {
            $value = $this->overrides($candidate)[$key] ?? $this->base($candidate)[$key] ?? null;

            if ($value !== null && $value !== '') {
                return $value;
            }
        }

        return $fallback ?? $key;
    }

    /**
     * Public-site labels per editable language, for admin previews.
     *
     * @return array<string, array{site_name: string, tagline: string, home: string, breaking: string}>
     */
    public function previewText(): array
    {
        $text = [];

        foreach (Locales::all() as $locale) {
            $text[$locale] = [
                'site_name' => $this->text('site.name', $locale, (string) config('app.name')),
                'tagline' => $this->text('site.tagline', $locale, ''),
                'home' => $this->text('nav.home', $locale, 'Home'),
                'breaking' => $this->text('home.breaking', $locale, 'Breaking'),
            ];
        }

        return $text;
    }

    /**
     * @param  array<array-key, mixed>  $messages
     * @return array<string, string>
     */
    private function flatten(array $messages, string $prefix = ''): array
    {
        $flat = [];

        foreach ($messages as $key => $value) {
            $path = $prefix === '' ? (string) $key : "{$prefix}.{$key}";

            if (is_array($value)) {
                $flat = [...$flat, ...$this->flatten($value, $path)];
            } elseif (is_scalar($value)) {
                $flat[$path] = (string) $value;
            }
        }

        return $flat;
    }
}
