<?php

namespace App\Http\Controllers\Api\V1;

use App\Services\PublicApi\PublicCache;
use App\Support\InterfaceCatalog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Editor-managed interface text for the public site. Nuxt merges these flat
 * dot-key overrides on top of its built-in message files.
 */
class InterfaceTextController extends ApiController
{
    public function __invoke(Request $request, InterfaceCatalog $catalog): JsonResponse
    {
        $locale = $this->locale($request);

        return $this->cached([PublicCache::ROOT], 'interface', [$locale], fn (): array => [
            'data' => (object) $catalog->overrides($locale),
            'meta' => ['locale' => $locale],
        ]);
    }
}
