<?php

namespace App\Models;

use App\Support\InterfaceCatalog;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * @property int $id
 * @property string $locale
 * @property string $key
 * @property string $value
 * @property int|null $updated_by
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
class InterfaceTranslation extends Model
{
    use LogsActivity;

    protected $fillable = ['locale', 'key', 'value', 'updated_by'];

    protected static function booted(): void
    {
        $flush = fn () => app(InterfaceCatalog::class)->flush();

        static::saved($flush);
        static::deleted($flush);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('settings')
            ->logOnly(['locale', 'key', 'value'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }
}
