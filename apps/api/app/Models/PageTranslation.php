<?php

namespace App\Models;

use App\Models\Concerns\RemembersOldSlugs;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $page_id
 * @property string $locale
 * @property string $title
 * @property string $slug
 * @property string|null $body
 * @property string|null $seo_description
 */
class PageTranslation extends Model
{
    use RemembersOldSlugs;

    protected $fillable = ['locale', 'title', 'slug', 'body', 'seo_description'];

    /**
     * @return BelongsTo<Page, $this>
     */
    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class);
    }
}
