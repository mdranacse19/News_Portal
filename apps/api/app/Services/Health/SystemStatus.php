<?php

namespace App\Services\Health;

use App\Enums\ArticleStatus;
use App\Models\Article;
use App\Models\User;
use App\Services\Backup\DatabaseBackupService;
use App\Services\LanguageService;
use App\Support\SiteSettings;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Laravel\Horizon\Contracts\MasterSupervisorRepository;
use Throwable;

/**
 * Problems a newsroom user can act on (or should report), in plain words.
 * Cheap checks only: this runs on every dashboard visit.
 *
 * @phpstan-type StatusAlert array{id: string, level: 'error'|'warn'|'info', title: string, detail: string, action: array{label: string, href: string}|null}
 */
class SystemStatus
{
    /** Minutes a scheduled story may lag before it counts as overdue. */
    private const OVERDUE_GRACE_MINUTES = 3;

    /** Minutes a queued job may wait before the worker looks stopped. */
    private const QUEUE_STALL_MINUTES = 10;

    /** Hours after which the nightly backup counts as missed. */
    private const BACKUP_STALE_HOURS = 30;

    public function __construct(
        private readonly LanguageService $languages,
        private readonly DatabaseBackupService $backups,
    ) {}

    /**
     * @return list<StatusAlert>
     */
    public function alertsFor(User $actor): array
    {
        $alerts = [];

        if ($actor->can('article_access')) {
            $overdue = $this->overdueScheduled();
            $schedulerDown = ! $this->schedulerRunning();

            if ($schedulerDown || $overdue > 0) {
                $alerts[] = [
                    'id' => 'scheduler',
                    'level' => $overdue > 0 ? 'error' : 'warn',
                    'title' => $overdue > 0
                        ? trans_choice('{1} 1 scheduled story is overdue|[2,*] :count scheduled stories are overdue', $overdue, ['count' => $overdue])
                        : 'Scheduled stories will not go live on time',
                    'detail' => $schedulerDown
                        ? 'The background scheduler that publishes stories at their set time is not running. Ask whoever runs your server to start it. Until then, publish stories by hand.'
                        : 'The scheduler is running but has not caught up yet. Check again in a minute.',
                    'action' => $overdue > 0
                        ? ['label' => 'See scheduled stories', 'href' => route('articles.index', ['status' => ArticleStatus::SCHEDULED->value])]
                        : null,
                ];
            }
        }

        if ($actor->can('contact_message_access') || $actor->can('setting_update')) {
            $stalled = $this->stalledJobs();

            if ($stalled > 0) {
                $alerts[] = [
                    'id' => 'queue',
                    'level' => 'warn',
                    'title' => 'Emails are waiting to be sent',
                    'detail' => "{$stalled} background ".($stalled === 1 ? 'task has' : 'tasks have')
                        .' been waiting more than '.self::QUEUE_STALL_MINUTES.' minutes, so contact-form emails may be delayed. Ask whoever runs your server to check the queue worker.',
                    'action' => null,
                ];
            }
        }

        if ($actor->can('setting_update') && SiteSettings::notifyEmail() === null) {
            $alerts[] = [
                'id' => 'notify-email',
                'level' => 'info',
                'title' => 'Contact messages are not emailed to anyone',
                'detail' => 'Messages from the contact page only appear in Contact Messages. Add an address in Site Settings → General to get them by email.',
                'action' => ['label' => 'Open Site Settings', 'href' => route('site-settings.index')],
            ];
        }

        if ($actor->can('setting_update') && config('developer.backup.daily')) {
            $hours = $this->newestBackupHours();

            if ($hours === null || $hours > self::BACKUP_STALE_HOURS) {
                $alerts[] = [
                    'id' => 'backup',
                    'level' => 'warn',
                    'title' => 'The nightly backup did not run',
                    'detail' => ($hours === null ? 'No database backup was found' : "The newest database backup is {$hours} hours old")
                        .'. Ask whoever runs your server to check the scheduler and the backup storage. Keep a copy off this server too.',
                    'action' => null,
                ];
            }
        }

        if ($actor->can('language_access') && $this->languages->rebuildRequired()) {
            $alerts[] = [
                'id' => 'rebuild',
                'level' => 'warn',
                'title' => 'The public site needs a rebuild',
                'detail' => 'Language changes appear on the public site only after it is rebuilt.',
                'action' => ['label' => 'Open Languages', 'href' => route('languages.index')],
            ];
        }

        return $alerts;
    }

    /**
     * Age of the newest database backup in hours; null when there is none or it cannot be read.
     */
    public function newestBackupHours(): ?int
    {
        /** @var int|null */
        return Cache::remember('system-status:backup-hours', now()->addMinutes(10), function (): ?int {
            try {
                $latest = $this->backups->list()[0]['created_at'] ?? null;
            } catch (Throwable $e) {
                report($e);

                return null;
            }

            return $latest === null ? null : (int) CarbonImmutable::parse($latest)->diffInHours(now(), true);
        });
    }

    public function schedulerRunning(): bool
    {
        $beat = Cache::get(HealthChecker::SCHEDULER_HEARTBEAT);

        return is_int($beat) && now()->getTimestamp() - $beat <= 180;
    }

    public function overdueScheduled(): int
    {
        return Article::query()
            ->where('status', ArticleStatus::SCHEDULED)
            ->where('publish_at', '<', now()->subMinutes(self::OVERDUE_GRACE_MINUTES))
            ->count();
    }

    /**
     * Jobs nobody has picked up for a while; 0 when a worker keeps up.
     */
    public function stalledJobs(): int
    {
        try {
            $connection = (string) config('queue.default');

            return match ($connection) {
                'database' => DB::table((string) config('queue.connections.database.table', 'jobs'))
                    ->whereNull('reserved_at')
                    ->where('available_at', '<', now()->subMinutes(self::QUEUE_STALL_MINUTES)->getTimestamp())
                    ->count(),
                'redis' => app(MasterSupervisorRepository::class)->all() === []
                    ? Queue::connection($connection)->size()
                    : 0,
                default => 0,
            };
        } catch (Throwable $e) {
            report($e);

            return 0;
        }
    }
}
