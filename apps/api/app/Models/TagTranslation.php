<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $tag_id
 * @property string $locale
 * @property string $name
 * @property string $slug
 */
class TagTranslation extends Model
{
    protected $fillable = ['locale', 'name', 'slug'];
}
