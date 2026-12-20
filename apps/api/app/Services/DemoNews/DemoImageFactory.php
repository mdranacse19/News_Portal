<?php

namespace App\Services\DemoNews;

use App\Models\MediaFile;
use App\Models\User;
use App\Services\Media\MediaUploader;
use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Images for demo content, stored through the normal media pipeline (WebP
 * master plus variants). By default they are generated locally; with photos
 * enabled, freely licensed stock photos are downloaded from Lorem Picsum
 * (Unsplash licence) and generated art is the fallback.
 */
class DemoImageFactory
{
    public const PHOTO_SOURCE = 'https://picsum.photos/seed/%s/%d/%d.jpg';

    public const PHOTO_CREDIT = 'Photo: Unsplash via Lorem Picsum (demo)';

    public const ART_CREDIT = 'Illustration: generated demo artwork';

    public bool $photos = false;

    public ?User $uploader = null;

    public function __construct(private readonly MediaUploader $mediaUploader) {}

    /**
     * @param  array<string, string>  $alt
     * @param  array<string, string>  $caption
     * @return array{0: MediaFile, 1: bool} the media file, and whether this call created it
     */
    public function story(string $key, int $hue, array $alt, array $caption): array
    {
        if ($this->photos) {
            $downloaded = $this->download($key, 1600, 900);

            if ($downloaded !== null) {
                return $this->store($downloaded, "demo-news-{$key}.jpg", $alt, $caption, self::PHOTO_CREDIT);
            }
        }

        return $this->store($this->art($key, $hue, 1600, 900), "demo-news-{$key}.webp", $alt, $caption, self::ART_CREDIT);
    }

    /**
     * @param  array<string, string>  $alt
     * @return array{0: MediaFile, 1: bool}
     */
    public function avatar(string $key, int $hue, array $alt): array
    {
        $size = 480;
        $canvas = $this->gradient($size, $size, $hue, $key);
        [$r, $g, $b] = $this->hsl(($hue + 180) % 360, 0.25, 0.92);
        $figure = (int) imagecolorallocatealpha($canvas, $r, $g, $b, 20);
        imagefilledellipse($canvas, intdiv($size, 2), (int) ($size * 0.38), (int) ($size * 0.36), (int) ($size * 0.36), $figure);
        imagefilledellipse($canvas, intdiv($size, 2), (int) ($size * 0.98), (int) ($size * 0.78), (int) ($size * 0.62), $figure);

        return $this->store($this->encode($canvas), "demo-news-author-{$key}.webp", $alt, [], self::ART_CREDIT);
    }

    /**
     * A banner-shaped creative with its size printed on it, like an ad-server placeholder.
     *
     * @return array{0: MediaFile, 1: bool}
     */
    public function banner(string $key, int $width, int $height, int $hue, string $label): array
    {
        $canvas = $this->gradient($width, $height, $hue, $key);
        $white = (int) imagecolorallocate($canvas, 255, 255, 255);
        $lines = array_values(array_filter([strtoupper($label), $height >= 90 ? "DEMO AD  {$width} x {$height}" : null]));
        $font = 5;
        $lineHeight = imagefontheight($font) + 6;
        $top = intdiv($height - count($lines) * $lineHeight, 2);

        foreach ($lines as $index => $line) {
            $x = max(4, intdiv($width - imagefontwidth($font) * strlen($line), 2));
            imagestring($canvas, $font, $x, $top + $index * $lineHeight, $line, $white);
        }

        return $this->store($this->encode($canvas), "demo-news-ad-{$key}.webp", ['en' => "{$label} advertisement", 'bn' => 'বিজ্ঞাপন'], [], self::ART_CREDIT);
    }

