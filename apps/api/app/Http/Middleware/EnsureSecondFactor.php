<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\Developer\ImpersonationService;
use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * Roles listed in config/security.php (Admin, Developer) must set up two-factor
 * authentication or a passkey before using the dashboard. A developer switched
 * into such an account already passed their own check.
 */
class EnsureSecondFactor
{
    public function __construct(protected ImpersonationService $impersonation) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (
            ! $user instanceof User
            || ! $user->requiresSecondFactor()
            || $this->impersonation->isImpersonating()
            || $user->hasSecondFactor()
        ) {
            return $next($request);
        }

        $message = __('Your role requires two-factor authentication. Set up an authenticator app or a passkey to continue.');

        if ($request->expectsJson()) {
            abort(403, $message);
        }

        Inertia::flash('toast', ['type' => 'warning', 'message' => $message]);

        return redirect()->route('security.edit');
    }
}
