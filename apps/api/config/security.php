<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Two-factor authentication
    |--------------------------------------------------------------------------
    |
    | Users with these roles must enable an authenticator app or register a
    | passkey before they can use the dashboard. Until then every dashboard
    | page sends them to the security settings.
    |
    */

    'two_factor' => [
        'enforced' => (bool) env('ADMIN_REQUIRE_2FA', true),
        'roles' => array_values(array_filter(array_map(
            'trim',
            explode(',', (string) env('ADMIN_2FA_ROLES', 'Developer,Admin')),
        ))),
    ],

    /*
    |--------------------------------------------------------------------------
    | Health check
    |--------------------------------------------------------------------------
    |
    | GET /health returns the detailed status to an uptime monitor sending this
    | token (Authorization: Bearer … or X-Health-Token). Leave empty to allow
    | signed-in developers only. /up is the unauthenticated liveness probe.
    |
    */

    'health_token' => (string) env('HEALTH_CHECK_TOKEN', ''),

    /*
    |--------------------------------------------------------------------------
    | HTTP security headers
    |--------------------------------------------------------------------------
    */

    // Only sent over HTTPS. Keep 0 until every subdomain serves HTTPS.
    'hsts_max_age' => (int) env('SECURITY_HSTS_MAX_AGE', 31536000),

    'csp' => [
        'enabled' => (bool) env('SECURITY_CSP_ENABLED', true),

        // Browsers report violations without blocking (useful while rolling out).
        'report_only' => (bool) env('SECURITY_CSP_REPORT_ONLY', false),

        // Pages that ship their own inline scripts (Horizon).
        'except' => ['horizon', 'horizon/*'],

        // Origins article embeds and previews may frame.
        'frame_src' => [
            'https://www.youtube.com',
            'https://www.youtube-nocookie.com',
            'https://www.facebook.com',
        ],
    ],

];
