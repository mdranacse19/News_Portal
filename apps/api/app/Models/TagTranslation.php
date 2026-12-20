<?php

namespace App\Models;

use App\Models\Concerns\RemembersOldSlugs;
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
    use RemembersOldSlugs;

    protected $fillable = ['locale', 'name', 'slug'];
}
