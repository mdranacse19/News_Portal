<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * A provider API key saved from the admin panel.
 *
 * Deliberately has no activity log: the key must never be written anywhere in
 * plain text. The controller records "key changed" without the value.
 *
 * @property int $id
 * @property string $provider
 * @property string $api_key decrypted on read
 * @property string $last_four
 * @property int|null $updated_by
 */
class AiCredential extends Model
{
    public const CACHE_KEY = 'ai:credentials';

    protected $fillable = ['provider', 'api_key', 'last_four', 'updated_by'];

    protected $hidden = ['api_key'];

    protected function casts(): array
    {
        return ['api_key' => 'encrypted'];
    }

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget(self::CACHE_KEY));
        static::deleted(fn () => Cache::forget(self::CACHE_KEY));
    }
}
