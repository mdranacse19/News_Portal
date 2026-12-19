export type Option<T = number> = { value: T; label: string };

export type StatusOption = {
    value: ArticleStatus;
    label: string;
    severity: string;
};

export type ArticleStatus =
    | 'draft'
    | 'review'
    | 'scheduled'
    | 'published'
    | 'archived';

export type MediaItem = {
    id: number;
    type: 'image' | 'video' | 'document';
    url: string;
    thumb_url: string | null;
    original_name: string;
    mime_type: string;
    size: number;
    width: number | null;
    height: number | null;
    alt: Record<string, string | null>;
    caption: Record<string, string | null>;
    credit: string | null;
    created_at: string | null;
};

/** `translations[locale][field]` as sent to and from the server. */
export type Translations<F extends string> = Record<
    string,
    Record<F, string | null>
>;
