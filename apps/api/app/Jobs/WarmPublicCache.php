<?php

namespace App\Jobs;

use App\Services\PublicApi\PublicCacheWarmer;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Refills the public cache after content changes. Unique, so a burst of edits
 * queues a single warm-up.
 */
class WarmPublicCache implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $uniqueFor = 30;

    public function __construct()
    {
        $this->onQueue('default');
    }

    public function handle(PublicCacheWarmer $warmer): void
    {
        $warmer->warm();
    }
}
