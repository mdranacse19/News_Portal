<?php

namespace App\Http\Requests\Concerns;

use App\Support\Locales;
use App\Support\Slug;

/**
 * Form requests that accept `translations[locale][field]`. At least one locale
 * must carry the required field (e.g. a name or title); slugs are optional and
 * are made unique per locale.
 */
trait ValidatesTranslations
{
    /**
     * @param  array<string, list<mixed>>  $fields  field => rules (without required/nullable)
     * @return array<string, list<mixed>>
     */
    protected function translationRules(array $fields, string $required): array
    {
        $locales = Locales::all();
        $rules = ['translations' => ['required', 'array']];

        foreach ($locales as $locale) {
            $others = collect($locales)
                ->reject(fn (string $other): bool => $other === $locale)
                ->map(fn (string $other): string => "translations.{$other}.{$required}")
                ->implode(',');

            $rules["translations.{$locale}"] = ['nullable', 'array'];

            foreach ($fields as $field => $fieldRules) {
                $presence = match (true) {
                    $field !== $required => ['nullable'],
                    $others === '' => ['required'],
                    default => ['nullable', "required_without_all:{$others}"],
                };

                $rules["translations.{$locale}.{$field}"] = [...$presence, ...$fieldRules];
            }

            $rules["translations.{$locale}.slug"] = ['nullable', 'string', 'max:190'];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    protected function translationAttributes(string $required, string $label): array
    {
        $attributes = [];

        foreach (Locales::all() as $locale) {
            $name = config("news.locale_names.{$locale}", $locale);
            $attributes["translations.{$locale}.{$required}"] = "{$label} ({$name})";
        }

        return $attributes;
    }

    /**
     * Validated translations with unique slugs. Locales left empty carry only
     * a null required field so `syncTranslations()` removes them.
     *
     * @return array<string, array<string, mixed>>
     */
    public function translationsFor(string $table, string $ownerColumn, ?int $ownerId, string $required): array
    {
        $result = [];

        foreach (Locales::all() as $locale) {
            /** @var array<string, mixed> $row */
            $row = (array) ($this->validated("translations.{$locale}") ?? []);
            $source = trim((string) ($row[$required] ?? ''));

            if ($source === '') {
                $result[$locale] = [$required => null];

                continue;
            }

            $row[$required] = $source;
            $slugSource = trim((string) ($row['slug'] ?? '')) ?: $source;
            $row['slug'] = Slug::unique($slugSource, $table, $locale, $ownerColumn, $ownerId);
            $result[$locale] = $row;
        }

        return $result;
    }
}
