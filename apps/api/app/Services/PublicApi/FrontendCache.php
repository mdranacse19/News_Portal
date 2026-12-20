<?php

namespace App\Services\PublicApi;

use Illuminate\Support\Facades\Http;
use Throwable;

use function Illuminate\Support\defer;

/**
 * The public (Nuxt) site keeps rendered pages for a few minutes. Purging them
 * right after a change makes edits and takedowns show on the next visit.
 */
class FrontendCache
{
    private static bool $queued = false;

    /**
     * Needs the shared server key; without it the site simply expires pages
     * on its own schedule.
     */
    public function enabled(): bool
    {
        return (bool) config('news.frontend_purge', true)
            && (string) config('news.api_server_key') !== ''
            && (string) config('news.frontend_url') !== '';
    }

    /**
     * Purge once, after the response is sent, however many saves this request made.
     */
    public function purgeSoon(): void
    {
        if (self::$queued || ! $this->enabled()) {
            return;
        }

        self::$queued = true;

        defer(function (): void {
            self::$queued = false;
            $this->purge();
        });
    }

    public function purge(): bool
    {
        if (! $this->enabled()) {
            return false;
        }

        try {
            return Http::withHeaders(['X-Server-Key' => (string) config('news.api_server_key')])
                ->timeout(3)
                ->post(config('news.frontend_url').'/_cache/purge')
                ->successful();
        } catch (Throwable $e) {
            report($e);

            return false;
        }
    }
}
