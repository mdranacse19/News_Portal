<?php

namespace App\Jobs;

use App\Models\MediaFile;
use App\Services\Media\ImageVariantGenerator;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class GenerateImageVariants implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public MediaFile $media) {}

    public function handle(ImageVariantGenerator $generator): void
    {
        $generator->generate($this->media);
    }
}
