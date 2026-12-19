<?php

namespace App\Http\Controllers\Api\V1;

use App\Services\PublicApi\PublicCache;
use App\Support\SiteSettings;
use Illuminate\Http\JsonResponse;

/**
 * Site-wide configuration for the public site: contact details, social
 * profiles, analytics / consent and AdSense.
 */
class SiteController extends ApiController
{
    public function __invoke(): JsonResponse
    {
        $payload = $this->cache->remember([PublicCache::ROOT], 'site', fn (): array => [
            'data' => SiteSettings::publicPayload(),
        ]);

        // The cache stores plain arrays only (no objects); `slots` must still be a JSON object.
        $payload['data']['adsense']['slots'] = (object) $payload['data']['adsense']['slots'];

        return $this->json($payload);
    }
}
