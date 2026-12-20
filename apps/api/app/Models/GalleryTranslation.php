<?php

namespace App\Models;

use App\Models\Concerns\RemembersOldSlugs;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $gallery_id
 * @property string $locale
 * @property string $title
 * @property string $slug
 * @property string|null $description
 */
class GalleryTranslation extends Model
{
    use RemembersOldSlugs;

    protected $fillable = ['locale', 'title', 'slug', 'description'];
}
