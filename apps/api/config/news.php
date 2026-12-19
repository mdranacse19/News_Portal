<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Content locales
    |--------------------------------------------------------------------------
    |
    | Locales editors can write content in. The first entry is the default
    | public locale (Bengali) and is used when a translation is missing.
    |
    */

    'locales' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('CONTENT_LOCALES', 'bn,en')),
    ))),

    'default_locale' => env('CONTENT_DEFAULT_LOCALE', 'bn'),

    'locale_names' => [
        'bn' => 'বাংলা',
        'en' => 'English',
    ],

    /*
    |--------------------------------------------------------------------------
    | Public site
    |--------------------------------------------------------------------------
    */

    'frontend_url' => rtrim((string) env('FRONTEND_URL', 'http://localhost:3000'), '/'),

    'contact_notify_email' => env('CONTACT_NOTIFY_EMAIL'),

    /*
    |--------------------------------------------------------------------------
    | Media
    |--------------------------------------------------------------------------
    */

    'media' => [
        'disk' => env('MEDIA_DISK', 'public'),
        'image_driver' => env('IMAGE_DRIVER', 'gd'),
        'webp_quality' => (int) env('MEDIA_WEBP_QUALITY', 82),
        'max_dimension' => (int) env('MEDIA_MAX_DIMENSION', 2560),
        'max_upload_kb' => (int) env('MEDIA_MAX_UPLOAD_KB', 10240),
        'max_video_upload_kb' => (int) env('MEDIA_MAX_VIDEO_UPLOAD_KB', 102400),
        'image_mimes' => ['jpg', 'jpeg', 'png', 'webp', 'gif'],
        'video_mimes' => ['mp4', 'webm'],
        'document_mimes' => ['pdf'],
        'variants' => [
            'thumb' => [320, 180],
            'card' => [640, 360],
            'hero' => [1600, 900],
            'og' => [1200, 630],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Public API cache
    |--------------------------------------------------------------------------
    */

    'cache' => [
        'ttl' => (int) env('PUBLIC_API_CACHE_TTL', 300),
        'prefix' => 'public-api',
    ],

    'api_rate_limit' => (int) env('PUBLIC_API_RATE_LIMIT', 300),

    /*
    |--------------------------------------------------------------------------
    | Listing limits
    |--------------------------------------------------------------------------
    */

    'per_page' => 12,
    'max_per_page' => 50,

];
