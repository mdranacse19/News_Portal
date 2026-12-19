<?php

namespace App\Models;

use App\Enums\AdPlacement;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * @property int $id
 * @property AdPlacement $placement
 * @property string $title
 * @property int|null $media_file_id
 * @property string|null $link_url
 * @property bool $open_in_new_tab
 * @property string|null $locale
 * @property CarbonImmutable|null $starts_at
 * @property CarbonImmutable|null $ends_at
 * @property bool $is_active
 * @property int $sort_order
 */
class Banner extends Model
{
    use LogsActivity;

    protected $fillable = [
        'placement', 'title', 'media_file_id', 'link_url', 'open_in_new_tab', 'locale',
        'starts_at', 'ends_at', 'is_active', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'placement' => AdPlacement::class,
            'open_in_new_tab' => 'boolean',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<MediaFile, $this>
     */
    public function media(): BelongsTo
    {
        return $this->belongsTo(MediaFile::class, 'media_file_id');
    }

    /**
     * Active now, for the locale (or every locale).
     *
     * @param  Builder<Banner>  $query
     */
    public function scopeLive(Builder $query, ?string $locale = null): void
    {
        $query->where('is_active', true)
            ->where(fn (Builder $q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn (Builder $q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now()))
            ->when($locale, fn (Builder $q) => $q->where(fn (Builder $inner) => $inner->whereNull('locale')->orWhere('locale', $locale)));
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->useLogName('content')->logFillable()->logOnlyDirty()->dontLogEmptyChanges();
    }
}
