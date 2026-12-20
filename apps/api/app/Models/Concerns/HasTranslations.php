<?php

namespace App\Models\Concerns;

use App\Models\SlugRedirect;
use App\Support\Locales;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * Per-locale rows in a `*_translations` table (one row per locale).
 *
 * @template TTranslation of Model
 */
trait HasTranslations
{
    /**
     * @return HasMany<TTranslation, $this>
     */
    abstract public function translations(): HasMany;

    /**
     * The translation for a locale, falling back along the language's fallback
     * chain (its fallback language, then the default), then any locale.
     *
     * @return TTranslation|null
     */
    public function translation(?string $locale = null, bool $fallback = true): ?Model
    {
        $locale = Locales::resolve($locale);
        $translations = $this->translations;

        $match = $translations->firstWhere('locale', $locale);

        if ($match !== null || ! $fallback) {
            return $match;
        }

        foreach (Locales::fallbacks($locale) as $fallbackLocale) {
            $fallbackMatch = $translations->firstWhere('locale', $fallbackLocale);

            if ($fallbackMatch !== null) {
                return $fallbackMatch;
            }
        }

        return $translations->first();
    }

    public function translated(string $attribute, ?string $locale = null): mixed
    {
        return $this->translation($locale)?->getAttribute($attribute);
    }

    /**
     * @return list<string>
     */
    public function availableLocales(): array
    {
        return array_values($this->translations->pluck('locale')->map(fn (mixed $locale): string => (string) $locale)->all());
    }

    /**
     * Translations keyed by locale, with every configured locale present (empty when missing).
     *
     * @param  list<string>  $attributes
     * @return array<string, array<string, mixed>>
     */
    public function translationsForForm(array $attributes): array
    {
        $form = [];

        foreach (Locales::all() as $locale) {
            $row = $this->translations->firstWhere('locale', $locale);

            foreach ($attributes as $attribute) {
                $form[$locale][$attribute] = $row?->getAttribute($attribute);
            }
        }

        return $form;
    }

    /**
     * Upsert one row per locale. A locale with no content is removed.
     *
     * @param  array<string, array<string, mixed>>  $translations
     */
    public function syncTranslations(array $translations, string $requiredAttribute): void
    {
        foreach ($translations as $locale => $attributes) {
            if (! Locales::isValid($locale)) {
                continue;
            }

            if (blank($attributes[$requiredAttribute] ?? null)) {
                $this->translations()->where('locale', $locale)->delete();

                continue;
            }

            $this->translations()->updateOrCreate(['locale' => $locale], $attributes);
        }

        $this->unsetRelation('translations');
    }

    /**
     * @param  Builder<static>  $query
     */
    public function scopeWhereTranslatedSlug(Builder $query, string $slug, string $locale): void
    {
        $query->whereHas('translations', fn (Builder $inner) => $inner->where('locale', $locale)->where('slug', $slug));
    }

    /**
     * Public lookup: the current slug, or one it had before (see RemembersOldSlugs).
     *
     * @param  Builder<static>  $query
     */
    public function scopeWhereCurrentOrOldSlug(Builder $query, string $slug, string $locale): void
    {
        $query->where(fn (Builder $inner) => $inner
            ->whereHas('translations', fn (Builder $translation) => $translation->where('locale', $locale)->where('slug', $slug))
            ->orWhereIn($this->getQualifiedKeyName(), SlugRedirect::query()
                ->select('owner_id')
                ->where('type', Str::snake(class_basename(static::class)))
                ->where('locale', $locale)
                ->where('old_slug', $slug)));
    }

    /**
     * @param  Builder<static>  $query
     */
    public function scopeSearchTranslations(Builder $query, ?string $term, string $column = 'name'): void
    {
        if ($term === null || trim($term) === '') {
            return;
        }

        $query->whereHas('translations', fn (Builder $inner) => $inner->where($column, 'like', '%'.trim($term).'%'));
    }
}
