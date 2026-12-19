<?php

namespace App\Http\Controllers\Dashboard\Developer;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Dashboard\Developer\Concerns\RespondsWithConsoleErrors;
use App\Services\Backup\DatabaseBackupService;
use App\Services\Developer\DeveloperActivity;
use App\Services\Developer\DumpStore;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Uploaded SQL dumps (upload, import, delete) and Spatie backups (list, create,
 * download, delete, restore) for the Developer Console.
 */
class DeveloperDatabaseController extends Controller
{
    use RespondsWithConsoleErrors;

    public function __construct(
        protected DumpStore $dumps,
        protected DatabaseBackupService $backups,
        protected DeveloperActivity $activity,
    ) {}

    public function dumps(): JsonResponse
    {
        return response()->json(['dumps' => $this->dumps->list()]);
    }

    public function uploadDump(Request $request): JsonResponse
    {
        $maxKb = max(1, (int) config('developer.database.upload_max_mb', 512)) * 1024;

        $request->validate([
            'file' => ['required', 'file', 'extensions:sql,gz,zip', 'max:'.$maxKb],
        ]);

        $file = $request->file('file');

        try {
            $name = $this->dumps->store($file);
        } catch (\Throwable $e) {
            $this->activity->record('database.upload', ['file' => $file->getClientOriginalName()], 'failed', $e->getMessage());

            return $this->consoleError($e);
        }

        $this->activity->record('database.upload', ['file' => $name, 'original' => $file->getClientOriginalName(), 'size' => $file->getSize()]);

        return response()->json(['file' => $name, 'dumps' => $this->dumps->list()], 201);
    }

    public function importDump(Request $request, string $file): JsonResponse
    {
        $data = $request->validate([
            'confirm' => ['required', 'string'],
            'drop_first' => ['sometimes', 'boolean'],
            'skip_backup' => ['sometimes', 'boolean'],
        ]);

        if ($data['confirm'] !== 'IMPORT') {
            return response()->json(['message' => __('Type IMPORT to confirm.')], 422);
        }

        return $this->runImport($file, (bool) ($data['drop_first'] ?? false), (bool) ($data['skip_backup'] ?? false));
    }

    public function deleteDump(string $file): JsonResponse
    {
        $this->dumps->delete($file);
        $this->activity->record('database.dump.delete', ['file' => $file]);

        return response()->json(['dumps' => $this->dumps->list()]);
    }

    public function backups(): JsonResponse
    {
        return response()->json(['backups' => $this->backups->list()]);
    }

    public function createBackup(): JsonResponse
    {
        $started = microtime(true);

        try {
            $this->backups->dump();
        } catch (\Throwable $e) {
            $this->activity->record('backup.create', [], 'failed', $e->getMessage(), $this->elapsed($started));

            return response()->json(['message' => $e->getMessage()], 500);
        }

        $this->activity->record('backup.create', durationMs: $this->elapsed($started));

        return response()->json(['backups' => $this->backups->list()], 201);
    }

    public function downloadBackup(string $file): StreamedResponse
    {
        $backup = $this->backups->find($file);
        $this->activity->record('backup.download', ['file' => basename($backup->path())]);

        return response()->streamDownload(function () use ($backup) {
            $stream = $backup->stream();
            fpassthru($stream);

            if (is_resource($stream)) {
                fclose($stream);
            }
        }, basename($backup->path()), [
            'Content-Type' => 'application/zip',
        ]);
    }

    public function deleteBackup(string $file): JsonResponse
    {
        $this->backups->delete($file);
        $this->activity->record('backup.delete', ['file' => $file]);

        return response()->json(['backups' => $this->backups->list()]);
    }

    /**
     * Restore a backup: unpack its SQL dump, then import it like an uploaded dump.
     */
    public function restoreBackup(Request $request, string $file): JsonResponse
    {
        $data = $request->validate([
            'confirm' => ['required', 'string'],
            'skip_backup' => ['sometimes', 'boolean'],
        ]);

        if ($data['confirm'] !== 'IMPORT') {
            return response()->json(['message' => __('Type IMPORT to confirm.')], 422);
        }

        if (! config('developer.database.import_enabled')) {
            return response()->json(['message' => __('Database import is disabled. Set DEVELOPER_DB_IMPORT_ENABLED=true to allow it.')], 403);
        }

        try {
            $dump = $this->dumps->extractBackup($file);
        } catch (\Throwable $e) {
            $this->activity->record('backup.restore', ['file' => $file], 'failed', $e->getMessage());

            return $this->consoleError($e);
        }

        $this->activity->record('backup.restore', ['file' => $file, 'dump' => $dump]);

        // A backup is a full database: drop existing tables first.
        return $this->runImport($dump, true, (bool) ($data['skip_backup'] ?? false));
    }

    private function runImport(string $file, bool $dropFirst, bool $skipBackup): JsonResponse
    {
        $actorEmail = request()->user()?->email;
        $started = microtime(true);

        $this->activity->record('database.import.started', ['file' => $file, 'drop_first' => $dropFirst, 'skip_backup' => $skipBackup]);

        try {
            $result = $this->dumps->import($file, $dropFirst, $skipBackup);
        } catch (\Throwable $e) {
            $this->activity->record('database.import', ['file' => $file, 'by' => $actorEmail], 'failed', $e->getMessage(), $this->elapsed($started));

            return $this->consoleError($e);
        }

        // The users table may have been replaced: record without a causer, keep the email.
        $this->activity->record(
            'database.import',
            ['file' => $file, 'by' => $actorEmail, 'backup' => $result['backup'], 'exit_code' => $result['exit_code']],
            $result['exit_code'] === 0 ? 'success' : 'failed',
            durationMs: $this->elapsed($started),
            anonymous: true,
        );

        return response()->json($result, $result['exit_code'] === 0 ? 200 : 500);
    }

    private function elapsed(float $started): int
    {
        return (int) round((microtime(true) - $started) * 1000);
    }
}
