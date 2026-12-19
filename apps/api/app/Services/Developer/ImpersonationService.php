<?php

namespace App\Services\Developer;

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;

/**
 * Session-based "switch into account" for developers.
 *
 * The developer's identity is kept in the session under self::SESSION_KEY while
 * the web guard is logged in as the target user. stop() logs the developer back in.
 */
class ImpersonationService
{
    public const SESSION_KEY = 'developer_impersonation';

    public function __construct(
        protected DeveloperActivity $activity,
    ) {}

    /**
     * Start acting as $target. Returns the URL the browser should go to next.
     *
     * @throws ImpersonationException
     */
    public function start(User $developer, User $target): string
    {
        $this->assertCanStart($developer, $target);

        $state = $this->buildState($developer, $target);

        $this->activity->record('impersonation.start', [
            'expires_at' => $state['expires_at'],
        ], causer: $developer, target: $target);

        Auth::guard('web')->login($target);
        Session::regenerate();
        Session::put(self::SESSION_KEY, $state);

        return route('dashboard');
    }

    /**
     * Return to the developer account. Returns the developer, or null when the
     * stored developer no longer exists (the session is then fully logged out).
     */
    public function stop(string $reason = 'manual'): ?User
    {
        $state = $this->current();

        if (! $state) {
            return null;
        }

        $target = Auth::guard('web')->user();
        $developer = User::query()->find($state['impersonator_id']);

        $this->activity->record('impersonation.stop', [
            'reason' => $reason,
            'started_at' => $state['started_at'],
        ], causer: $developer, target: $target instanceof User ? $target : null);

        Session::forget(self::SESSION_KEY);

        if (! $developer || ! $developer->isDeveloper() || ! $developer->is_active) {
            Auth::guard('web')->logout();
            Session::invalidate();
            Session::regenerateToken();

            return null;
        }

        Auth::guard('web')->login($developer);
        Session::regenerate();

        return $developer;
    }

    public function isImpersonating(): bool
    {
        return $this->current() !== null;
    }

    /**
     * @return array{impersonator_id: int, impersonator_name: string, impersonator_email: string, target_id: int, started_at: string, expires_at: string}|null
     */
    public function current(): ?array
    {
        if (! app()->bound('session') || ! request()->hasSession()) {
            return null;
        }

        $state = Session::get(self::SESSION_KEY);

        if (! is_array($state) || ! isset($state['impersonator_id'], $state['target_id'], $state['expires_at'])) {
            return null;
        }

        return [
            'impersonator_id' => (int) $state['impersonator_id'],
            'impersonator_name' => (string) ($state['impersonator_name'] ?? ''),
            'impersonator_email' => (string) ($state['impersonator_email'] ?? ''),
            'target_id' => (int) $state['target_id'],
            'started_at' => (string) ($state['started_at'] ?? ''),
            'expires_at' => (string) $state['expires_at'],
        ];
    }

    public function isExpired(): bool
    {
        $state = $this->current();

        return $state !== null && Carbon::parse($state['expires_at'])->isPast();
    }

    /**
     * Shared Inertia payload for the banner.
     *
     * @return array<string, mixed>|null
     */
    public function sharedPayload(): ?array
    {
        $state = $this->current();

        if (! $state) {
            return null;
        }

        return [
            'impersonator' => [
                'id' => $state['impersonator_id'],
                'name' => $state['impersonator_name'],
                'email' => $state['impersonator_email'],
            ],
            'startedAt' => $state['started_at'],
            'expiresAt' => $state['expires_at'],
        ];
    }

    /**
     * @throws ImpersonationException
     */
    protected function assertCanStart(User $developer, User $target): void
    {
        if (! $developer->isDeveloper()) {
            throw new ImpersonationException(__('Only developers can switch accounts.'));
        }

        if ($this->isImpersonating()) {
            throw new ImpersonationException(__('Return to your developer account before switching again.'));
        }

        if ($developer->is($target)) {
            throw new ImpersonationException(__('You cannot switch into your own account.'));
        }

        if ($target->isDeveloper()) {
            throw new ImpersonationException(__('You cannot switch into another developer account.'));
        }

        if ($target->trashed() || ! $target->is_active) {
            throw new ImpersonationException(__('This account is inactive.'));
        }
    }

    /**
     * @return array{impersonator_id: int, impersonator_name: string, impersonator_email: string, target_id: int, started_at: string, expires_at: string}
     */
    protected function buildState(User $developer, User $target): array
    {
        $ttl = max(1, (int) config('developer.impersonation.ttl_minutes', 60));

        return [
            'impersonator_id' => $developer->id,
            'impersonator_name' => $developer->name,
            'impersonator_email' => $developer->email,
            'target_id' => $target->id,
            'started_at' => now()->toIso8601String(),
            'expires_at' => now()->addMinutes($ttl)->toIso8601String(),
        ];
    }
}
