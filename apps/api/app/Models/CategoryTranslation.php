<?php

namespace App\Models;

use App\Models\Concerns\RemembersOldSlugs;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $category_id
 * @property string $locale
 * @property string $name
 * @property string $slug
 * @property string|null $description
 * @property string|null $seo_title
 * @property string|null $seo_description
 */
class CategoryTranslation extends Model
{
    use RemembersOldSlugs;

    protected $fillable = ['locale', 'name', 'slug', 'description', 'seo_title', 'seo_description'];

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }
}
