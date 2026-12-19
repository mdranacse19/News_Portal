<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\Developer\DeveloperActivity;
use App\Services\Developer\ImpersonationService;
use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * Runs on every web request while a developer is switched into another account:
 *  - ends the switch when the TTL has passed,
 *  - turns "Log out" into "Return to developer",
 *  - blocks account-security changes (password, 2FA, delete profile) on the target,
 *  - records every write request in the developer audit log.
 */
class HandleImpersonation
{
    /**
     * Route names the developer may not use on someone else's account.
     */
    private const BLOCKED_ROUTES = [
        'user-password.update',
        'password.update',
        'two-factor.*',
        'profile.update',
        'profile.destroy',
    ];

    public function __construct(
        protected ImpersonationService $impersonation,
        protected DeveloperActivity $activity,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $state = $this->impersonation->current();

        if (! $state) {
            return $next($request);
        }

        // Session was re-authenticated as someone else: the switch no longer applies.
        if ((int) $request->user()?->getKey() !== (int) $state['target_id']) {
            $request->session()->forget(ImpersonationService::SESSION_KEY);

            return $next($request);
        }

        if ($request->routeIs('logout')) {
            $this->impersonation->stop('logout');

            Inertia::flash('toast', ['type' => 'info', 'message' => __('Returned to your developer account.')]);

            return redirect()->route('users.index');
        }

        if ($this->impersonation->isExpired() && ! $request->routeIs('impersonation.leave')) {
            $this->impersonation->stop('expired');

            Inertia::flash('toast', ['type' => 'warning', 'message' => __('The switched session expired. You are back on your developer account.')]);

            return redirect()->route('users.index');
        }

        if ($request->routeIs(...self::BLOCKED_ROUTES)) {
            if ($request->expectsJson()) {
                abort(403, __('Not available while switched into another account.'));
            }

            Inertia::flash('toast', ['type' => 'error', 'message' => __('Not available while switched into another account.')]);

            return back();
        }

        $started = microtime(true);
        $response = $next($request);

        if (! in_array($request->method(), ['GET', 'HEAD', 'OPTIONS'], true) && ! $request->routeIs('impersonation.leave')) {
            $this->activity->record(
                'impersonation.request',
                [
                    'method' => $request->method(),
                    'path' => '/'.ltrim($request->path(), '/'),
                    'route' => $request->route()?->getName(),
                    'status' => $response->getStatusCode(),
                ],
                status: $response->getStatusCode() < 400 ? 'success' : 'failed',
                durationMs: (int) round((microtime(true) - $started) * 1000),
                causer: User::query()->find($state['impersonator_id']),
                target: $request->user(),
            );
        }

        return $response;
    }
}
