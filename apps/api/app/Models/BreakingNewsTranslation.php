<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $breaking_news_id
 * @property string $locale
 * @property string $headline
 */
class BreakingNewsTranslation extends Model
{
    public const FIELDS = ['headline'];

    protected $fillable = ['locale', 'headline'];

    /**
     * @return BelongsTo<BreakingNews, $this>
     */
    public function breakingNews(): BelongsTo
    {
        return $this->belongsTo(BreakingNews::class);
    }
}
