<?php

namespace App\Http\Controllers\Api\V1;

use App\Services\PublicApi\BreakingNewsFeed;
use App\Services\PublicApi\PublicCache;
use App\Services\PublicApi\SeoBuilder;
use App\Support\AppearanceSettings;
use App\Support\SiteSettings;
use Illuminate\Http\JsonResponse;

/**
 * Site-wide configuration for the public site: contact details, social
 * profiles, analytics / consent, AdSense, storefront appearance and breaking news.
 */
class SiteController extends ApiController
{
    public function __construct(
        PublicCache $cache,
        SeoBuilder $seo,
        private readonly BreakingNewsFeed $breaking,
    ) {
        parent::__construct($cache, $seo);
    }

    public function __invoke(): JsonResponse
    {
        $payload = $this->cache->remember([PublicCache::ROOT], 'site', fn (): array => [
            'data' => [
                ...SiteSettings::publicPayload(),
                'appearance' => AppearanceSettings::publicPayload(),
                'breaking' => $this->breaking->forAllLocales(),
            ],
        ]);

        // The cache stores plain arrays only (no objects); `slots` must still be a JSON object.
        $payload['data']['adsense']['slots'] = (object) $payload['data']['adsense']['slots'];

        return $this->json($payload);
    }
}
