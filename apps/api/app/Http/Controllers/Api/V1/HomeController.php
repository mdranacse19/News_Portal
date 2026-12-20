<?php

namespace App\Http\Controllers\Api\V1;

use App\Services\PublicApi\HomePage;
use App\Services\PublicApi\PublicCache;
use App\Support\Locales;
use App\Support\PublicUrl;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HomeController extends ApiController
{
    public function __invoke(Request $request, HomePage $home): JsonResponse
    {
        $locale = $this->locale($request);
        $tags = [PublicCache::HOME, PublicCache::ARTICLES, PublicCache::GALLERIES, PublicCache::ADS];

        return $this->cached($tags, 'home', [$locale], fn () => [
            'data' => $home->build($locale),
            'meta' => [
                'locale' => $locale,
                'seo' => $this->seo->build($locale, [
                    'path' => PublicUrl::home($locale),
                    'alternates' => array_combine(Locales::public(), array_map(PublicUrl::home(...), Locales::public())),
                ]),
            ],
        ]);
    }
}
