<?php

namespace App\Services\Media;

use App\Enums\MediaType;
use App\Jobs\GenerateImageVariants;
use App\Models\MediaFile;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Encoders\JpegEncoder;
use Intervention\Image\Encoders\PngEncoder;
use Intervention\Image\Encoders\WebpEncoder;
use InvalidArgumentException;

class MediaUploader
{
    public function __construct(private readonly ImageVariantGenerator $images) {}

    /**
     * Store an upload in the media library. Identical files (same hash) are
     * reused instead of being stored twice.
     *
     * @param  array{alt?: array<string, string|null>, caption?: array<string, string|null>, credit?: string|null}  $meta
     */
    public function store(UploadedFile $file, ?User $uploader = null, array $meta = []): MediaFile
    {
        $hash = (string) hash_file('sha256', $file->getRealPath());

        $existing = MediaFile::query()->where('hash', $hash)->first();

        if ($existing) {
            return $existing;
        }

        $extension = self::safeExtension($file);
        $type = MediaType::fromExtension($extension);
        $disk = (string) config('news.media.disk', 'public');
        $visibility = MediaFile::storageVisibility();
        $path = 'media/'.now()->format('Y/m').'/'.Str::ulid()->toBase32().'.'.$extension;

        [$width, $height] = [null, null];

        if ($type === MediaType::IMAGE) {
            [$binary, $width, $height] = $this->normalizeImage($file, $extension);
            Storage::disk($disk)->put($path, $binary, $visibility);
        } else {
            Storage::disk($disk)->putFileAs(dirname($path), $file, basename($path), $visibility);
        }

        $media = MediaFile::query()->create([
            'disk' => $disk,
            'path' => $path,
            'type' => $type,
            'original_name' => Str::limit($file->getClientOriginalName(), 250, ''),
            'mime_type' => (string) ($file->getMimeType() ?? $file->getClientMimeType()),
            'extension' => $extension,
            'size' => (int) $file->getSize(),
            'width' => $width,
            'height' => $height,
            'alt' => $meta['alt'] ?? null,
            'caption' => $meta['caption'] ?? null,
            'credit' => $meta['credit'] ?? null,
            'hash' => $hash,
            'uploaded_by' => $uploader?->id,
        ]);

        if ($type === MediaType::IMAGE) {
            GenerateImageVariants::dispatch($media);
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
     * Fix orientation, strip metadata (GPS etc.) and cap very large images.
     * Animated GIFs are kept untouched.
     *
     * @return array{0: string, 1: int, 2: int}
     */
    private function normalizeImage(UploadedFile $file, string $extension): array
    {
        $image = $this->images->manager()->decodePath($file->getRealPath());

        if ($extension === 'gif') {
            return [(string) file_get_contents($file->getRealPath()), $image->width(), $image->height()];
        }

        $max = (int) config('news.media.max_dimension', 2560);
        $image->orient()->scaleDown($max, $max);

        $encoder = match ($extension) {
            'png' => new PngEncoder(strip: true),
            'webp' => new WebpEncoder(88, strip: true),
            default => new JpegEncoder(88, progressive: true, strip: true),
        };

        $binary = $image->encode($encoder)->toString();

        return [$binary, $image->width(), $image->height()];
    }
}
