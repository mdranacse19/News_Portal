export type Option<T = number> = { value: T; label: string };

/** Public-site labels per language code, for admin previews. */
export type PreviewText = Record<
    string,
    { site_name: string; tagline: string; home: string; breaking: string }
>;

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
    /** Media library only: may the viewer edit alt text, caption and credit. */
    can_update?: boolean;
};

/** `translations[locale][field]` as sent to and from the server. */
export type Translations<F extends string> = Record<
    string,
    Record<F, string | null>
>;

/** AI writing assistant (shared prop and endpoint payloads). */
export type AiTool =
    | 'headlines'
    | 'summary'
    | 'seo'
    | 'tags'
    | 'translate'
    | 'rewrite'
    | 'draft';

/** `tools` lists the tools an admin has left switched on. */
export type AiSettings = {
    enabled: boolean;
    canDraft: boolean;
    tools: AiTool[];
};

export type LoaderMode = 'both' | 'skeleton' | 'spinner';

export type SpinnerStyle = 'ring' | 'dots' | 'pulse';

/** How the admin shows loading (Appearance Studio → Loading). */
export type LoaderSettings = {
    mode: LoaderMode;
    topBar: boolean;
    spinner: SpinnerStyle;
};

export type AiRewriteAction =
    | 'improve'
    | 'shorten'
    | 'expand'
    | 'grammar'
    | 'formal'
    | 'simple';

export type AiDraftLength = 'short' | 'standard' | 'long';

export type AiStoryFields = {
    title: string;
    kicker: string;
    summary: string;
    body: string;
    seo_title: string;
    seo_description: string;
};

export type AiTagSuggestions = {
    tags: Option[];
    new_tags: string[];
    category: Option | null;
};
