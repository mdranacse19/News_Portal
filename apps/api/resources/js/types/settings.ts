import type { MediaItem } from '@/types/content';

export type SettingsGroup =
    | 'general'
    | 'social'
    | 'analytics'
    | 'adsense'
    | 'seo';

export type GeneralSettingsValues = {
    contact_email: string | null;
    contact_phone: string | null;
    support_hours: string | null;
    support_hours_localized: Record<string, string | null>;
    chat_url: string | null;
    notify_email: string | null;
};

export type SocialSettingsValues = {
    facebook_url: string | null;
    x_url: string | null;
    youtube_url: string | null;
    instagram_url: string | null;
    linkedin_url: string | null;
    facebook_page_embed: boolean;
};

export type AnalyticsSettingsValues = {
    ga4_id: string | null;
    gtm_id: string | null;
    require_consent: boolean;
};

export type AdsenseSettingsValues = {
    enabled: boolean;
    publisher_id: string | null;
    auto_ads: boolean;
    page_types: string[];
    slots: Record<string, string | null>;
};

export type SeoLocaleValues = {
    site_name: string;
    title_separator: string;
    default_title: string | null;
    default_description: string | null;
    og_image_id: number | null;
    og_image: MediaItem | null;
    twitter_handle: string | null;
};

export type SettingsValues = {
    general: GeneralSettingsValues;
    social: SocialSettingsValues;
    analytics: AnalyticsSettingsValues;
    adsense: AdsenseSettingsValues;
    seo: Record<string, SeoLocaleValues>;
};
