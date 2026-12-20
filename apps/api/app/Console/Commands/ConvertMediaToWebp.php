<?php

namespace App\Console\Commands;

use App\Enums\MediaType;
use App\Models\MediaFile;
use App\Services\Media\ImageVariantGenerator;
use App\Services\Media\MediaUploader;
use App\Services\PublicApi\PublicCache;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ConvertMediaToWebp extends Command
{
    protected $signature = 'media:webp {--prune-orphans : Delete unreferenced files under media/ on the media disk}';

    protected $description = 'Convert non-WebP images in the media library to WebP and ensure all WebP variants exist.';

    public function handle(ImageVariantGenerator $images, PublicCache $cache): int
    {
        $converted = 0;
        $variantsBuilt = 0;
        $failed = 0;
        $expectedVariants = array_keys((array) config('news.media.variants', []));

        /** @var iterable<MediaFile> $records */
        $records = MediaFile::query()->where('type', MediaType::IMAGE)->cursor();

        foreach ($records as $media) {
            $disk = Storage::disk($media->disk);
            $oldPath = $media->path;
            $oldUrl = $media->url();

            $needsMasterConversion = $media->extension !== 'webp'
                || $media->mime_type !== 'image/webp'
                || ! str_ends_with(strtolower($oldPath), '.webp')
                || ! str_ends_with(strtolower($media->original_name), '.webp');

            $existingVariants = is_array($media->variants) ? $media->variants : [];
            $missingVariants = $expectedVariants !== []
                && collect($expectedVariants)->contains(
                    fn (string $key): bool => empty($existingVariants[$key])
                        || ! str_ends_with(strtolower((string) $existingVariants[$key]), '.webp')
                        || ! $disk->exists((string) $existingVariants[$key]),
                );

            if (! $needsMasterConversion && ! $missingVariants) {
                continue;
            }

            if (! $disk->exists($oldPath)) {
                $this->warn("Skipping media #{$media->id}: missing file {$oldPath}");
                $failed++;

                continue;
            }

            try {
                $sourceBinary = $disk->get($oldPath);

                if ($sourceBinary === null) {
                    $failed++;

                    continue;
                }

                $masterBinary = $sourceBinary;

                if ($needsMasterConversion) {
                    [$masterBinary, $width, $height] = $images->encodeMasterBinary($sourceBinary);
                    $newPath = preg_replace('/\.[^.\/]+$/', '', $oldPath).'.webp';

                    $disk->put($newPath, $masterBinary, MediaFile::storageVisibility());

                    if ($newPath !== $oldPath) {
                        $disk->delete($oldPath);
                    }

                    $media->forceFill([
                        'path' => $newPath,
                        'original_name' => MediaUploader::webpOriginalName($media->original_name),
                        'mime_type' => 'image/webp',
                        'extension' => 'webp',
                        'size' => strlen($masterBinary),
                        'width' => $width,
                        'height' => $height,
                    ])->saveQuietly();

                    $newUrl = $media->url();

                    if ($newUrl !== $oldUrl && Schema::hasTable('article_translations')) {
                        $rows = DB::table('article_translations')
                            ->where('body', 'like', '%'.$oldPath.'%')
                            ->get(['id', 'body']);

                        foreach ($rows as $row) {
                            DB::table('article_translations')
                                ->where('id', $row->id)
                                ->update(['body' => str_replace($oldUrl, $newUrl, (string) $row->body)]);
                        }
                    }

                    $converted++;
                }

                $images->generate($media, $masterBinary);
                $variantsBuilt++;
            } catch (Throwable $exception) {
                $this->error("Failed converting media #{$media->id} ({$oldPath}): {$exception->getMessage()}");
                $failed++;
            }
        }

        if (Schema::hasTable('jobs')) {
            DB::table('jobs')
                ->where('payload', 'like', '%GenerateImageVariants%')
                ->delete();
        }

        if ($this->option('prune-orphans')) {
            $pruned = $this->pruneOrphans();
            $this->info("Pruned {$pruned} orphan file(s).");
        }

        if ($converted > 0 || $variantsBuilt > 0) {
            $cache->flush([PublicCache::ROOT]);
        }

        $this->info("Converted {$converted} master image(s) to WebP; built variants for {$variantsBuilt} image(s).");

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }

    private function pruneOrphans(): int
    {
        $diskName = (string) config('news.media.disk', 'public');
        $disk = Storage::disk($diskName);

        if (! $disk->exists('media')) {
            return 0;
        }

        $referenced = [];

        foreach (MediaFile::query()->where('disk', $diskName)->get(['path', 'variants']) as $media) {
            $referenced[$media->path] = true;

            foreach ($media->variants ?? [] as $variantPath) {
                $referenced[$variantPath] = true;
            }
        }

        $toDelete = array_values(array_filter(
            $disk->allFiles('media'),
            fn (string $file): bool => ! isset($referenced[$file]),
        ));

        if ($toDelete !== []) {
            $disk->delete($toDelete);
        }

        return count($toDelete);
    }
}
