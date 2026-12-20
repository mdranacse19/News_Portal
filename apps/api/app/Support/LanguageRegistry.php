<?php

namespace App\Support;

use App\Models\Language;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Cache;

/**
 * Loads the language registry once per request: languages table (cached),
 * falling back to config/news.php when the table is missing or empty.
 *
 * @phpstan-type LanguageDefinition array{
 *     code: string,
 *     bcp47: string,
 *     name: string,
 *     native_name: string,
 *     direction: string,
 *     script: string|null,
 *     font_stack: string|null,
 *     number_system: string|null,
 *     fallback_code: string|null,
 *     status: string,
 *     is_default: bool,
 *     sort_order: int,
 * }
 */
class LanguageRegistry
{
    public const CACHE_KEY = 'news.languages.registry';

    /** @var list<LanguageDefinition>|null */
    private ?array $definitions = null;

    /**
     * @return list<LanguageDefinition>
     */
    public function definitions(): array
    {
        return $this->definitions ??= $this->load();
    }

    public function flush(): void
    {
        $this->definitions = null;

        Cache::forget(self::CACHE_KEY);
    }

    /**
     * @return list<LanguageDefinition>
     */
    private function load(): array
    {
        /** @var list<LanguageDefinition>|null $cached */
        $cached = Cache::get(self::CACHE_KEY);

        if (is_array($cached) && $cached !== []) {
            return $cached;
        }

        try {
            $rows = array_values(Language::query()
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
                ->map(fn (Language $language): array => [
                    'code' => $language->code,
                    'bcp47' => $language->bcp47,
                    'name' => $language->name,
                    'native_name' => $language->native_name,
                    'direction' => $language->direction,
                    'script' => $language->script,
                    'font_stack' => $language->font_stack,
                    'number_system' => $language->number_system,
                    'fallback_code' => $language->fallback_code,
                    'status' => $language->status->value,
                    'is_default' => $language->is_default,
                    'sort_order' => $language->sort_order,
                ])
                ->all());
        } catch (QueryException) {
            return $this->fromConfig();
        }

        if ($rows === []) {
            return $this->fromConfig();
        }

        Cache::forever(self::CACHE_KEY, $rows);

        return $rows;
    }

    /**
     * @return list<LanguageDefinition>
     */
    private function fromConfig(): array
    {
        /** @var list<string> $codes */
        $codes = config('news.locales', ['bn', 'en']);
        $default = (string) config('news.default_locale', $codes[0] ?? 'bn');

        $definitions = [];

        foreach ($codes as $index => $code) {
            $native = (string) config("news.locale_names.{$code}", $code);

            $definitions[] = [
                'code' => $code,
                'bcp47' => (string) config("news.locale_languages.{$code}", $code),
                'name' => $native,
                'native_name' => $native,
                'direction' => 'ltr',
                'script' => null,
                'font_stack' => null,
                'number_system' => null,
                'fallback_code' => null,
                'status' => 'active',
                'is_default' => $code === $default,
                'sort_order' => $index,
            ];
        }

        return $definitions;
    }
}
