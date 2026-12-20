<?php

namespace App\Services\Media;

use App\Enums\MediaType;
use App\Models\MediaFile;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;

class MediaUploader
{
    public function __construct(private readonly ImageVariantGenerator $images) {}

    /**
     * Store an upload in the media library. Every image upload (JPG, PNG, GIF,
     * WebP) is converted to stripped WebP along with its WebP variants; identical
     * uploads (same SHA-256 hash) reuse the existing record.
     *
     * @param  array{alt?: array<string, string|null>, caption?: array<string, string|null>, credit?: string|null}  $meta
     */
    public function store(UploadedFile $file, ?User $uploader = null, array $meta = []): MediaFile
    {
        $hash = (string) hash_file('sha256', $file->getRealPath());

        $existing = MediaFile::withTrashed()->where('hash', $hash)->first();

        if ($existing) {
            if ($existing->trashed()) {
                $existing->restore();
            }

            return $existing;
        }

        $inputExtension = self::safeExtension($file);
        $type = MediaType::fromExtension($inputExtension);
        $storedExtension = $type === MediaType::IMAGE ? 'webp' : $inputExtension;
        $disk = (string) config('news.media.disk', 'public');
        $visibility = MediaFile::storageVisibility();
        $path = 'media/'.now()->format('Y/m').'/'.Str::ulid()->toBase32().'.'.$storedExtension;

        [$binary, $width, $height] = [null, null, null];

        if ($type === MediaType::IMAGE) {
            [$binary, $width, $height] = $this->images->encodeMasterPath($file->getRealPath());
            Storage::disk($disk)->put($path, $binary, $visibility);
            $mimeType = 'image/webp';
            $size = strlen($binary);
            $originalName = self::webpOriginalName($file->getClientOriginalName());
        } else {
            Storage::disk($disk)->putFileAs(dirname($path), $file, basename($path), $visibility);
            $mimeType = (string) ($file->getMimeType() ?? $file->getClientMimeType());
            $size = (int) $file->getSize();
            $originalName = Str::limit($file->getClientOriginalName(), 250, '');
        }

        $media = MediaFile::query()->create([
            'disk' => $disk,
            'path' => $path,
            'type' => $type,
            'original_name' => $originalName,
            'mime_type' => $mimeType,
            'extension' => $storedExtension,
            'size' => $size,
            'width' => $width,
            'height' => $height,
            'alt' => $meta['alt'] ?? null,
            'caption' => $meta['caption'] ?? null,
            'credit' => $meta['credit'] ?? null,
            'hash' => $hash,
            'uploaded_by' => $uploader?->id,
        ]);

        if ($type === MediaType::IMAGE) {
            $this->images->generate($media, $binary);
        }

        return $media->refresh();
    }

    /**
     * Stored files keep an allowlisted extension only, so nothing uploaded can be
     * executed or served as HTML by the web server.
     */
    public static function safeExtension(UploadedFile $file): string
    {
        $media = config('news.media');
        $allowed = [...$media['image_mimes'], ...$media['video_mimes'], ...$media['document_mimes']];
        $extension = strtolower($file->getClientOriginalExtension());

        if (in_array($extension, $allowed, true)) {
            return $extension;
        }

        $guessed = strtolower((string) $file->guessExtension());

        if (in_array($guessed, $allowed, true)) {
            return $guessed;
        }

        throw new InvalidArgumentException("Refusing to store a .{$extension} upload.");
    }

    /**
     * Keep the human-readable stem while reflecting that stored images are WebP.
     */
    public static function webpOriginalName(string $name): string
    {
        $stem = trim((string) pathinfo($name, PATHINFO_FILENAME));

        if ($stem === '') {
            $stem = 'image';
        }

        return Str::limit($stem, 245, '').'.webp';
    }
}
