/**
 * Payloads of the Laravel public API (apps/api, /api/v1).
 */

export interface ImagePayload {
    url: string;
    thumb: string;
    card: string;
    hero: string;
    og: string;
    width: number | null;
    height: number | null;
    alt: string | null;
    caption: string | null;
    credit: string | null;
}

export interface CategoryRef {
    id: number;
    name: string;
    slug: string;
    url: string;
    color: string | null;
}

export interface CategoryNode extends CategoryRef {
    parent_id: number | null;
    description: string | null;
    show_in_menu: boolean;
    children: CategoryNode[];
}

export interface AuthorRef {
    id: number;
    name: string;
    slug: string;
    url: string | null;
    designation: string | null;
    photo: string | null;
}

export interface TagRef {
    id: number;
    name: string;
    slug: string;
    url: string;
}

export interface VideoPayload {
    provider: 'youtube' | 'facebook' | 'upload' | string;
    embed_url: string | null;
    url: string | null;
}

export interface ArticleCard {
    id: number;
    alert_id?: number;
    locale: string | null;
    title: string;
    slug: string;
    url: string;
    kicker: string | null;
    summary: string | null;
    published_at: string | null;
    reading_time: number;
    is_breaking: boolean;
    is_featured: boolean;
    has_video: boolean;
    category: CategoryRef | null;
    image: ImagePayload | null;
    severity?: 'urgent' | 'breaking' | 'developing' | 'live' | string;
    open_in_new_tab?: boolean;
    expires_at?: string | null;
}

export interface Article extends ArticleCard {
    body: string | null;
    status: string;
    updated_at: string | null;
    available_locales: string[];
    alternates: Record<string, string>;
    author: AuthorRef | null;
    video: VideoPayload | null;
    tags: TagRef[];
}

export interface OgImage {
    url: string;
    width: number | null;
    height: number | null;
    alt: string | null;
}

export interface Seo {
    title: string;
    description: string | null;
    canonical: string;
    robots: string;
    hreflang: { hreflang: string; href: string }[];
    og: {
        type: string;
        site_name: string;
        title: string;
        description: string | null;
        url: string;
        locale: string;
        locale_alternate: string[];
        image: OgImage | null;
    };
    twitter: { card: string; site: string | null };
    article: {
        published_time: string | null;
        modified_time: string | null;
        section: string | null;
        tags: string[];
        author: string | null;
        author_url: string | null;
    } | null;
}

export interface Breadcrumb {
    name: string;
    url: string;
}

export interface Pagination {
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
}

export interface PageMeta {
    locale: string;
    seo: Seo;
    breadcrumbs?: Breadcrumb[];
}

export interface Paginated<T> {
    data: T[];
    pagination: Pagination;
}

export interface ArticleResponse {
    data: Article;
    related: ArticleCard[];
    meta: PageMeta & { preview?: boolean };
}

export interface GalleryCard {
    id: number;
    type: 'photo' | 'video';
    title: string;
    slug: string;
    url: string;
    description: string | null;
    published_at: string | null;
    is_featured: boolean;
    item_count: number;
    cover: ImagePayload | null;
}

export interface GalleryItem {
    id: number;
    type: 'image' | 'video';
    caption: string | null;
    image: ImagePayload | null;
    video: VideoPayload | null;
}

export interface Gallery extends GalleryCard {
    alternates: Record<string, string>;
    items: GalleryItem[];
}

export interface Banner {
    id: number;
    placement: string;
    title: string;
    image: ImagePayload | null;
    link_url: string | null;
    open_in_new_tab: boolean;
}

export interface Advertisement {
    id: number;
    placement: string;
    type: 'image' | 'html' | 'adsense';
    name: string;
    device: 'all' | 'desktop' | 'mobile';
    image: ImagePayload | null;
    link_url: string | null;
    html: string | null;
    adsense_slot: string | null;
}

export interface AdsResponse {
    data: { placement: string; banners: Banner[]; ads: Advertisement[] };
    meta: { locale: string; device: string | null };
}

export type PageType = 'home' | 'article' | 'category' | 'gallery' | 'other';

export interface CustomLinkItem {
    url: string;
    new_tab: boolean;
    label: Record<string, string | null>;
}

export type LoaderMode = 'both' | 'skeleton' | 'spinner';

export type SpinnerStyle = 'ring' | 'dots' | 'pulse';

export type SkeletonKind = 'home' | 'article' | 'list' | 'text';

