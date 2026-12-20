<?php

namespace App\Support;

use App\Enums\AdPlacement;
use App\Models\Setting;

/**
 * Editable site settings, by group. Each group has its own permission, form
 * rules and defaults; `publicPayload()` is the subset the public site may see.
 */
class SiteSettings
{
    public const PAGE_TYPES = ['home', 'article', 'category', 'gallery', 'other'];

    /** group => permission prefix */
    public const GROUPS = [
        'general' => 'setting',
        'social' => 'setting',
        'analytics' => 'analytics',
        'adsense' => 'adsense',
    ];

    /**
     * @return array<string, array<string, mixed>>
     */
    public static function defaults(): array
    {
        return [
            'general' => [
                'contact_email' => null,
                'contact_phone' => null,
                'support_hours' => null,
                'support_hours_localized' => [],
                'chat_url' => null,
                'notify_email' => null,
            ],
            'social' => [
                'facebook_url' => null,
                'x_url' => null,
                'youtube_url' => null,
                'instagram_url' => null,
                'linkedin_url' => null,
                'facebook_page_embed' => false,
            ],
            'analytics' => [
                'ga4_id' => null,
                'gtm_id' => null,
                'require_consent' => true,
            ],
            'adsense' => [
                'enabled' => false,
                'publisher_id' => null,
                'auto_ads' => false,
                'page_types' => self::PAGE_TYPES,
                'slots' => [],
            ],
        ];
    }

    /**
     * @return array<string, list<mixed>>
     */
    public static function rules(string $group): array
    {
        $url = ['nullable', 'url:https', 'max:255'];

        return match ($group) {
            'general' => [
                'contact_email' => ['nullable', 'email', 'max:190'],
                'contact_phone' => ['nullable', 'string', 'max:40'],
                'support_hours' => ['nullable', 'string', 'max:120'],
                'support_hours_localized' => ['nullable', 'array'],
                'support_hours_localized.*' => ['nullable', 'string', 'max:120'],
                'chat_url' => ['nullable', 'url:https', 'max:255'],
                'notify_email' => ['nullable', 'email', 'max:190'],
            ],
            'social' => [
                'facebook_url' => $url,
                'x_url' => $url,
                'youtube_url' => $url,
                'instagram_url' => $url,
                'linkedin_url' => $url,
                'facebook_page_embed' => ['boolean'],
            ],
            'analytics' => [
                'ga4_id' => ['nullable', 'string', 'regex:/^G-[A-Z0-9]{4,16}$/'],
                'gtm_id' => ['nullable', 'string', 'regex:/^GTM-[A-Z0-9]{4,12}$/'],
                'require_consent' => ['boolean'],
            ],
            'adsense' => [
                'enabled' => ['boolean'],
                'publisher_id' => ['nullable', 'required_if:enabled,true', 'string', 'regex:/^ca-pub-\d{10,20}$/'],
                'auto_ads' => ['boolean'],
                'page_types' => ['array'],
                'page_types.*' => ['string', 'in:'.implode(',', self::PAGE_TYPES)],
                'slots' => ['array'],
                ...collect(AdPlacement::cases())
                    ->mapWithKeys(fn (AdPlacement $placement) => ["slots.{$placement->value}" => ['nullable', 'string', 'regex:/^\d{6,20}$/']])
                    ->all(),
            ],
            default => [],
        };
    }

    /**
     * Stored values merged over the defaults.
     *
     * @return array<string, mixed>
     */
    public static function group(string $group): array
    {
        return [...self::defaults()[$group] ?? [], ...Setting::group($group)];
    }

    /**
     * Where contact form messages are emailed: the admin setting, else the
     * CONTACT_NOTIFY_EMAIL fallback from the environment.
     */
    public static function notifyEmail(): ?string
    {
        $email = self::group('general')['notify_email'] ?? null;

        if (! filled($email)) {
            $email = config('news.contact_notify_email');
        }

        return filled($email) ? (string) $email : null;
    }

    /**
     * @param  array<string, mixed>  $values
     */
    public static function save(string $group, array $values): void
    {
        foreach (array_keys(self::defaults()[$group] ?? []) as $key) {
            if (array_key_exists($key, $values)) {
                $value = $values[$key];

                if (in_array($key, ['slots', 'support_hours_localized'], true) && is_array($value)) {
                    $value = array_filter($value, fn (mixed $slot) => filled($slot));
                }

                Setting::put($group, $key, $value);
            }
        }
    }

    /**
     * What the public site needs (no private addresses).
     *
     * @return array<string, mixed>
     */
    public static function publicPayload(): array
    {
        $general = self::group('general');
        $social = self::group('social');
        $analytics = self::group('analytics');
        $adsense = self::group('adsense');
        $adsenseOn = (bool) $adsense['enabled'] && filled($adsense['publisher_id']);

        return [
            'contact' => [
                'email' => $general['contact_email'],
                'phone' => $general['contact_phone'],
                'hours' => $general['support_hours'],
                'hours_localized' => array_filter((array) ($general['support_hours_localized'] ?? []), fn (mixed $hours) => filled($hours)),
                'chat_url' => $general['chat_url'],
            ],
            'social' => [
                'facebook' => $social['facebook_url'],
                'x' => $social['x_url'],
                'youtube' => $social['youtube_url'],
                'instagram' => $social['instagram_url'],
                'linkedin' => $social['linkedin_url'],
                'facebook_page_embed' => (bool) $social['facebook_page_embed'] && filled($social['facebook_url']),
            ],
            'analytics' => [
                'ga4_id' => $analytics['ga4_id'],
                'gtm_id' => $analytics['gtm_id'],
            ],
            'consent' => [
                'required' => (bool) $analytics['require_consent'],
            ],
            'adsense' => [
                'enabled' => $adsenseOn,
                'publisher_id' => $adsenseOn ? $adsense['publisher_id'] : null,
                'auto_ads' => $adsenseOn && (bool) $adsense['auto_ads'],
                'page_types' => $adsenseOn ? array_values((array) $adsense['page_types']) : [],
                'slots' => $adsenseOn ? array_filter((array) $adsense['slots']) : [],
            ],
        ];
    }
}
