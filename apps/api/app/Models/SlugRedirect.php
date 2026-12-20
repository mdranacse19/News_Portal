<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $type
 * @property string $locale
 * @property string $old_slug
 * @property int $owner_id
 */
class SlugRedirect extends Model
{
    protected $fillable = ['type', 'locale', 'old_slug', 'owner_id'];

    protected function casts(): array
    {
        return ['owner_id' => 'integer'];
    }
}
