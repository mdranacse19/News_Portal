<?php

namespace App\Services\Developer;

use App\Services\Ai\AiUsageReport;
use App\Services\Backup\DatabaseBackupService;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Health snapshot for the Developer Console overview. Every probe is isolated:
 * a failing probe reports null instead of breaking the page. No secrets returned.
 */
class SystemOverview
{
    public function __construct(
        protected DatabaseBackupService $backups,
        protected LogReader $logs,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function snapshot(): array
    {
        return [
            'app' => [
                'name' => config('app.name'),
                'env' => app()->environment(),
                'debug' => (bool) config('app.debug'),
                'url' => config('app.url'),
                'timezone' => config('app.timezone'),
                'php' => PHP_VERSION,
                'laravel' => Application::VERSION,
                'maintenance' => app()->isDownForMaintenance(),
                'config_cached' => app()->configurationIsCached(),
                'routes_cached' => app()->routesAreCached(),
                'events_cached' => app()->eventsAreCached(),
            ],
            'database' => $this->probe(fn () => $this->database()),
            'queue' => $this->probe(fn () => [
                'connection' => config('queue.default'),
                'pending' => Schema::hasTable('jobs') ? DB::table('jobs')->count() : null,
                'failed' => Schema::hasTable('failed_jobs') ? DB::table('failed_jobs')->count() : null,
            ]),
            'cache' => [
                'store' => config('cache.default'),
                'session' => config('session.driver'),
            ],
            'disk' => $this->probe(fn () => [
                'free' => @disk_free_space(storage_path()) ?: null,
                'total' => @disk_total_space(storage_path()) ?: null,
            ]),
            'backups' => $this->probe(function () {
                $list = $this->backups->list();

                return ['count' => count($list), 'latest' => $list[0] ?? null];
            }),
            'logs' => $this->probe(fn () => [
                'count' => count($this->logs->files()),
                'size' => array_sum(array_column($this->logs->files(), 'size')),
            ]),
            'ai' => $this->probe(fn () => app(AiUsageReport::class)->summary()),
            'tools' => [
                'sql_write_enabled' => (bool) config('developer.sql.write_enabled'),
                'sql_max_rows' => (int) config('developer.sql.max_rows'),
                'sql_timeout_ms' => (int) config('developer.sql.timeout_ms'),
                'db_import_enabled' => (bool) config('developer.database.import_enabled'),
                'db_upload_max_mb' => (int) config('developer.database.upload_max_mb'),
                'impersonation_ttl_minutes' => (int) config('developer.impersonation.ttl_minutes'),
                'daily_backup' => (bool) config('developer.backup.daily'),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function database(): array
    {
        $connection = DB::connection();
        $driver = $connection->getDriverName();
        $schema = Schema::getCurrentSchemaListing();
        $tables = Schema::getTables($schema);

        return [
            'connection' => $connection->getName(),
            'driver' => $driver,
            'database' => $connection->getDatabaseName(),
            'host' => config("database.connections.{$connection->getName()}.host"),
            'version' => $this->probe(fn () => $connection->getServerVersion()),
            'tables' => count($tables),
            'size' => array_sum(array_map(fn ($t) => (int) ($t['size'] ?? 0), $tables)) ?: null,
            'pending_migrations' => $this->probe(fn () => $this->pendingMigrations()),
        ];
    }

    protected function pendingMigrations(): int
    {
        $migrator = app('migrator');

        if (! $migrator->repositoryExists()) {
            return 0;
        }

        $files = $migrator->getMigrationFiles(array_merge($migrator->paths(), [database_path('migrations')]));
        $ran = $migrator->getRepository()->getRan();

        return count(array_diff(array_keys($files), $ran));
    }

    private function probe(callable $callback): mixed
    {
        try {
            return $callback();
        } catch (\Throwable) {
            return null;
        }
    }
}
