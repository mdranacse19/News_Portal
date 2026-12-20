<?php

namespace App\Services\Health;

use App\Services\Backup\DatabaseBackupService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Laravel\Horizon\Contracts\MasterSupervisorRepository;
use Throwable;

/**
 * Status of everything the newsroom depends on. A failing check makes the
 * endpoint answer 503; a warning (stale scheduler, old backup) only reports.
 */
class HealthChecker
{
    public const SCHEDULER_HEARTBEAT = 'health:scheduler-heartbeat';

    public const OK = 'ok';

    public const WARN = 'warn';

    public const FAIL = 'fail';

    public function __construct(private readonly DatabaseBackupService $backups) {}

    /**
     * @return array{status: string, checks: array<string, array{status: string, detail: string}>, checked_at: string}
     */
    public function run(): array
    {
        $checks = [
            'database' => $this->guard(fn () => $this->database()),
            'cache' => $this->guard(fn () => $this->cache()),
            'storage' => $this->guard(fn () => $this->storage()),
            'queue' => $this->guard(fn () => $this->queue()),
            'scheduler' => $this->guard(fn () => $this->scheduler()),
            'backup' => $this->guard(fn () => $this->backup()),
        ];

        $statuses = array_column($checks, 'status');

        return [
            'status' => in_array(self::FAIL, $statuses, true) ? self::FAIL : (in_array(self::WARN, $statuses, true) ? self::WARN : self::OK),
            'checks' => $checks,
            'checked_at' => CarbonImmutable::now()->toIso8601String(),
        ];
    }

    /**
     * @param  callable(): array{status: string, detail: string}  $check
     * @return array{status: string, detail: string}
     */
    private function guard(callable $check): array
    {
        try {
            return $check();
        } catch (Throwable $e) {
            report($e);

            return ['status' => self::FAIL, 'detail' => class_basename($e).': '.mb_strimwidth($e->getMessage(), 0, 160, '…')];
        }
    }

    /**
     * @return array{status: string, detail: string}
     */
    private function database(): array
    {
        $started = microtime(true);
        DB::select('select 1');
        $ms = (int) round((microtime(true) - $started) * 1000);

        return ['status' => $ms > 500 ? self::WARN : self::OK, 'detail' => "{$ms} ms"];
    }

    /**
     * @return array{status: string, detail: string}
     */
    private function cache(): array
    {
        $key = 'health:probe:'.bin2hex(random_bytes(4));
        Cache::put($key, 'ok', 10);
        $ok = Cache::get($key) === 'ok';
        Cache::forget($key);

        return $ok
            ? ['status' => self::OK, 'detail' => (string) config('cache.default')]
            : ['status' => self::FAIL, 'detail' => 'The cache did not return the value written.'];
    }

    /**
     * @return array{status: string, detail: string}
     */
    private function storage(): array
    {
        $disk = Storage::disk((string) config('news.media.disk', 'public'));
        $probe = 'health-probe-'.bin2hex(random_bytes(4)).'.txt';

        $disk->put($probe, 'ok');
        $ok = $disk->get($probe) === 'ok';
        $disk->delete($probe);

        return $ok
            ? ['status' => self::OK, 'detail' => 'Media disk is writable.']
            : ['status' => self::FAIL, 'detail' => 'The media disk could not be read back.'];
    }

    /**
     * @return array{status: string, detail: string}
     */
    private function queue(): array
    {
        $connection = (string) config('queue.default');

        if ($connection === 'sync') {
            return ['status' => self::WARN, 'detail' => 'Queue is "sync": jobs run inside web requests.'];
        }

        $size = Queue::connection($connection)->size();

        if ($connection === 'database') {
            $stalled = app(SystemStatus::class)->stalledJobs();

            if ($stalled > 0) {
                return ['status' => self::WARN, 'detail' => "{$stalled} job(s) waiting over 10 minutes: is a queue worker running?"];
            }
        }

        if ($connection === 'redis') {
            $masters = app(MasterSupervisorRepository::class)->all();

            if ($masters === []) {
                return ['status' => self::FAIL, 'detail' => "Horizon is not running ({$size} job(s) waiting)."];
            }

            foreach ($masters as $master) {
                if (($master->status ?? null) === 'paused') {
                    return ['status' => self::WARN, 'detail' => 'Horizon is paused.'];
                }
            }
        }

        return ['status' => self::OK, 'detail' => "{$connection}, {$size} job(s) waiting"];
    }

    /**
     * @return array{status: string, detail: string}
     */
    private function scheduler(): array
    {
        $beat = Cache::get(self::SCHEDULER_HEARTBEAT);

        if (! is_int($beat)) {
            return ['status' => self::WARN, 'detail' => 'The scheduler has not run yet.'];
        }

        $age = now()->getTimestamp() - $beat;

        return $age > 180
            ? ['status' => self::WARN, 'detail' => "Last scheduler run {$age}s ago."]
            : ['status' => self::OK, 'detail' => "Last run {$age}s ago."];
    }

    /**
     * @return array{status: string, detail: string}
     */
    private function backup(): array
    {
        if (! config('developer.backup.daily')) {
            return ['status' => self::OK, 'detail' => 'Scheduled backups are off.'];
        }

        $latest = $this->backups->list()[0]['created_at'] ?? null;

        if ($latest === null) {
            return ['status' => self::WARN, 'detail' => 'No backup exists yet.'];
        }

        $hours = (int) CarbonImmutable::parse($latest)->diffInHours(now(), true);

        return $hours > 30
            ? ['status' => self::WARN, 'detail' => "Newest backup is {$hours}h old."]
            : ['status' => self::OK, 'detail' => "Newest backup is {$hours}h old."];
    }
}
