<?php

namespace App\Models;

use App\Enums\MediaType;
use App\Support\Locales;
use Carbon\CarbonImmutable;
use Database\Factories\MediaFileFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

/**
 * @property int $id
 * @property string $disk
 * @property string $path
 * @property MediaType $type
 * @property string $original_name
 * @property string $mime_type
 * @property string $extension
 * @property int $size
 * @property int|null $width
 * @property int|null $height
 * @property array<string, string|null>|null $alt
 * @property array<string, string|null>|null $caption
 * @property string|null $credit
 * @property array<string, string>|null $variants
 * @property string|null $hash
 * @property int|null $uploaded_by
 * @property CarbonImmutable|null $deleted_at
 */
class MediaFile extends Model
{
    /** @use HasFactory<MediaFileFactory> */
    use HasFactory;

    use Prunable;
    use SoftDeletes;

    protected $fillable = [
        'disk', 'path', 'type', 'original_name', 'mime_type', 'extension', 'size',
        'width', 'height', 'alt', 'caption', 'credit', 'variants', 'hash', 'uploaded_by',
    ];

    protected function casts(): array
    {
        return [
            'type' => MediaType::class,
            'size' => 'integer',
            'width' => 'integer',
            'height' => 'integer',
            'alt' => 'array',
            'caption' => 'array',
            'variants' => 'array',
        ];
    }

    /** Days a file stays in Trash before it is removed for good. */
    public const TRASH_DAYS = 30;

    protected static function booted(): void
    {
        static::forceDeleted(function (MediaFile $media): void {
            Storage::disk($media->disk)->delete([$media->path, ...array_values($media->variants ?? [])]);
        });
    }

    /**
     * @return Builder<static>
     */
    public function prunable(): Builder
    {
        return static::query()->onlyTrashed()->where('deleted_at', '<=', now()->subDays(self::TRASH_DAYS));
    }

    /**
     * Where this file is used, so editors see the impact before deleting it.
     *
     * @return array{stories: int, galleries: int, other: int}
     */
    public function usage(): array
    {
        $paths = array_values(array_filter([$this->path, ...array_values($this->variants ?? [])]));

        $stories = Article::withTrashed()
            ->where(function (Builder $query) use ($paths): void {
                $query->where('featured_media_id', $this->id)
                    ->orWhere('video_media_id', $this->id)
                    ->orWhereHas('translations', function (Builder $translation) use ($paths): void {
                        $translation->where(function (Builder $body) use ($paths): void {
                            foreach ($paths as $path) {
                                $body->orWhere('body', 'like', '%'.$path.'%');
                            }
                        });
                    });
            })
            ->count();

        $galleries = Gallery::withTrashed()
            ->where(fn (Builder $query) => $query->where('cover_media_id', $this->id)
                ->orWhereHas('items', fn (Builder $item) => $item->where('media_file_id', $this->id)))
            ->count();

        $other = Author::query()->where('photo_media_id', $this->id)->count()
            + Banner::query()->where('media_file_id', $this->id)->count()
            + Advertisement::query()->where('media_file_id', $this->id)->count();

        return ['stories' => $stories, 'galleries' => $galleries, 'other' => $other];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public static function storageVisibility(): string
    {
        return config('news.media.visibility') === 'private' ? 'private' : 'public';
    }

    public function url(): string
    {
        return $this->urlFor($this->path);
    }

    /**
     * URL of a resized variant, or the original when the variant does not exist.
     */
    public function variantUrl(string $variant): string
    {
        $path = $this->variants[$variant] ?? null;

        return $path ? $this->urlFor($path) : $this->url();
    }

    private function urlFor(string $path): string
    {
        $disk = Storage::disk($this->disk);

        if (self::storageVisibility() === 'public') {
            return $disk->url($path);
        }

        return $disk->temporaryUrl($path, now()->addMinutes(max(1, (int) config('news.media.signed_url_ttl', 1440))));
    }

    public function altText(?string $locale = null): ?string
    {
        $locale = Locales::resolve($locale);

        return $this->alt[$locale] ?? $this->alt[Locales::default()] ?? null;
    }

    public function captionText(?string $locale = null): ?string
    {
        $locale = Locales::resolve($locale);

        return $this->caption[$locale] ?? $this->caption[Locales::default()] ?? null;
    }

    public function isImage(): bool
    {
        return $this->type === MediaType::IMAGE;
    }

    /**
     * @param  User|null  $viewer  adds `can_update` for the media library
     * @return array<string, mixed>
     */
    public function toAdminArray(?User $viewer = null): array
    {
        $extra = $viewer ? ['can_update' => $viewer->can('update', $this)] : [];

        return $extra + [
            'id' => $this->id,
            'type' => $this->type->value,
            'url' => $this->url(),
            'thumb_url' => $this->isImage() ? $this->variantUrl('thumb') : null,
            'original_name' => $this->original_name,
            'mime_type' => $this->mime_type,
            'size' => $this->size,
            'width' => $this->width,
            'height' => $this->height,
            'alt' => $this->alt ?? [],
            'caption' => $this->caption ?? [],
            'credit' => $this->credit,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
