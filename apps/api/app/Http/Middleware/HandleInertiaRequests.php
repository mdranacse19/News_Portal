<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\Developer\ImpersonationService;
use App\Services\RoleService;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * @var string
     */
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();
        $user = $user instanceof User ? $user : null;

        $roles = $user ? $user->getRoleNames()->values()->all() : [];

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $user,
                'roles' => $roles,
                'permissions' => $user ? $user->permissionNames() : [],
                'isDeveloper' => in_array(RoleService::DEVELOPER, $roles, true),
                'impersonation' => $user ? app(ImpersonationService::class)->sharedPayload() : null,
            ],
            'content' => [
                'locales' => config('news.locales'),
                'defaultLocale' => config('news.default_locale'),
                'localeNames' => config('news.locale_names'),
                'frontendUrl' => config('news.frontend_url'),
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }
}
