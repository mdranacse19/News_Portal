<?php

namespace App\Http\Controllers\Api\V1;

use App\Support\Locales;
use Illuminate\Http\JsonResponse;

class LocaleController extends ApiController
{
    public function index(): JsonResponse
    {
        return $this->json([
            'data' => Locales::payload(Locales::public()),
            'meta' => ['default' => Locales::default()],
        ]);
    }
}
