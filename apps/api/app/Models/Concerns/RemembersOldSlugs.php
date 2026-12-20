<?php

namespace App\Models\Concerns;

use App\Models\SlugRedirect;
use Illuminate\Support\Str;

/**
 * For `*Translation` models with a `slug`: when the slug changes, the old one
 * is kept so the public site can send visitors to the new address.
 */
trait RemembersOldSlugs
{
    protected static function bootRemembersOldSlugs(): void
    {
        static::updated(function (self $translation): void {
            $old = $translation->getOriginal('slug');

            if (! $translation->wasChanged('slug') || blank($old)) {
                return;
            }

            SlugRedirect::query()->updateOrCreate(
                ['type' => static::slugOwnerType(), 'locale' => $translation->getAttribute('locale'), 'old_slug' => $old],
                ['owner_id' => $translation->getAttribute(static::slugOwnerType().'_id')],
            );
        });

        // A slug that is live again is no longer a redirect.
        static::saved(function (self $translation): void {
            SlugRedirect::query()
                ->where('type', static::slugOwnerType())
                ->where('locale', $translation->getAttribute('locale'))
                ->where('old_slug', $translation->getAttribute('slug'))
                ->delete();
        });
    }

    /** `ArticleTranslation` → `article` (also the owner's foreign key prefix). */
    public static function slugOwnerType(): string
    {
        return Str::snake(Str::beforeLast(class_basename(static::class), 'Translation'));
    }
}
