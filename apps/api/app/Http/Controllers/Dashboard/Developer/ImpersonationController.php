<?php

namespace App\Http\Controllers\Dashboard\Developer;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Developer\DeveloperActivity;
use App\Services\Developer\ImpersonationException;
use App\Services\Developer\ImpersonationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class ImpersonationController extends Controller
{
    public function __construct(
        protected ImpersonationService $impersonation,
        protected DeveloperActivity $activity,
    ) {}

    /**
     * Switch into another user's account (developer only, see the `developer` middleware).
     */
    public function start(Request $request, User $user): Response
    {
        $developer = $request->user();

        try {
            $url = $this->impersonation->start($developer, $user);
        } catch (ImpersonationException $e) {
            $this->activity->record('impersonation.start', [], 'failed', $e->getMessage(), causer: $developer, target: $user);

            $this->toast($e->getMessage(), 'error');

            return back();
        }

        // Full page load: shared props (menus, permissions) belong to another user now.
        return Inertia::location($url);
    }

    /**
     * Return to the developer account. Reachable by the switched-in session only.
     */
    public function leave(): RedirectResponse|Response
    {
        if (! $this->impersonation->isImpersonating()) {
            return redirect()->route('dashboard');
        }

        $developer = $this->impersonation->stop();

        if (! $developer) {
            return redirect()->route('login');
        }

        return Inertia::location(route('users.index'));
    }
}
