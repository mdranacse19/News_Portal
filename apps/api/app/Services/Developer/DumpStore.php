<?php

namespace App\Services\Developer;

use App\Services\Backup\DatabaseBackupService;
use App\Support\SafeFileName;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use ZipArchive;

/**
 * Uploaded SQL dumps (storage/app/private/db-dumps) and importing them, or a
 * Spatie backup zip, into the default database through `db:import`.
 */
class DumpStore
{
    private const SQL_MIME_TYPES = [
        'application/sql',
        'application/x-sql',
        'text/sql',
        'text/x-sql',
        'text/plain',
        'application/octet-stream',
        'binary/octet-stream',
        'application/x-empty',
        'inode/x-empty',
    ];

    private const GZIP_MIME_TYPES = [
        'application/gzip',
        'application/x-gzip',
        'application/octet-stream',
        'binary/octet-stream',
    ];

    private const ZIP_MIME_TYPES = [
        'application/zip',
        'application/x-zip',
        'application/x-zip-compressed',
        'multipart/x-zip',
        'application/octet-stream',
        'binary/octet-stream',
    ];

    public function __construct(protected DatabaseBackupService $backups) {}

    /**
     * @return list<array{file: string, size: int, modified_at: string}>
     */
    public function list(): array
    {
        $disk = Storage::disk('local');

        return array_values(collect($disk->files($this->directory()))
            ->map(fn (string $path) => [
                'file' => basename($path),
                'size' => (int) $disk->size($path),
                'modified_at' => date(DATE_ATOM, $disk->lastModified($path)),
            ])
            ->filter(fn (array $row) => SafeFileName::isValid($row['file']))
            ->sortByDesc('modified_at')
            ->all());
    }

    /**
     * Store an upload. A .zip is unpacked: its first .sql / .sql.gz entry is kept.
     *
     * @throws ConsoleException
     */
    public function store(UploadedFile $file): string
    {
        $this->validateUpload($file);

        $original = SafeFileName::sanitize($file->getClientOriginalName());
        $lower = strtolower($original);

        $this->ensureDirectory();
        $prefix = now()->format('Ymd_His').'_';

        if (str_ends_with($lower, '.zip')) {
            return $this->extractFromZip($file->getRealPath(), $prefix.preg_replace('/\.zip$/i', '', $original));
        }

        $name = $prefix.$original;
        $file->storeAs($this->directory(), $name, 'local');

        return $name;
    }

    /**
     * Validate both the client extension and server-detected file contents.
     *
     * @throws ConsoleException
     */
    public function validateUpload(UploadedFile $file): void
    {
        $name = strtolower(SafeFileName::sanitize($file->getClientOriginalName()));
        $path = $file->getRealPath();

        if (! is_string($path) || $path === '') {
            throw new ConsoleException(__('Could not read the uploaded file.'), 422);
        }

        $mime = strtolower((string) ($file->getMimeType() ?: $file->getClientMimeType()));

        if (str_ends_with($name, '.sql.gz')) {
            $this->assertMimeType($mime, self::GZIP_MIME_TYPES);
            $this->validateDumpPath($path, '.sql.gz');

            return;
        }

        if (str_ends_with($name, '.sql')) {
            $this->assertMimeType($mime, self::SQL_MIME_TYPES);
            $this->validateDumpPath($path, '.sql');

            return;
        }

        if (str_ends_with($name, '.zip')) {
            $this->assertMimeType($mime, self::ZIP_MIME_TYPES);
            $this->assertFileMagic($path, ["PK\x03\x04", "PK\x05\x06", "PK\x07\x08"], __('The uploaded file is not a valid zip archive.'));

            return;
        }

        throw new ConsoleException(__('Upload a .sql, .sql.gz or .zip file.'), 422);
    }

    /**
     * Unpack the SQL dump inside a Spatie backup so it can be imported.
     *
     * @throws ConsoleException
     */
    public function extractBackup(string $backupFile): string
    {
        $backup = $this->backups->find($backupFile);
        $temp = tempnam(sys_get_temp_dir(), 'backup_');
        $out = $temp === false ? false : fopen($temp, 'wb');

        if ($out === false) {
            throw new ConsoleException(__('Could not create a temporary file for the backup.'));
        }

        $in = $backup->stream();

        try {
            stream_copy_to_stream($in, $out);
        } finally {
            fclose($out);

            if (is_resource($in)) {
                fclose($in);
            }
        }

        try {
            $this->ensureDirectory();

            return $this->extractFromZip($temp, 'restore_'.preg_replace('/\.zip$/i', '', basename($backupFile)));
        } finally {
            @unlink($temp);
        }
    }

    public function path(string $file): string
    {
        abort_unless(SafeFileName::isValid($file), 404);

        $relative = $this->directory().'/'.$file;
        abort_unless(Storage::disk('local')->exists($relative), 404);

        return Storage::disk('local')->path($relative);
    }

    public function delete(string $file): void
    {
        $this->path($file);
        Storage::disk('local')->delete($this->directory().'/'.$file);
    }

