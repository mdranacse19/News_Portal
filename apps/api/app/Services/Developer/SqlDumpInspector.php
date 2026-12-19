<?php

namespace App\Services\Developer;

/**
 * Streams SQL dumps to detect MySQL client commands that can launch a shell.
 */
class SqlDumpInspector
{
    public static function assertNoClientShellCommands(string $path): void
    {
        if (self::containsClientShellCommand($path)) {
            throw new ConsoleException(
                __('The SQL dump contains a forbidden MySQL client shell command (\\! or system).'),
                422,
            );
        }
    }

    public static function containsClientShellCommand(string $path): bool
    {
        $gzip = str_ends_with(strtolower($path), '.gz');
        $handle = $gzip ? @gzopen($path, 'rb') : @fopen($path, 'rb');

        if ($handle === false) {
            throw new ConsoleException(__('Could not read the SQL dump.'), 422);
        }

        $state = 'leading';

        try {
            while (! ($gzip ? gzeof($handle) : feof($handle))) {
                $chunk = $gzip ? gzread($handle, 65536) : fread($handle, 65536);

                if ($chunk === false) {
                    throw new ConsoleException(__('Could not read the SQL dump.'), 422);
                }

                $length = strlen($chunk);

                for ($i = 0; $i < $length; $i++) {
                    $character = $chunk[$i];

                    if ($character === "\n") {
                        if ($state === 'system') {
                            return true;
                        }

                        $state = 'leading';

                        continue;
                    }

                    if ($state === 'safe') {
                        continue;
                    }

                    if ($state === 'leading') {
                        if (str_contains(" \t\r\0\x0B\f", $character)) {
                            continue;
                        }

                        $state = match (strtolower($character)) {
                            '\\' => 'backslash',
                            's' => 's',
                            default => 'safe',
                        };

                        continue;
                    }

                    if ($state === 'backslash') {
                        if ($character === '!') {
                            return true;
                        }

                        $state = 'safe';

                        continue;
                    }

                    $candidate = $state.strtolower($character);

                    if (str_starts_with('system', $candidate)) {
                        $state = $candidate;

                        continue;
                    }

                    if ($state === 'system' && ! preg_match('/[a-z0-9_]/i', $character)) {
                        return true;
                    }

                    $state = 'safe';
                }
            }

            return $state === 'system';
        } finally {
            $gzip ? gzclose($handle) : fclose($handle);
        }
    }
}
