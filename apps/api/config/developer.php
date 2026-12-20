<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Developer Console
    |--------------------------------------------------------------------------
    |
    | Tools for the "Developer" role: raw SQL, Artisan, database
    | upload/import, backups, log viewer and account switching. Everything
    | answers 404 to anyone who is not a developer, or when disabled here.
    |
    */

    'console_enabled' => (bool) env('DEVELOPER_CONSOLE_ENABLED', true),

    // Require confirmed 2FA before console access. Keep false when OTP mail is unreliable.
    'require_two_factor' => (bool) env('DEVELOPER_REQUIRE_2FA', false),

    'sql' => [
        // INSERT/UPDATE/DELETE/DDL (each still needs a confirm click). Reads are always allowed.
        'write_enabled' => (bool) env('DEVELOPER_SQL_WRITE_ENABLED', false),
        'max_rows' => (int) env('DEVELOPER_SQL_MAX_ROWS', 500),
        'timeout_ms' => (int) env('DEVELOPER_SQL_TIMEOUT_MS', 30000),
        'max_length' => 50000,
    ],

    'artisan' => [
        'max_output_bytes' => 200 * 1024,

        // The only commands runnable from the browser.
        'allowed' => [
            'list', 'inspire',
            'migrate', 'migrate:status', 'migrate:rollback', 'migrate:fresh',
            'migrate:refresh', 'migrate:reset',
            'db:seed', 'db:wipe',
            'cache:clear', 'config:clear', 'route:clear', 'view:clear', 'event:clear',
            'optimize', 'optimize:clear',
            'queue:clear', 'queue:flush', 'queue:restart',
            'permission:cache-reset',
            'media:webp',
            'backup:run', 'backup:list', 'backup:clean',
            'activitylog:clean',
        ],

        // Extra deny layer for interactive, long-running or dangerous commands.
        'blocked' => [
            'tinker', 'serve', 'db', 'down', 'up', 'key:generate', 'env:decrypt', 'env:encrypt',
            'queue:work', 'queue:listen', 'schedule:work', 'schedule:run', 'pail',
            'reverb:start', 'octane:start', 'horizon', 'horizon:*',
            'install:*', 'vendor:publish', 'make:*', 'stub:publish', 'sail:*', 'boost:*',
        ],

        // Must be confirmed by typing the command name.
        'confirm_required' => [
            'migrate:fresh', 'migrate:refresh', 'migrate:reset', 'migrate:rollback',
            'db:wipe', 'db:seed', 'queue:flush', 'queue:clear',
            'backup:clean', 'optimize:clear', 'migrate',
        ],
    ],

    'database' => [
        // Upload + import of SQL dumps / backup restore from the browser
        // (needs IMPORT typed, and a safety backup is taken first).
        'import_enabled' => (bool) env('DEVELOPER_DB_IMPORT_ENABLED', false),
        'upload_max_mb' => (int) env('DEVELOPER_DB_UPLOAD_MAX_MB', 512),
        'dumps_path' => 'db-dumps',
    ],

    'backup' => [
        'daily' => (bool) env('DEVELOPER_BACKUP_DAILY', false),
        'daily_at' => env('DEVELOPER_BACKUP_DAILY_AT', '02:00'),
    ],

    'logs' => [
        'tail_bytes' => 2 * 1024 * 1024,
        'max_entries' => 500,
    ],

    'impersonation' => [
        'ttl_minutes' => (int) env('DEVELOPER_IMPERSONATION_TTL', 60),
    ],

];
