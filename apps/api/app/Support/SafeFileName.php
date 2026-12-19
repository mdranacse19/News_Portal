<?php

namespace App\Support;

/**
 * Validates file names coming from the browser (dumps, backups, logs) so they
 * can never point outside their directory.
 */
final class SafeFileName
{
    public static function isValid(?string $name): bool
    {
        if ($name === null || $name === '' || strlen($name) > 200) {
            return false;
        }

        return basename($name) === $name
            && ! str_starts_with($name, '.')
            && preg_match('/^[A-Za-z0-9._-]+$/', $name) === 1;
    }

    /**
     * Turn an uploaded name into a safe one (keeps the extension chain, e.g. ".sql.gz").
     */
    public static function sanitize(string $name): string
    {
        $name = basename(str_replace('\\', '/', $name));
        $name = preg_replace('/[^A-Za-z0-9._-]+/', '_', $name) ?? '';
        $name = ltrim($name, '.');

        return $name === '' ? 'file' : substr($name, -150);
    }
}
