<?php

namespace App\Console\Commands;

use App\Services\DemoNews\DemoNewsGenerator;
use App\Services\DemoNews\DemoNewsRegistry;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('news:seed-demo
    {--count= : How many demo articles should exist (default: every hand-written story)}
    {--photos : Download freely licensed stock photos instead of generating artwork}
    {--fetch : Also add recent headlines from public RSS feeds, with attribution}
    {--fetch-limit=10 : Maximum number of feed headlines to add}
    {--feed=* : RSS feed URL to read instead of the built-in list (repeatable)}
    {--purge : Remove everything this command created, keeping rows other content now uses}
    {--force : Allow running in production and skip confirmations}')]
#[Description('Fill the site with realistic bilingual demo news for testing; safe to re-run')]
class SeedDemoNewsCommand extends Command
{
    public function handle(DemoNewsGenerator $generator): int
    {
        if ($this->laravel->isProduction() && ! $this->option('force')) {
            $this->error('This is a production environment. Demo news is for testing; re-run with --force if you really mean it.');

            return self::FAILURE;
        }

        $log = fn (string $line) => $this->line("  <comment>{$line}</comment>");

        if ($this->option('purge')) {
            if (! $this->option('force') && ! $this->confirm('Remove all demo content created by news:seed-demo?', true)) {
                return self::SUCCESS;
            }

            $this->report($generator->purge($log), 'Removed demo content.');

            return self::SUCCESS;
        }

        $count = $this->option('count');

        if ($count !== null && (! is_numeric($count) || (int) $count < 1)) {
            $this->error('--count must be a whole number of at least 1.');

            return self::FAILURE;
        }

        if ($count !== null && (int) $count > DemoNewsGenerator::maxCount()) {
            $this->warn('Capping --count at '.DemoNewsGenerator::maxCount().', the number of distinct demo stories available.');
        }

        $this->info('Seeding demo news…');

        $stats = $generator->seed([
            'count' => $count !== null ? (int) $count : DemoNewsGenerator::defaultCount(),
            'photos' => (bool) $this->option('photos'),
            'fetch' => (bool) $this->option('fetch'),
            'fetch_limit' => max(1, (int) $this->option('fetch-limit')),
            'feeds' => array_values(array_filter((array) $this->option('feed'), 'is_string')),
        ], $log);

        $this->report($stats, 'Demo news is ready. Re-running is safe; use --purge to remove it.');
        $this->line('  Demo rows are listed in the settings table (group "'.DemoNewsRegistry::GROUP.'"); demo authors use @'.DemoNewsGenerator::AUTHOR_EMAIL_DOMAIN.' emails.');

        return self::SUCCESS;
    }

    /**
     * @param  array<string, array<string, int>>  $stats
     */
    private function report(array $stats, string $done): void
    {
        $outcomes = [];

        foreach ($stats as $counts) {
            $outcomes = array_unique([...$outcomes, ...array_keys($counts)]);
        }

        $order = ['created', 'existing', 'skipped', 'removed', 'kept'];
        $outcomes = array_values(array_intersect($order, $outcomes));

        if ($stats !== []) {
            $this->table(
                ['Type', ...array_map('ucfirst', $outcomes)],
                array_map(fn (string $type, array $counts) => [$type, ...array_map(fn (string $outcome) => $counts[$outcome] ?? 0, $outcomes)], array_keys($stats), $stats),
            );
        }

        $this->info($done);
    }
}
