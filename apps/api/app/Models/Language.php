<?php

namespace App\Models;

use App\Enums\LanguageStatus;
use App\Support\LanguageRegistry;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * @property int $id
 * @property string $code
 * @property string $bcp47
 * @property string $name
 * @property string $native_name
 * @property string $direction
 * @property string|null $script
 * @property string|null $font_stack
 * @property string|null $number_system
 * @property string|null $fallback_code
 * @property LanguageStatus $status
 * @property bool $is_default
 * @property int $sort_order
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
class Language extends Model
{
    use LogsActivity;

    public const DIRECTIONS = ['ltr', 'rtl'];

    public const FONT_STACKS = ['latin', 'bengali', 'devanagari', 'arabic', 'urdu', 'cjk', 'system'];

    protected $fillable = [
        'code',
        'bcp47',
        'name',
        'native_name',
        'direction',
        'script',
        'font_stack',
        'number_system',
        'fallback_code',
        'status',
        'is_default',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'status' => LanguageStatus::class,
            'is_default' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        $flush = fn () => app(LanguageRegistry::class)->flush();

        static::saved($flush);
        static::deleted($flush);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('settings')
            ->logFillable()
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }
}
