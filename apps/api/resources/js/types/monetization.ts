import type { MediaItem, Option } from '@/types/content';

export type ScheduleStatus = 'off' | 'ended' | 'scheduled' | 'live';

export type PlacementOption = Option<string> & { size?: string };

export type BannerFormValues = {
    title: string;
    placement: string | null;
    media_file_id: number | null;
    media: MediaItem | null;
    link_url: string | null;
    open_in_new_tab: boolean;
    locale: string | null;
    starts_at: string | null;
    ends_at: string | null;
    is_active: boolean;
    sort_order: number;
};

export type AdType = 'image' | 'html' | 'adsense';

export type AdFormValues = {
    name: string;
    placement: string | null;
    type: AdType;
    media_file_id: number | null;
    media: MediaItem | null;
    link_url: string | null;
    html_code: string | null;
    adsense_slot: string | null;
    locale: string | null;
    device: string;
    starts_at: string | null;
    ends_at: string | null;
    is_active: boolean;
    priority: number;
};