/** How the site shows loading (Appearance Studio → Loading). */
export interface LoaderSettingsPayload {
    mode: LoaderMode;
    top_bar: boolean;
    spinner: SpinnerStyle;
}

export interface AppearanceSettingsPayload {
    theme: {
        brand_color: string;
        brand_dark_color: string;
        brand_tint_color: string;
        footer_bg_color: string;
        logo_light_url: string | null;
        logo_dark_url: string | null;
        favicon_url: string | null;
        site_name: Record<string, string | null>;
        tagline: Record<string, string | null>;
    };
    navigation: {
        masthead_layout: 'standard' | 'centered' | string;
        sticky_nav: boolean;
        show_date_bar: boolean;
        show_trending_bar: boolean;
        header_links: CustomLinkItem[];
        footer_about: Record<string, string | null>;
        footer_copyright: Record<string, string | null>;
        footer_links: CustomLinkItem[];
    };
    homepage: {
        hero_layout: 'split' | 'magazine' | 'slider' | 'bento' | string;
        pinned_lead_article_id: number | null;
        show_latest: boolean;
        show_popular: boolean;
        show_trending_strip: boolean;
    };
    breaking: {
        enabled: boolean;
        placement: 'all_pages' | 'home_only' | string;
        interval_ms: number;
        dismissible: boolean;
    };
    loader?: LoaderSettingsPayload;
}

export interface SiteSettings {
    contact: {
        email: string | null;
        phone: string | null;
        hours: string | null;
        hours_localized?: Record<string, string>;
        chat_url: string | null;
    };
    social: {
        facebook: string | null;
        x: string | null;
        youtube: string | null;
        instagram: string | null;
        linkedin: string | null;
        facebook_page_embed: boolean;
    };
    analytics: { ga4_id: string | null; gtm_id: string | null };
    consent: { required: boolean };
    adsense: {
        enabled: boolean;
        publisher_id: string | null;
        auto_ads: boolean;
        page_types: PageType[];
        slots: Record<string, string>;
    };
    appearance?: AppearanceSettingsPayload;
    breaking?: Record<string, ArticleCard[]>;
    /** Footer links to Site Pages, per language. */
    pages?: Record<string, SitePageLink[]>;
}

export interface SitePageLink {
    key: string | null;
    title: string;
    url: string;
}

export interface PageResponse {
    data: {
        id: number;
        key: string | null;
        title: string;
        slug: string;
        body: string | null;
        updated_at: string | null;
        alternates: Record<string, string>;
    };
    meta: PageMeta;
}

export interface SiteResponse {
    data: SiteSettings;
}

export interface HomeSection {
    id: number;
    type: string;
    title: string | null;
    layout: string | null;
    tone?: 'flat' | 'tinted' | 'dark' | string | null;
    category: CategoryRef | null;
    item_type: 'article' | 'gallery';
    items: (ArticleCard | GalleryCard)[];
}

export interface HomeResponse {
    data: {
        breaking: ArticleCard[];
        featured: ArticleCard[];
        latest: ArticleCard[];
        popular: ArticleCard[];
        sections: HomeSection[];
        banners: Record<string, Banner[]>;
        layout?: {
            hero_layout: string;
            show_latest: boolean;
            show_popular: boolean;
            show_trending_strip: boolean;
        };
    };
    meta: PageMeta;
}

export interface CategoriesResponse {
    data: CategoryNode[];
    meta: { locale: string };
}

export interface CategoryResponse {
    data: CategoryRef & {
        parent_id: number | null;
        description: string | null;
        show_in_menu: boolean;
        children: CategoryRef[];
        alternates: Record<string, string>;
    };
    articles: Paginated<ArticleCard>;
    meta: PageMeta;
}

export interface TagResponse {
    data: TagRef & { alternates: Record<string, string> };
    articles: Paginated<ArticleCard>;
    meta: PageMeta;
}

export interface AuthorResponse {
    data: AuthorRef & {
        bio: string | null;
        image: ImagePayload | null;
        social: Record<string, string>;
        alternates: Record<string, string>;
    };
    articles: Paginated<ArticleCard>;
    meta: PageMeta;
}

export interface SearchResponse {
    data: ArticleCard[];
    meta: { locale: string; query: string; pagination: Pagination; seo: Seo };
}

export interface GalleriesResponse {
    data: GalleryCard[];
    meta: { locale: string; type: string | null; pagination: Pagination };
}

export interface GalleryResponse {
    data: Gallery;
    meta: PageMeta;
}
