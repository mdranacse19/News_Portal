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
 * @property string $name
 * @property AdPlacement $placement
 * @property string $type
 * @property int|null $media_file_id
 * @property string|null $link_url
 * @property string|null $html_code
 * @property string|null $adsense_slot
 * @property string|null $locale
 * @property string $device
 * @property CarbonImmutable|null $starts_at
 * @property CarbonImmutable|null $ends_at
 * @property bool $is_active
 * @property int $priority
 * @property int $impressions
 * @property int $clicks
 */
class Advertisement extends Model
{
    use LogsActivity;

    public const TYPES = ['image', 'html', 'adsense'];

    public const DEVICES = ['all', 'desktop', 'mobile'];

    protected $fillable = [
        'name', 'placement', 'type', 'media_file_id', 'link_url', 'html_code', 'adsense_slot',
        'locale', 'device', 'starts_at', 'ends_at', 'is_active', 'priority',
    ];

    protected function casts(): array
    {
        return [
            'placement' => AdPlacement::class,
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_active' => 'boolean',
            'priority' => 'integer',
            'impressions' => 'integer',
            'clicks' => 'integer',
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
     * @param  Builder<Advertisement>  $query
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
        return LogOptions::defaults()->useLogName('content')->logExcept(['impressions', 'clicks'])->logOnlyDirty()->dontLogEmptyChanges();
    }
}
