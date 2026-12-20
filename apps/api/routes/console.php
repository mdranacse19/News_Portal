<?php

use App\Models\MediaFile;
use App\Services\Health\HealthChecker;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('articles:publish-scheduled')->everyMinute()->withoutOverlapping();

// Redis keeps an index per cache tag; drop entries for keys that already expired.
Schedule::command('cache:prune-stale-tags')->hourly();

// Media left in Trash longer than MediaFile::TRASH_DAYS is removed for good (files included).
Schedule::command('model:prune', ['--model' => [MediaFile::class]])->daily()->withoutOverlapping();

// Keeps the home page and sitemaps warm between purges (shorter than the cache TTL).
Schedule::command('cache:warm-public')->everyFourMinutes()->withoutOverlapping()->runInBackground();

// Heartbeat read by the health check to prove the scheduler is running.
Schedule::call(fn () => Cache::forever(HealthChecker::SCHEDULER_HEARTBEAT, now()->timestamp))->everyMinute()->name('health-heartbeat');

// Nightly database backup and pruning; switched on with DEVELOPER_BACKUP_DAILY.
Schedule::command('backup:run', ['--only-db', '--disable-notifications'])
    ->dailyAt((string) config('developer.backup.daily_at', '02:00'))
    ->when(fn (): bool => (bool) config('developer.backup.daily'))
    ->withoutOverlapping()
    ->onOneServer();

Schedule::command('backup:clean', ['--disable-notifications'])
    ->dailyAt((string) config('developer.backup.daily_at', '02:00'))
    ->when(fn (): bool => (bool) config('developer.backup.daily'))
    ->withoutOverlapping()
    ->onOneServer();
