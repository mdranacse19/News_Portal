<?php

namespace App\Services\Media;

use App\Models\MediaFile;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Drivers\Gd\Driver as GdDriver;
use Intervention\Image\Drivers\Imagick\Driver as ImagickDriver;
use Intervention\Image\Encoders\WebpEncoder;
use Intervention\Image\ImageManager;
use Intervention\Image\Interfaces\ImageInterface;
use Intervention\Image\Interfaces\ImageManagerInterface;

/**
 * Converts master images and their responsive renditions (thumb, card, hero, og)
 * to stripped WebP files.
 */
class ImageVariantGenerator
{
    public function manager(): ImageManagerInterface
    {
        return ImageManager::usingDriver(
            config('news.media.image_driver') === 'imagick' ? new ImagickDriver : new GdDriver,
        );
    }

    /**
     * Orient, cap dimensions, strip metadata (EXIF/GPS) and encode as WebP.
     *
     * @return array{0: string, 1: int, 2: int}
     */
    public function encodeMasterPath(string $path): array
    {
        return $this->encodeMasterImage($this->manager()->decodePath($path));
    }

    /**
     * @return array{0: string, 1: int, 2: int}
     */
    public function encodeMasterBinary(string $binary): array
    {
        return $this->encodeMasterImage($this->manager()->decodeBinary($binary));
    }

    /**
     * @return array<string, string> variant name => storage path
     */
    public function generate(MediaFile $media, ?string $binary = null): array
    {
        if (! $media->isImage()) {
            return [];
        }

        $disk = Storage::disk($media->disk);
        $binary ??= $disk->get($media->path);

        if ($binary === null) {
            return [];
        }

        $this->deleteVariants($media);

        /** @var array<string, array{0: int, 1: int}> $sizes */
        $sizes = config('news.media.variants', []);
        $quality = min(100, max(1, (int) config('news.media.webp_quality', 82)));
        $base = preg_replace('/\.[^.\/]+$/', '', $media->path);
        $variants = [];

        foreach ($sizes as $name => [$width, $height]) {
            $image = $this->manager()->decodeBinary($binary)->orient();
            $encoded = $image->coverDown($width, $height)->encode(new WebpEncoder($quality, strip: true));
            $path = "{$base}-{$name}.webp";

            $disk->put($path, $encoded->toString(), MediaFile::storageVisibility());
            $variants[$name] = $path;
        }

        $media->forceFill(['variants' => $variants])->saveQuietly();

        return $variants;
    }

    public function deleteVariants(MediaFile $media): void
    {
        $paths = array_values($media->variants ?? []);

        if ($paths !== []) {
            Storage::disk($media->disk)->delete($paths);
        }
    }

    /**
     * @return array{0: string, 1: int, 2: int}
     */
    private function encodeMasterImage(ImageInterface $image): array
    {
        $max = (int) config('news.media.max_dimension', 2560);
        $quality = min(100, max(85, (int) config('news.media.webp_quality', 82)));

        $image->orient()->scaleDown($max, $max);
        $binary = $image->encode(new WebpEncoder($quality, strip: true))->toString();

        return [$binary, $image->width(), $image->height()];
    }
}
