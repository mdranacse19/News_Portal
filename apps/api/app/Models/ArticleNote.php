<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A review note or workflow event on a story's timeline.
 *
 * @property int $id
 * @property int $article_id
 * @property int|null $user_id
 * @property string $kind
 * @property string|null $body
 * @property CarbonImmutable|null $created_at
 */
class ArticleNote extends Model
{
    public const NOTE = 'note';

    public const SUBMITTED = 'submitted';

    public const SENT_BACK = 'sent_back';

    public const SCHEDULED = 'scheduled';

    public const PUBLISHED = 'published';

    public const UNPUBLISHED = 'unpublished';

    public const CHANGES_PROPOSED = 'changes_proposed';

    public const CHANGES_APPLIED = 'changes_applied';

    public const CHANGES_DISCARDED = 'changes_discarded';

    protected $fillable = ['user_id', 'kind', 'body'];

    /**
     * @return BelongsTo<Article, $this>
     */
    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
