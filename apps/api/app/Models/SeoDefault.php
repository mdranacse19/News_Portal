<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property string $locale
 * @property string $site_name
 * @property string $title_separator
 * @property string|null $default_title
 * @property string|null $default_description
 * @property int|null $og_image_id
 * @property string|null $twitter_handle
 */
class SeoDefault extends Model
{
    protected $fillable = ['locale', 'site_name', 'title_separator', 'default_title', 'default_description', 'og_image_id', 'twitter_handle'];

    /**
     * @return BelongsTo<MediaFile, $this>
     */
    public function ogImage(): BelongsTo
    {
        return $this->belongsTo(MediaFile::class, 'og_image_id');
    }
}
