<?php

namespace App\Http\Controllers\Api\V1;

use App\Support\Locales;
use Illuminate\Http\JsonResponse;

class LocaleController extends ApiController
{
    public function index(): JsonResponse
    {
        return $this->json([
            'data' => array_map(fn (string $locale) => [
                'code' => $locale,
                'name' => Locales::name($locale),
                'language' => Locales::language($locale),
                'is_default' => $locale === Locales::default(),
            ], Locales::all()),
            'meta' => ['default' => Locales::default()],
        ]);
    }
}
