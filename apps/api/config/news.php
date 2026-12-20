<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Content locales
    |--------------------------------------------------------------------------
    |
    | Seed values and fallback only. Languages are managed in Administration →
    | Languages (the `languages` table); these apply on a fresh install and
    | whenever that table is unavailable.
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

    // BCP 47 tags for hreflang / og:locale (must match the Nuxt i18n config).
    'locale_languages' => [
        'bn' => 'bn-BD',
        'en' => 'en-US',
    ],

    /*
    |--------------------------------------------------------------------------
    | Public site
    |--------------------------------------------------------------------------
    */

    'frontend_url' => rtrim((string) env('FRONTEND_URL', 'http://localhost:3000'), '/'),

    // Ask the public site to drop its cached pages after content changes
    // (needs PUBLIC_API_SERVER_KEY, shared with Nuxt as NUXT_API_SERVER_KEY).
    'frontend_purge' => (bool) env('FRONTEND_CACHE_PURGE', true),

    // Optional build/deploy hook (Vercel, Netlify, CI webhook) called when the
    // public language list changes, because Nuxt builds locale routes at build time.
    'frontend_deploy_hook' => env('FRONTEND_DEPLOY_HOOK'),

    // Built-in public-site message files ({locale}.json), the baseline that
    // Administration → Languages → Interface text overrides.
    'interface_source_path' => env('INTERFACE_SOURCE_PATH', base_path('../web/i18n/locales')),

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
        // Larger images are refused before decoding (decompression bombs).
        'max_pixels' => (int) env('MEDIA_MAX_PIXELS', 50_000_000),

        // "private": files are stored privately and served through signed,
        // expiring URLs (needs a disk that supports temporaryUrl, e.g. s3 or local).
        'visibility' => env('MEDIA_VISIBILITY', 'public'),
        // Must outlive the public API + CDN cache TTLs, or cached pages link to expired URLs.
        'signed_url_ttl' => (int) env('MEDIA_SIGNED_URL_TTL', 1440),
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
        // Server-side payload cache (needs a taggable store such as Redis; 0 disables).
        'ttl' => (int) env('PUBLIC_API_CACHE_TTL', 300),
        'prefix' => 'public-api',

        // Queue a warm-up of the home page and sitemaps after every purge (needs a real queue worker).
        'warm_after_purge' => (bool) env('PUBLIC_API_WARM_AFTER_PURGE', false),

        // Cache-Control sent to browsers (max_age) and CDNs / Nuxt (s_maxage).
        'browser_ttl' => (int) env('PUBLIC_API_BROWSER_TTL', 60),
        'shared_ttl' => (int) env('PUBLIC_API_SHARED_TTL', 300),
    ],

    'api_rate_limit' => (int) env('PUBLIC_API_RATE_LIMIT', 300),

    // Sent by Nuxt SSR as X-Server-Key so server-side rendering is not rate limited per IP.
    'api_server_key' => (string) env('PUBLIC_API_SERVER_KEY', ''),

    'contact_rate_limit' => [
        'per_minute' => (int) env('CONTACT_RATE_PER_MINUTE', 3),
        'per_day' => (int) env('CONTACT_RATE_PER_DAY', 20),
    ],

    /*
    |--------------------------------------------------------------------------
    | AI writing assistant
    |--------------------------------------------------------------------------
    |
    | Suggestions for the article editor through the Laravel AI SDK. Off until
    | enabled and the provider's API key (config/ai.php) is set. Story text is
    | sent to the provider, so check its data terms before enabling.
    |
    */

    'ai' => [
        // These are the defaults. Admins with the ai_assistant_manage permission can override
        // them (and save provider keys) in Administration > AI Assistant; see AiSettings.
        // Set AI_ASSISTANT_LOCK_ENV=true to ignore the panel and use only these values.
        'locked' => (bool) env('AI_ASSISTANT_LOCK_ENV', false),
        'enabled' => (bool) env('AI_ASSISTANT_ENABLED', false),
        // openai | anthropic | gemini (any text provider in config/ai.php works).
        'provider' => (string) env('AI_ASSISTANT_PROVIDER', 'openai'),
        // Empty = the provider's default text model.
        'model' => env('AI_ASSISTANT_MODEL') ?: null,
        // Tried in order when the main provider is rate limited or down.
        'failover' => array_values(array_filter(array_map('trim', explode(',', (string) env('AI_ASSISTANT_FAILOVER', ''))))),
        'timeout' => (int) env('AI_ASSISTANT_TIMEOUT', 60),
        // Longer story text is cut before it is sent.
        'max_input_chars' => (int) env('AI_ASSISTANT_MAX_INPUT_CHARS', 12000),
        'per_minute' => (int) env('AI_ASSISTANT_PER_MINUTE', 20),
        // Requests per user per day (0 = unlimited).
        'daily_limit' => (int) env('AI_ASSISTANT_DAILY_LIMIT', 200),
    ],

    /*
    |--------------------------------------------------------------------------
    | Listing limits
    |--------------------------------------------------------------------------
    */

    'per_page' => 12,
    'max_per_page' => 50,

];
