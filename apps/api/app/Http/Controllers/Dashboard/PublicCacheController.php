<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Services\PublicApi\FrontendCache;
use App\Services\PublicApi\PublicCache;
use Illuminate\Http\RedirectResponse;

/**
 * "Refresh public site": for urgent corrections and takedowns that must not
 * wait for cached pages to expire.
 */
class PublicCacheController extends Controller
{
    public function __invoke(PublicCache $cache, FrontendCache $frontend): RedirectResponse
    {
        $cache->flush([PublicCache::ROOT]);

        if (! $frontend->enabled()) {
            $this->toast('Saved content was refreshed. Some pages of the public site may still show the old version for up to 5 minutes.', 'info');
        } elseif ($frontend->purge()) {
            $this->toast('The public site now shows the latest content.');
        } else {
            $this->toast('The public site could not be reached. Pages update on their own within 5 minutes.', 'warning');
        }

        return back();
    }
}
