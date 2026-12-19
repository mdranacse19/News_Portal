<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('articles:publish-scheduled')->everyMinute()->withoutOverlapping();

// Redis keeps an index per cache tag; drop entries for keys that already expired.
Schedule::command('cache:prune-stale-tags')->hourly();

if (config('developer.backup.daily')) {
    Schedule::command('backup:run', ['--only-db', '--disable-notifications'])
        ->dailyAt((string) config('developer.backup.daily_at', '02:00'))
        ->withoutOverlapping();

    Schedule::command('backup:clean', ['--disable-notifications'])
        ->dailyAt((string) config('developer.backup.daily_at', '02:00'))
        ->withoutOverlapping();
}
