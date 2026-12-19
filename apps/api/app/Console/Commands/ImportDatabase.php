<?php

namespace App\Console\Commands;

use App\Services\Developer\ConsoleException;
use App\Services\Developer\SqlDumpInspector;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ImportDatabase extends Command
{
    protected $signature = 'db:import
                            {--file=public/DB/kaz_unicef_alp_prod.sql : Path to the .sql or .sql.gz file (relative to project root or absolute)}
                            {--connection=mysql : Database connection to use}
                            {--drop-first : Drop all tables before importing (recommended for clean import)}
                            {--force : Skip the confirmation prompt (used by the Developer Console)}';

    protected $description = 'Import a large SQL dump file into the database via mysql CLI (no PHP memory limit issues).';

    public function handle(): int
    {
        $filePath = $this->option('file');
        $connectionName = $this->option('connection');

        // Resolve relative path from project root
        if (! str_starts_with($filePath, '/')) {
            $filePath = base_path($filePath);
        }

        if (! file_exists($filePath)) {
            $this->error("File not found: {$filePath}");

            return self::FAILURE;
        }

        try {
            SqlDumpInspector::assertNoClientShellCommands($filePath);
        } catch (ConsoleException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $config = config("database.connections.{$connectionName}");

        if (! $config || $config['driver'] !== 'mysql') {
            $this->error("Only MySQL connections are supported. Connection '{$connectionName}' is invalid.");

            return self::FAILURE;
        }

        $host = $config['host'];
        $port = $config['port'] ?? '3306';
        $database = $config['database'];
        $username = $config['username'];
        $password = $config['password'];
        $socket = $config['unix_socket'] ?? '';

        $isGzip = str_ends_with($filePath, '.gz');

        // Build mysql CLI command — credentials from .env, never hardcoded.
        // The password goes through MYSQL_PWD (process env) so it never shows up in `ps`.
        if ($socket !== '') {
            $mysqlCmd = sprintf(
                'mysql --binary-mode --socket=%s --user=%s %s',
                escapeshellarg($socket),
                escapeshellarg($username),
                escapeshellarg($database)
            );
        } else {
            $mysqlCmd = sprintf(
                'mysql --binary-mode --host=%s --port=%s --user=%s %s',
                escapeshellarg($host),
                escapeshellarg((string) $port),
                escapeshellarg($username),
                escapeshellarg($database)
            );
        }

        $processEnv = array_merge(getenv(), ['MYSQL_PWD' => (string) $password]);

        // sed filter: replace MySQL 8.0-only collation with a universally supported one
        // Fixes: ERROR 1273 (HY000): Unknown collation: 'utf8mb4_0900_ai_ci' on MySQL 5.7 / MariaDB
        $sedFilter = "sed 's/utf8mb4_0900_ai_ci/utf8mb4_unicode_ci/g; s/utf8mb4_0900_as_cs/utf8mb4_unicode_ci/g'";

        // Build pipeline: [gunzip |] sed | mysql
        $command = $isGzip
            ? 'gunzip -c '.escapeshellarg($filePath)." | {$sedFilter} | {$mysqlCmd}"
            : 'cat '.escapeshellarg($filePath)." | {$sedFilter} | {$mysqlCmd}";

        $fileSize = round(filesize($filePath) / 1024 / 1024, 2);

        $this->info("Database  : {$database}");
        $this->info("File      : {$filePath} ({$fileSize} MB)");
        $this->info('Gzipped   : '.($isGzip ? 'Yes' : 'No'));
        $this->newLine();

        $willDrop = $this->option('drop-first');

        $confirmMsg = $willDrop
            ? 'This will DROP ALL TABLES then import. Are you sure?'
            : 'Proceed with import? This will overwrite existing data.';

        if (! $this->option('force') && ! $this->confirm($confirmMsg, true)) {
            $this->warn('Import cancelled.');

            return self::SUCCESS;
        }

        $this->newLine();

        // Drop all tables first if requested
        if ($willDrop) {
            $result = $this->dropAllTables($connectionName);
            if ($result === self::FAILURE) {
                return self::FAILURE;
            }
            $this->newLine();
        }

        $descriptors = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ];

        $process = proc_open($command, $descriptors, $pipes, base_path(), $processEnv);

        if (! is_resource($process)) {
            $this->error('Failed to start mysql process. Ensure mysql CLI is installed on the server.');

            return self::FAILURE;
        }

        fclose($pipes[0]);

        stream_set_blocking($pipes[1], false);
        stream_set_blocking($pipes[2], false);

        $startTime = time();
        $lastTick = 0;
        $hasErrors = false;

        $this->output->write('<info>Importing</info> ');

        while (true) {
            $stdout = fgets($pipes[1]);
            $stderr = fgets($pipes[2]);

            if ($stdout !== false && $stdout !== '') {
                $this->line(trim($stdout));
            }

            if ($stderr !== false && $stderr !== '') {
                // mysql CLI prints "Warning:" for some non-fatal notices — distinguish them
                $line = trim($stderr);
                if (stripos($line, 'error') !== false) {
                    $this->error($line);
                    $hasErrors = true;
                } else {
                    $this->warn($line);
                }
            }

            $status = proc_get_status($process);

            if (! $status['running']) {
                break;
            }

            $elapsed = time() - $startTime;
            if ($elapsed !== $lastTick && $elapsed % 5 === 0) {
                $lastTick = $elapsed;
                $this->output->write('.');
            }

            usleep(200000); // 200 ms poll
        }

        // Drain any remaining output
        $remaining = stream_get_contents($pipes[1]);
        if (! empty(trim($remaining))) {
            $this->line(trim($remaining));
        }

        $remainingErr = stream_get_contents($pipes[2]);
        if (! empty(trim($remainingErr))) {
            $this->warn(trim($remainingErr));
        }

        fclose($pipes[1]);
        fclose($pipes[2]);

        $exitCode = proc_close($process);
        $elapsed = time() - $startTime;

        $this->newLine(2);

        if ($exitCode !== 0 || $hasErrors) {
            $this->error("Import finished with issues (exit code: {$exitCode}, elapsed: {$elapsed}s). Check warnings above.");

            return self::FAILURE;
        }

        $this->info("Import completed successfully in {$elapsed}s.");

        return self::SUCCESS;
    }

    protected function dropAllTables(string $connectionName): int
    {
        $this->info('Dropping all tables...');

        try {
            DB::connection($connectionName)->statement('SET FOREIGN_KEY_CHECKS=0');

            $tables = DB::connection($connectionName)
                ->select('SHOW TABLES');

            if (empty($tables)) {
                $this->warn('No tables found in the database.');
                DB::connection($connectionName)->statement('SET FOREIGN_KEY_CHECKS=1');

                return self::SUCCESS;
            }

            $dropped = 0;
            foreach ($tables as $tableRow) {
                $tableName = array_values((array) $tableRow)[0];
                DB::connection($connectionName)->statement("DROP TABLE IF EXISTS `{$tableName}`");
                $this->line("  Dropped: {$tableName}");
                $dropped++;
            }

            DB::connection($connectionName)->statement('SET FOREIGN_KEY_CHECKS=1');

            $this->info("All {$dropped} table(s) dropped successfully.");

            return self::SUCCESS;
        } catch (\Throwable $e) {
            DB::connection($connectionName)->statement('SET FOREIGN_KEY_CHECKS=1');
            $this->error('Failed to drop tables: '.$e->getMessage());

            return self::FAILURE;
        }
    }
}
