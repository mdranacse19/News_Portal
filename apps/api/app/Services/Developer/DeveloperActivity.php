<?php

namespace App\Services\Developer;

use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Activity;

/**
 * Audit trail for everything done through the Developer Console and account
 * switching. Stored in activity_log with log_name = "developer".
 * Recording never throws: a failed audit write must not break the action.
 */
class DeveloperActivity
{
    public const LOG_NAME = 'developer';

    private const MAX_STRING = 10000;

    /**
     * @param  array<string, mixed>  $details
     */
    public function record(
        string $action,
        array $details = [],
        string $status = 'success',
        ?string $message = null,
        ?int $durationMs = null,
        ?User $causer = null,
        ?User $target = null,
        bool $anonymous = false,
    ): void {
        try {
            $request = request();

            if (! $anonymous) {
                $causer ??= $request->user();
            }

            $logger = activity(self::LOG_NAME)
                ->event($action)
                ->withProperties([
                    'action' => $action,
                    'status' => $status,
                    'message' => $message !== null ? Str::limit($message, self::MAX_STRING) : null,
                    'duration_ms' => $durationMs,
                    'details' => $this->truncate($details),
                    'actor_email' => $causer->email ?? ($details['by'] ?? null),
                    'target' => $target ? ['id' => $target->id, 'name' => $target->name, 'email' => $target->email] : null,
                    'ip' => $request->ip(),
                    'user_agent' => Str::limit((string) $request->userAgent(), 255),
                ]);

            if ($causer) {
                $logger->causedBy($causer);
            }

            if ($target) {
                $logger->performedOn($target);
            }

            $logger->log($action);
        } catch (\Throwable $e) {
            Log::warning('Developer activity log failed: '.$e->getMessage(), ['action' => $action]);
        }
    }

    /**
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    public function paginate(?string $action, ?string $status, ?string $search, int $perPage)
    {
        return Activity::query()
            ->where('log_name', self::LOG_NAME)
            ->when($action, fn ($q) => $q->where('event', 'like', $action.'%'))
            ->when($status, fn ($q) => $q->where('properties->status', $status))
            ->when($search, fn ($q) => $q->where(function ($inner) use ($search) {
                $inner->where('description', 'like', "%{$search}%")
                    ->orWhere('properties', 'like', "%{$search}%");
            }))
            ->with('causer:id,name,email')
            ->latest('id')
            ->paginate(min(max($perPage, 1), 100))
            ->through(fn (Activity $activity): array => $this->present($activity));
    }

    /**
     * @return array<string, mixed>
     */
    private function present(Activity $activity): array
    {
        $causer = $activity->causer;

        return [
            'id' => $activity->id,
            'action' => $activity->event,
            'status' => $activity->getProperty('status'),
            'message' => $activity->getProperty('message'),
            'duration_ms' => $activity->getProperty('duration_ms'),
            'details' => $activity->getProperty('details'),
            'target' => $activity->getProperty('target'),
            'ip' => $activity->getProperty('ip'),
            'user' => $causer instanceof User
                ? ['id' => $causer->id, 'name' => $causer->name, 'email' => $causer->email]
                : ['id' => null, 'name' => null, 'email' => $activity->getProperty('actor_email')],
            'created_at' => $activity->created_at?->toIso8601String(),
        ];
    }

    private function truncate(mixed $value): mixed
    {
        if (is_string($value)) {
            return Str::limit($value, self::MAX_STRING);
        }

        if (is_array($value)) {
            return array_map(fn ($item) => $this->truncate($item), $value);
        }

        return $value;
    }
}
