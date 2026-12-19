<?php

namespace App\Http\Middleware;

use App\Services\Developer\ImpersonationService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Developer-only area (Developer Console, account switching). Everyone else gets
 * a 404 so the console's existence is not revealed. Also unavailable while a
 * developer is switched into someone else's account.
 */
class EnsureDeveloper
{
    public function __construct(protected ImpersonationService $impersonation) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        abort_unless(
            config('developer.console_enabled')
                && $user
                && $user->isDeveloper()
                && ! $this->impersonation->isImpersonating(),
            404,
        );

        abort_if(
            config('developer.require_two_factor')
                && is_null($user->two_factor_confirmed_at),
            403,
            __('Enable and confirm two-factor authentication before using the Developer Console.'),
        );

        $response = $next($request);

        $response->headers->set('Cache-Control', 'no-store, private');
        $response->headers->set('Pragma', 'no-cache');

        return $response;
    }
}
