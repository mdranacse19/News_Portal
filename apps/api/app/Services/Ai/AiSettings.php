<?php

namespace App\Services\Ai;

use App\Models\AiCredential;
use App\Models\Setting;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

/**
 * The effective AI assistant configuration.
 *
 * Values saved in the admin panel win; `.env` (config/news.php, config/ai.php) is
 * the fallback, so a server that only sets environment variables keeps working.
 * With AI_ASSISTANT_LOCK_ENV=true the panel is read-only and only `.env` counts.
 *
 * Provider keys are stored encrypted in `ai_credentials` and are only ever
 * returned to server code, never to the browser.
 */
final class AiSettings
{
    public const GROUP = 'ai';

    /** @var array<string, string> */
    public const PROVIDERS = [
        'openai' => 'OpenAI',
        'anthropic' => 'Anthropic (Claude)',
        'gemini' => 'Google Gemini',
    ];

    /** @var array<string, string> */
    public const TOOLS = [
        'headlines' => 'Headlines and kicker',
        'summary' => 'Summary',
        'seo' => 'SEO title and description',
        'tags' => 'Tags and category',
        'translate' => 'Translate between languages',
        'rewrite' => 'Rewrite selected text',
        'draft' => 'Draft from notes',
    ];

    public const STYLE_NOTES_MAX = 1000;

    /** Settings keys that the panel saves. */
    public const KEYS = ['enabled', 'provider', 'model', 'failover', 'timeout', 'max_input_chars', 'per_minute', 'daily_limit', 'tools', 'style_notes'];

    /** True when only `.env` may configure the assistant. */
    public static function locked(): bool
    {
        return (bool) config('news.ai.locked');
    }

    public static function enabled(): bool
    {
        return (bool) (self::override('enabled') ?? config('news.ai.enabled'));
    }

    public static function provider(): string
    {
        $provider = self::override('provider');

        return is_string($provider) && isset(self::PROVIDERS[$provider]) ? $provider : (string) config('news.ai.provider');
    }

    /** Empty means the provider's default text model. */
    public static function model(): ?string
    {
        $model = self::override('model') ?? config('news.ai.model');

        return filled($model) ? (string) $model : null;
    }

    /**
     * @return list<string>
     */
    public static function failover(): array
    {
        $list = self::override('failover') ?? config('news.ai.failover');

        return array_values(array_filter(
            array_unique(array_map('strval', (array) $list)),
            fn (string $provider): bool => $provider !== self::provider() && $provider !== '',
        ));
    }

    public static function timeout(): int
    {
        return max(5, (int) (self::override('timeout') ?? config('news.ai.timeout')));
    }

    public static function maxInputChars(): int
    {
        return max(500, (int) (self::override('max_input_chars') ?? config('news.ai.max_input_chars')));
    }

    public static function perMinute(): int
    {
        return max(1, (int) (self::override('per_minute') ?? config('news.ai.per_minute', 20)));
    }

    /** Requests per user per day; 0 means unlimited. */
    public static function dailyLimit(): int
    {
        return max(0, (int) (self::override('daily_limit') ?? config('news.ai.daily_limit')));
    }

    /**
     * Tools editors may use.
     *
     * @return list<string>
     */
    public static function tools(): array
    {
        $saved = self::override('tools');

        if (! is_array($saved)) {
            return array_keys(self::TOOLS);
        }

        return array_values(array_filter(array_keys(self::TOOLS), fn (string $tool): bool => in_array($tool, $saved, true)));
    }

    public static function toolEnabled(string $tool): bool
    {
        return in_array($tool, self::tools(), true);
    }

    /** Extra house-style rules written by the editors, added to every request. */
    public static function styleNotes(): string
    {
        return trim((string) (self::override('style_notes') ?? ''));
    }

    /** The key in use for a provider: the saved one, else the one from `.env`. */
    public static function apiKey(string $provider): ?string
    {
        $key = self::storedKey($provider) ?? config("ai.providers.{$provider}.key");

        return filled($key) ? (string) $key : null;
    }

    public static function hasKey(string $provider): bool
    {
        return self::apiKey($provider) !== null;
    }

    /** @return 'dashboard'|'env'|null */
    public static function keySource(string $provider): ?string
    {
        if (self::storedKey($provider) !== null) {
            return 'dashboard';
        }

        return filled(config("ai.providers.{$provider}.key")) ? 'env' : null;
    }

    /** Last four characters of the key in use, for display only. */
    public static function keyHint(string $provider): ?string
    {
        $key = self::apiKey($provider);

        return $key === null ? null : mb_substr($key, -4);
    }

    /**
     * Hand the saved keys to the AI SDK for the providers this request may use.
     * Keys from `.env` are already in the SDK's config.
     */
    public static function configureSdk(): void
    {
        foreach ([self::provider(), ...self::failover()] as $provider) {
            $key = self::storedKey($provider);

            if ($key !== null) {
                config(["ai.providers.{$provider}.key" => $key]);
            }
        }
    }

    /** Forget everything saved in the panel (falls back to `.env`). Keys are kept. */
    public static function reset(): void
    {
        // One by one so the settings cache is cleared (a bulk delete fires no model events).
        Setting::query()->where('group', self::GROUP)->get()->each->delete();
    }

    private static function override(string $key): mixed
    {
        return self::locked() ? null : Setting::get(self::GROUP, $key);
    }

    private static function storedKey(string $provider): ?string
    {
        if (self::locked()) {
            return null;
        }

        $cipher = self::credentials()[$provider] ?? null;

        if (! is_string($cipher) || $cipher === '') {
            return null;
        }

        try {
            return Crypt::decryptString($cipher);
        } catch (DecryptException) {
            // APP_KEY changed since the key was saved: it must be entered again.
            return null;
        }
    }

    /**
     * Encrypted keys by provider (still encrypted: the cache never holds plain keys).
     *
     * @return array<string, string>
     */
    private static function credentials(): array
    {
        try {
            /** @var array<string, string> */
            return Cache::rememberForever(
                AiCredential::CACHE_KEY,
                fn (): array => DB::table('ai_credentials')->pluck('api_key', 'provider')->all(),
            );
        } catch (QueryException) {
            // Migrations have not run yet.
            return [];
        }
    }
}
