<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Key/value site settings, grouped (e.g. "general", "social", "integrations").
 *
 * @property int $id
 * @property string $group
 * @property string $key
 * @property mixed $value
 */
class Setting extends Model
{
    use LogsActivity;

    private const CACHE_KEY = 'settings:all';

    protected $fillable = ['group', 'key', 'value'];

    protected function casts(): array
    {
        return ['value' => 'json'];
    }

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget(self::CACHE_KEY));
        static::deleted(fn () => Cache::forget(self::CACHE_KEY));
    }

    public static function get(string $group, string $key, mixed $default = null): mixed
    {
        return self::cached()[$group][$key] ?? $default;
    }

    public static function put(string $group, string $key, mixed $value): void
    {
        self::query()->updateOrCreate(['group' => $group, 'key' => $key], ['value' => $value]);
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public static function group(string $group): array
    {
        return self::cached()[$group] ?? [];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private static function cached(): array
    {
        /** @var array<string, array<string, mixed>> */
        return Cache::rememberForever(self::CACHE_KEY, function (): array {
            $settings = [];

            foreach (self::query()->get(['group', 'key', 'value']) as $setting) {
                $settings[$setting->group][$setting->key] = $setting->value;
            }

            return $settings;
        });
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->useLogName('content')->logFillable()->logOnlyDirty()->dontLogEmptyChanges();
    }
}
