<?php

namespace App\Models;

use App\Enums\MediaType;
use App\Support\Locales;
use Database\Factories\MediaFileFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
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
 */
class MediaFile extends Model
{
    /** @use HasFactory<MediaFileFactory> */
    use HasFactory;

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

    protected static function booted(): void
    {
        static::deleted(function (MediaFile $media): void {
            Storage::disk($media->disk)->delete([$media->path, ...array_values($media->variants ?? [])]);
        });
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
     * @return array<string, mixed>
     */
    public function toAdminArray(): array
    {
        return [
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