    /**
     * Import a stored dump into the default connection.
     *
     * @return array{exit_code: int, output: string, backup: ?string}
     *
     * @throws ConsoleException
     */
    public function import(string $file, bool $dropFirst, bool $skipBackup): array
    {
        if (! config('developer.database.import_enabled')) {
            throw new ConsoleException(__('Database import is disabled. Set DEVELOPER_DB_IMPORT_ENABLED=true to allow it.'), 403);
        }

        $path = $this->path($file);
        $connection = (string) config('database.default');

        SqlDumpInspector::assertNoClientShellCommands($path);

        if (config("database.connections.{$connection}.driver") !== 'mysql') {
            throw new ConsoleException(__('Import is supported for MySQL connections only.'));
        }

        $backup = null;

        if (! $skipBackup) {
            try {
                $before = collect($this->backups->list())->pluck('file');
                $this->backups->dump();
                $backup = collect($this->backups->list())->pluck('file')->diff($before)->first();
            } catch (\Throwable $e) {
                throw new ConsoleException(__('Safety backup failed, import aborted: :message', ['message' => $e->getMessage()]), 500);
            }
        }

        @set_time_limit(0);

        $exitCode = Artisan::call('db:import', [
            '--file' => $path,
            '--connection' => $connection,
            '--drop-first' => $dropFirst,
            '--force' => true,
        ]);

        return [
            'exit_code' => $exitCode,
            'output' => mb_substr(Artisan::output(), -100000),
            'backup' => $backup,
        ];
    }

    /**
     * @throws ConsoleException
     */
    protected function extractFromZip(string $zipPath, string $baseName): string
    {
        $zip = new ZipArchive;

        if ($zip->open($zipPath) !== true) {
            throw new ConsoleException(__('Could not open the zip file.'));
        }

        try {
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $entry = (string) $zip->getNameIndex($i);
                $base = basename($entry);
                $lower = strtolower($base);

                if (str_starts_with($entry, '__MACOSX/') || str_starts_with($base, '.')) {
                    continue;
                }

                if (! str_ends_with($lower, '.sql') && ! str_ends_with($lower, '.sql.gz')) {
                    continue;
                }

                $name = SafeFileName::sanitize($baseName).(str_ends_with($lower, '.gz') ? '.sql.gz' : '.sql');
                $target = Storage::disk('local')->path($this->directory().'/'.$name);

                $in = $zip->getStream($entry);
                $out = fopen($target, 'wb');

                if (! $in || ! $out) {
                    throw new ConsoleException(__('Could not extract :entry.', ['entry' => $base]));
                }

                stream_copy_to_stream($in, $out);
                fclose($in);
                fclose($out);

                try {
                    $this->validateDumpPath($target, $lower);
                } catch (\Throwable $e) {
                    @unlink($target);

                    throw $e;
                }

                return $name;
            }
        } finally {
            $zip->close();
        }

        throw new ConsoleException(__('The zip does not contain a .sql or .sql.gz file.'));
    }

    /**
     * @param  list<string>  $allowed
     */
    protected function assertMimeType(string $mime, array $allowed): void
    {
        if (! in_array($mime, $allowed, true)) {
            throw new ConsoleException(__('The uploaded file content type is not allowed.'), 422);
        }
    }

    protected function validateDumpPath(string $path, string $name): void
    {
        $gzip = str_ends_with(strtolower($name), '.gz');

        if ($gzip) {
            $this->assertFileMagic($path, ["\x1f\x8b"], __('The uploaded file is not valid gzip data.'));
        }

        $handle = $gzip ? @gzopen($path, 'rb') : @fopen($path, 'rb');

        if ($handle === false) {
            throw new ConsoleException(__('Could not read the SQL dump.'), 422);
        }

        try {
            $prefix = $gzip ? gzread($handle, 8192) : fread($handle, 8192);
        } finally {
            $gzip ? gzclose($handle) : fclose($handle);
        }

        if ($prefix === false || str_contains($prefix, "\0")) {
            throw new ConsoleException(__('The uploaded file is not a valid text SQL dump.'), 422);
        }

        $prefix = ltrim($prefix, "\xEF\xBB\xBF \t\r\n");

        if (preg_match('/^<\?(?:php|=)?|^<!doctype\s+html\b|^<html\b|^<script\b/i', $prefix)) {
            throw new ConsoleException(__('HTML and PHP files cannot be uploaded as SQL dumps.'), 422);
        }
    }

    /**
     * @param  list<string>  $signatures
     */
    protected function assertFileMagic(string $path, array $signatures, string $message): void
    {
        $prefix = @file_get_contents($path, false, null, 0, 4);

        if ($prefix === false || ! collect($signatures)->contains(fn (string $signature) => str_starts_with($prefix, $signature))) {
            throw new ConsoleException($message, 422);
        }
    }

    protected function directory(): string
    {
        return trim((string) config('developer.database.dumps_path', 'db-dumps'), '/');
    }

    protected function ensureDirectory(): void
    {
        Storage::disk('local')->makeDirectory($this->directory());
    }
}
