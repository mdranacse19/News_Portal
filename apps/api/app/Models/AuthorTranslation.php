<?php

namespace App\Models;

use App\Models\Concerns\RemembersOldSlugs;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $author_id
 * @property string $locale
 * @property string $name
 * @property string $slug
 * @property string|null $designation
 * @property string|null $bio
 */
class AuthorTranslation extends Model
{
    use RemembersOldSlugs;

    protected $fillable = ['locale', 'name', 'slug', 'designation', 'bio'];
}
