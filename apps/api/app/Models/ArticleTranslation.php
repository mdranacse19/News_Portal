<?php

namespace App\Models;

use App\Models\Concerns\RemembersOldSlugs;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $article_id
 * @property string $locale
 * @property string $title
 * @property string $slug
 * @property string|null $kicker
 * @property string|null $summary
 * @property string|null $body
 * @property string|null $seo_title
 * @property string|null $seo_description
 */
class ArticleTranslation extends Model
{
    use RemembersOldSlugs;

    public const FIELDS = ['title', 'slug', 'kicker', 'summary', 'body', 'seo_title', 'seo_description'];

    protected $fillable = ['locale', ...self::FIELDS];

    /**
     * @return BelongsTo<Article, $this>
     */
    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class);
    }
}
