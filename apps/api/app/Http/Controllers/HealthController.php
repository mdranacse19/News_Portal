<?php

namespace App\Http\Controllers;

use App\Services\Health\HealthChecker;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Detailed status for uptime monitors. `/up` stays a plain liveness probe;
 * this one needs the monitoring token (or a signed-in developer) because it
 * reveals infrastructure details.
 */
class HealthController extends Controller
{
    public function __invoke(Request $request, HealthChecker $health): JsonResponse
    {
        $token = (string) config('security.health_token');
        $given = (string) ($request->bearerToken() ?? $request->header('X-Health-Token'));

        $allowed = ($token !== '' && hash_equals($token, $given))
            || ($request->user()?->isDeveloper() ?? false);

        abort_unless($allowed, 404);

        $report = $health->run();

        return response()
            ->json($report, $report['status'] === HealthChecker::FAIL ? 503 : 200)
            ->header('Cache-Control', 'no-store');
    }
}
