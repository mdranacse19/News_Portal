<?php

namespace App\Console\Commands;

use App\Services\PublicApi\PublicCacheWarmer;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('cache:warm-public')]
#[Description('Fill the public API cache with the home page, site settings and sitemaps')]
class WarmPublicCacheCommand extends Command
{
    public function handle(PublicCacheWarmer $warmer): int
    {
        $total = count($warmer->targets());
        $warmed = $warmer->warm();

        $this->info("Warmed {$warmed} of {$total} public endpoints.");

        return $warmed === $total ? self::SUCCESS : self::FAILURE;
    }
}
