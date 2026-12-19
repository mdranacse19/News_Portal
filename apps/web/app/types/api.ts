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

export interface HomeSection {
    id: number;
    type: string;
    title: string | null;
    layout: string | null;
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
