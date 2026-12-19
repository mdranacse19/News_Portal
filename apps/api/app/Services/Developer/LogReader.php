<?php

namespace App\Services\Developer;

use App\Support\SafeFileName;

/**
 * Reads Laravel log files in storage/logs: lists them and parses the tail of
 * one into entries (newest first), filtered by level and text.
 */
class LogReader
{
    public const LEVELS = ['emergency', 'alert', 'critical', 'error', 'warning', 'notice', 'info', 'debug'];

    private const HEADER = '/^\[(\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}:\d{2}(?:\.\d+)?(?:[+-]\d{2}:?\d{2})?)\]\s+([\w.-]+)\.(\w+):\s?(.*)$/';

    /**
     * @return list<array{file: string, size: int, modified_at: string}>
     */
    public function files(): array
    {
        $files = glob($this->directory().'/*.log') ?: [];

        return array_values(collect($files)
            ->filter(fn (string $path) => is_file($path) && SafeFileName::isValid(basename($path)))
            ->map(fn (string $path) => [
                'file' => basename($path),
                'size' => (int) filesize($path),
                'modified_at' => date(DATE_ATOM, (int) filemtime($path)),
            ])
            ->sortByDesc('modified_at')
            ->all());
    }

    /**
     * @return array{file: string, entries: list<array<string, mixed>>, truncated: bool, size: int}
     */
    public function read(string $file, ?string $level = null, ?string $search = null): array
    {
        $path = $this->path($file);
        $size = (int) filesize($path);
        $tailBytes = (int) config('developer.logs.tail_bytes', 2 * 1024 * 1024);
        $maxEntries = (int) config('developer.logs.max_entries', 500);

        $handle = fopen($path, 'rb');

        if ($handle === false) {
            abort(404);
        }

        $offset = max(0, $size - $tailBytes);
        fseek($handle, $offset);
        $content = (string) stream_get_contents($handle);
        fclose($handle);

        if ($offset > 0) {
            // Drop the partial first line.
            $content = (string) substr($content, (int) strpos($content, "\n") + 1);
        }

        $entries = [];
        $current = null;

        foreach (preg_split('/\r?\n/', $content) ?: [] as $line) {
            if (preg_match(self::HEADER, $line, $m)) {
                if ($current) {
                    $entries[] = $current;
                }

                $current = [
                    'date' => $m[1],
                    'env' => $m[2],
                    'level' => strtolower($m[3]),
                    'message' => $m[4],
                    'context' => '',
                ];

                continue;
            }

            if ($current) {
                $current['context'] .= ($current['context'] === '' ? '' : "\n").$line;
            }
        }

        if ($current) {
            $entries[] = $current;
        }

        $entries = array_reverse($entries);
        $level = $level ? strtolower($level) : null;
        $search = $search ? mb_strtolower($search) : null;

        $entries = array_values(array_filter($entries, function (array $entry) use ($level, $search) {
            if ($level && $entry['level'] !== $level) {
                return false;
            }

            return ! $search
                || str_contains(mb_strtolower($entry['message']), $search)
                || str_contains(mb_strtolower($entry['context']), $search);
        }));

        $truncated = count($entries) > $maxEntries || $offset > 0;

        $entries = array_map(function (array $entry) {
            $entry['context'] = mb_substr(rtrim($entry['context']), 0, 20000);

            return $entry;
        }, array_slice($entries, 0, $maxEntries));

        return ['file' => $file, 'entries' => $entries, 'truncated' => $truncated, 'size' => $size];
    }

    public function path(string $file): string
    {
        abort_unless(SafeFileName::isValid($file) && str_ends_with($file, '.log'), 404);

        $path = $this->directory().'/'.$file;
        abort_unless(is_file($path), 404);

        return $path;
    }

    public function clear(string $file): void
    {
        file_put_contents($this->path($file), '');
    }

    protected function directory(): string
    {
        return storage_path('logs');
    }
}
