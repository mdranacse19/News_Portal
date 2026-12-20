<?php

namespace App\Models;

use App\Enums\ArticleStatus;
use App\Enums\VideoProvider;
use App\Models\Concerns\HasTranslations;
use Carbon\CarbonImmutable;
use Database\Factories\ArticleFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * @property int $id
 * @property int|null $category_id
 * @property int|null $author_id
 * @property int|null $created_by
 * @property int|null $updated_by
 * @property ArticleStatus $status
 * @property CarbonImmutable|null $publish_at
 * @property CarbonImmutable|null $published_at
 * @property bool $is_featured
 * @property bool $is_breaking
 * @property int|null $featured_media_id
 * @property string|null $video_url
 * @property VideoProvider|null $video_provider
 * @property string|null $video_id
 * @property int|null $video_media_id
 * @property int $view_count
 * @property int $reading_time
 * @property string|null $preview_token
 * @property CarbonImmutable|null $deleted_at
 */
class Article extends Model
{
    /** @use HasFactory<ArticleFactory> */
    use HasFactory;

    /** @use HasTranslations<ArticleTranslation> */
    use HasTranslations;

    use LogsActivity;
    use SoftDeletes;

    protected $fillable = [
        'category_id', 'author_id', 'created_by', 'updated_by', 'status', 'publish_at', 'published_at',
        'is_featured', 'is_breaking', 'featured_media_id', 'video_url', 'video_provider', 'video_id',
        'video_media_id', 'reading_time',
    ];

    protected function casts(): array
    {
        return [
            'status' => ArticleStatus::class,
            'video_provider' => VideoProvider::class,
            'publish_at' => 'datetime',
            'published_at' => 'datetime',
            'is_featured' => 'boolean',
            'is_breaking' => 'boolean',
            'view_count' => 'integer',
            'reading_time' => 'integer',
        ];
    }

    /**
     * @return HasMany<ArticleTranslation, $this>
     */
    public function translations(): HasMany
    {
        return $this->hasMany(ArticleTranslation::class);
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class)->withTrashed();
    }

    /**
     * @return BelongsTo<Author, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(Author::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return BelongsTo<MediaFile, $this>
     */
    public function featuredMedia(): BelongsTo
    {
        return $this->belongsTo(MediaFile::class, 'featured_media_id');
    }

    /**
     * @return BelongsTo<MediaFile, $this>
     */
    public function videoMedia(): BelongsTo
    {
        return $this->belongsTo(MediaFile::class, 'video_media_id');
    }

    /**
     * @return BelongsToMany<Tag, $this>
     */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }

    /**
     * @return HasMany<ArticleRevision, $this>
     */
    public function revisions(): HasMany
    {
        return $this->hasMany(ArticleRevision::class)->latest('id');
    }

    /**
     * @return HasOne<ArticlePendingChange, $this>
     */
    public function pendingChange(): HasOne
    {
        return $this->hasOne(ArticlePendingChange::class);
    }

    /**
     * @return HasMany<ArticleNote, $this>
     */
    public function notes(): HasMany
    {
        return $this->hasMany(ArticleNote::class)->latest('id');
    }

    /**
     * Live or queued to go live: content changes by someone without publish
     * rights wait for approval.
     */
    public function isApproved(): bool
    {
        return in_array($this->status, [ArticleStatus::PUBLISHED, ArticleStatus::SCHEDULED], true);
    }

    /**
     * Live on the public site.
     *
     * @param  Builder<Article>  $query
     */
    public function scopePublished(Builder $query): void
    {
        $query->where('status', ArticleStatus::PUBLISHED)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    /**
     * @param  Builder<Article>  $query
     */
    public function scopeDueForPublishing(Builder $query): void
    {
        $query->where('status', ArticleStatus::SCHEDULED)->where('publish_at', '<=', now());
    }

    public function isPublished(): bool
    {
        return $this->status === ArticleStatus::PUBLISHED
            && $this->published_at !== null
            && $this->published_at->lte(now());
    }

    public function ensurePreviewToken(): string
    {
        if ($this->preview_token === null) {
            $this->forceFill(['preview_token' => Str::random(48)])->saveQuietly();
        }

        return (string) $this->preview_token;
    }

    public function embedUrl(): ?string
    {
        if ($this->video_provider === null || $this->video_id === null) {
            return null;
        }

        return $this->video_provider->embedUrl($this->video_id, $this->video_url);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('content')
            ->logOnly(['status', 'category_id', 'author_id', 'publish_at', 'is_featured', 'is_breaking', 'featured_media_id', 'video_url'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }
}
