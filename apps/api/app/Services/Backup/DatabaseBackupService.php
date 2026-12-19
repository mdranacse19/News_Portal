<?php

namespace App\Services\Backup;

use Illuminate\Support\Facades\Artisan;
use Spatie\Backup\BackupDestination\Backup;
use Spatie\Backup\BackupDestination\BackupDestination;

/**
 * Spatie backups of the whole database. Used by the Developer Console (Backups tab).
 */
class DatabaseBackupService
{
    /**
     * @return list<array{file: string, size: int, created_at: string}>
     */
    public function list(): array
    {
        return array_values($this->destination()
            ->backups()
            ->toBase()
            ->sortByDesc(fn (Backup $backup) => $backup->date()->getTimestamp())
            ->map(fn (Backup $backup): array => [
                'file' => basename($backup->path()),
                'size' => (int) $backup->sizeInBytes(),
                'created_at' => $backup->date()->toIso8601String(),
            ])
            ->all());
    }

    public function dump(): void
    {
        $exitCode = Artisan::call('backup:run', [
            '--only-db' => true,
            '--disable-notifications' => true,
        ]);

        if ($exitCode !== 0) {
            $output = trim(Artisan::output());

            throw new \RuntimeException($output !== '' ? $output : 'Database dump failed.');
        }
    }

    public function find(string $file): Backup
    {
        $file = basename($file);

        abort_unless(str_ends_with(strtolower($file), '.zip'), 404);

        $backup = $this->destination()
            ->backups()
            ->first(fn (Backup $item) => basename($item->path()) === $file);

        abort_unless($backup instanceof Backup, 404);

        return $backup;
    }

    public function delete(string $file): void
    {
        $this->find($file)->delete();
    }

    private function destination(): BackupDestination
    {
        return BackupDestination::create(
            (string) config('backup.backup.destination.disks.0'),
            (string) config('backup.backup.name'),
        );
    }
}