    /**
     * @param  array<string, string>  $alt
     * @param  array<string, string>  $caption
     * @return array{0: MediaFile, 1: bool}
     */
    private function store(string $binary, string $name, array $alt, array $caption, string $credit): array
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'demo-news');
        file_put_contents($path, $binary);

        try {
            $existed = MediaFile::query()->where('hash', (string) hash_file('sha256', $path))->exists();
            $mime = str_ends_with($name, '.jpg') ? 'image/jpeg' : 'image/webp';
            $file = new UploadedFile($path, $name, $mime, null, true);
            $media = $this->mediaUploader->store($file, $this->uploader, array_filter([
                'alt' => $alt,
                'caption' => $caption === [] ? null : $caption,
                'credit' => $credit,
            ], fn (mixed $value): bool => $value !== null));
        } finally {
            @unlink($path);
        }

        return [$media, ! $existed];
    }

    private function download(string $key, int $width, int $height): ?string
    {
        try {
            $response = Http::timeout(20)->retry(1, 500, throw: false)->get(sprintf(self::PHOTO_SOURCE, rawurlencode($key), $width, $height));
        } catch (Throwable) {
            return null;
        }

        $type = (string) $response->header('Content-Type');
        $body = $response->body();

        if (! $response->successful() || ! str_starts_with($type, 'image/') || strlen($body) < 1024 || strlen($body) > 8_000_000) {
            return null;
        }

        return $body;
    }

    /**
     * Soft gradient with overlapping shapes and diagonal light bands, seeded by the key
     * so every story gets its own, repeatable image.
     */
    private function art(string $key, int $hue, int $width, int $height): string
    {
        $canvas = $this->gradient($width, $height, $hue, $key);
        $seed = crc32($key);
        mt_srand($seed);

        for ($i = 0; $i < 7; $i++) {
            [$r, $g, $b] = $this->hsl(($hue + 30 + $i * 23) % 360, 0.55, 0.72);
            $color = (int) imagecolorallocatealpha($canvas, $r, $g, $b, 100);
            $size = mt_rand(180, 760);
            imagefilledellipse($canvas, mt_rand(0, $width), mt_rand(0, $height), $size, $size, $color);
        }

        $band = (int) imagecolorallocatealpha($canvas, 255, 255, 255, 115);

        for ($i = 0; $i < 3; $i++) {
            $offset = mt_rand(-400, $width);
            $thickness = mt_rand(40, 140);
            imagefilledpolygon($canvas, [
                $offset, $height,
                $offset + $thickness, $height,
                $offset + $thickness + 500, 0,
                $offset + 500, 0,
            ], $band);
        }

        mt_srand();

        return $this->encode($canvas);
    }

    private function gradient(int $width, int $height, int $hue, string $key): GdImage
    {
        $canvas = imagecreatetruecolor(max(1, $width), max(1, $height));
        $shift = crc32($key) % 40;

        for ($y = 0; $y < $height; $y++) {
            [$r, $g, $b] = $this->hsl(($hue + $shift) % 360, 0.5, 0.26 + 0.34 * ($y / $height));
            imageline($canvas, 0, $y, $width, $y, (int) imagecolorallocate($canvas, $r, $g, $b));
        }

        return $canvas;
    }

    private function encode(GdImage $canvas): string
    {
        ob_start();
        imagewebp($canvas, null, 86);

        return (string) ob_get_clean();
    }

    /**
     * @return array{0: int<0, 255>, 1: int<0, 255>, 2: int<0, 255>}
     */
    private function hsl(int $h, float $s, float $l): array
    {
        $c = (1 - abs(2 * $l - 1)) * $s;
        $x = $c * (1 - abs(fmod($h / 60, 2) - 1));
        $m = $l - $c / 2;

        [$r, $g, $b] = match (intdiv($h, 60) % 6) {
            0 => [$c, $x, 0],
            1 => [$x, $c, 0],
            2 => [0, $c, $x],
            3 => [0, $x, $c],
            4 => [$x, 0, $c],
            default => [$c, 0, $x],
        };

        $channel = fn (float $value): int => max(0, min(255, (int) round(($value + $m) * 255)));

        return [$channel($r), $channel($g), $channel($b)];
    }
}
