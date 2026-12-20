<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Database\Factories\AuthorFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property int|null $user_id
 * @property int|null $photo_media_id
 * @property string|null $email
 * @property array<string, string|null>|null $social
 * @property bool $is_active
 */
class Author extends Model
{
    /** @use HasFactory<AuthorFactory> */
    use HasFactory;

    /** @use HasTranslations<AuthorTranslation> */
    use HasTranslations;

    use SoftDeletes;

    /** Social profiles an author may link to. */
    public const SOCIAL_NETWORKS = ['facebook', 'x', 'youtube', 'linkedin', 'website'];

    protected $fillable = ['user_id', 'photo_media_id', 'email', 'social', 'is_active'];

    protected function casts(): array
    {
        return [
            'social' => 'array',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return HasMany<AuthorTranslation, $this>
     */
    public function translations(): HasMany
    {
        return $this->hasMany(AuthorTranslation::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<MediaFile, $this>
     */
    public function photo(): BelongsTo
    {
        return $this->belongsTo(MediaFile::class, 'photo_media_id');
    }

    /**
     * @return HasMany<Article, $this>
     */
    public function articles(): HasMany
    {
        return $this->hasMany(Article::class);
    }
}
