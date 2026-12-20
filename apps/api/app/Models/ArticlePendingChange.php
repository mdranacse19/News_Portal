<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Changes to a live or scheduled story proposed by someone without publish
 * rights. One set per story; saving again replaces it.
 *
 * @property int $id
 * @property int $article_id
 * @property int|null $user_id
 * @property array{data: array<string, mixed>, translations: array<string, array<string, mixed>>} $payload
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
class ArticlePendingChange extends Model
{
    protected $fillable = ['user_id', 'payload'];

    protected function casts(): array
    {
        return ['payload' => 'array'];
    }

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
