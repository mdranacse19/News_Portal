<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * URL slugs for bilingual content. English text is transliterated to ASCII;
 * Bengali (or any non-Latin) text keeps its letters so the slug stays readable.
 */
class Slug
{
    private const MAX_LENGTH = 180;

    public static function make(string $text): string
    {
        $text = trim($text);

        if (preg_match('/^[\x00-\x7F]*$/', $text) === 1) {
            return Str::limit(Str::slug($text), self::MAX_LENGTH, '');
        }

        $slug = mb_strtolower($text);
        $slug = (string) preg_replace('/[^\p{L}\p{M}\p{N}]+/u', '-', $slug);
        $slug = trim($slug, '-');

        return trim(mb_substr($slug, 0, self::MAX_LENGTH), '-');
    }

    /**
     * A slug that is free for this locale in a `*_translations` table.
     *
     * @param  string  $ownerColumn  foreign key of the translated model, e.g. "article_id"
     */
    public static function unique(
        string $source,
        string $table,
        string $locale,
        string $ownerColumn,
        ?int $ownerId = null,
    ): string {
        $base = self::make($source);

        if ($base === '') {
            $base = Str::lower(Str::random(8));
        }

        $candidate = $base;
        $suffix = 2;

        while (self::taken($table, $locale, $candidate, $ownerColumn, $ownerId)) {
            $candidate = $base.'-'.$suffix++;
        }

        return $candidate;
    }

    private static function taken(string $table, string $locale, string $slug, string $ownerColumn, ?int $ownerId): bool
    {
        return DB::table($table)
            ->where('locale', $locale)
            ->where('slug', $slug)
            ->when($ownerId !== null, fn ($query) => $query->where($ownerColumn, '!=', $ownerId))
            ->exists();
    }
}
