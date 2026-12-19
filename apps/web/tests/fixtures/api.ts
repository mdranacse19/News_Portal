import { createServer, type IncomingHttpHeaders, type Server } from 'node:http';
import type { AddressInfo } from 'node:net';
import type {
    Article,
    ArticleCard,
    ArticleResponse,
    CategoryNode,
    CategoryResponse,
    GalleriesResponse,
    HomeResponse,
    ImagePayload,
    SearchResponse,
    Seo,
    SiteResponse,
    SiteSettings,
} from '../../app/types/api';

export const SITE = 'https://news.test';
export const BN_SLUG = 'ঢাকায়-বৃষ্টি';
export const EN_SLUG = 'rain-in-dhaka';
export const BN_CATEGORY = 'জাতীয়';

const image: ImagePayload = {
    url: 'https://cdn.test/rain.jpg',
    thumb: 'https://cdn.test/rain-thumb.webp',
    card: 'https://cdn.test/rain-card.webp',
    hero: 'https://cdn.test/rain-hero.webp',
    og: 'https://cdn.test/rain-og.webp',
    width: 1600,
    height: 900,
    alt: 'বৃষ্টিতে ঢাকার রাস্তা',
    caption: 'মতিঝিলে জলাবদ্ধতা',
    credit: 'স্টাফ ফটোগ্রাফার',
};

const category = { id: 1, name: 'জাতীয়', slug: BN_CATEGORY, url: `/bn/category/${BN_CATEGORY}`, color: null };

export const card: ArticleCard = {
    id: 7,
    locale: 'bn',
    title: 'ঢাকায় টানা বৃষ্টিতে জলাবদ্ধতা',
    slug: BN_SLUG,
    url: `/bn/article/${BN_SLUG}`,
    kicker: null,
    summary: 'টানা বৃষ্টিতে রাজধানীর বিভিন্ন এলাকায় পানি জমেছে।',
    published_at: '2026-12-19T09:00:00+06:00',
    reading_time: 3,
    is_breaking: true,
    is_featured: true,
    has_video: false,
    category,
    image,
};

function seo(path: string, title: string, overrides: Partial<Seo> = {}): Seo {
    return {
        title: `${title} | নিউজ পোর্টাল`,
        description: card.summary,
        canonical: SITE + encodeURI(path),
        robots: 'index, follow, max-image-preview:large',
        hreflang: [
            { hreflang: 'bn-BD', href: SITE + encodeURI(path) },
            { hreflang: 'x-default', href: SITE + encodeURI(path) },
        ],
        og: {
            type: 'website',
            site_name: 'নিউজ পোর্টাল',
            title,
            description: card.summary,
            url: SITE + encodeURI(path),
            locale: 'bn_BD',
            locale_alternate: ['en_US'],
            image: { url: image.og, width: 1200, height: 630, alt: image.alt },
        },
        twitter: { card: 'summary_large_image', site: null },
        article: null,
        ...overrides,
    };
}

const article: Article = {
    ...card,
    body: '<p>সকাল থেকে বৃষ্টি হচ্ছে।</p><h2>যান চলাচল ব্যাহত</h2><p>অফিসগামীরা বিপাকে পড়েছেন।</p>',
    status: 'published',
    updated_at: '2026-12-19T09:05:00+06:00',
    available_locales: ['bn', 'en'],
    alternates: { bn: `/bn/article/${BN_SLUG}`, en: `/en/article/${EN_SLUG}` },
    author: {
        id: 3,
        name: 'রহিম উদ্দিন',
        slug: 'রহিম-উদ্দিন',
        url: '/bn/author/রহিম-উদ্দিন',
        designation: 'নিজস্ব প্রতিবেদক',
        photo: null,
    },
    video: null,
    tags: [{ id: 2, name: 'আবহাওয়া', slug: 'আবহাওয়া', url: '/bn/tag/আবহাওয়া' }],
};

const articleSeo = seo(`/bn/article/${BN_SLUG}`, card.title, {
    og: { ...seo('', '').og, type: 'article', title: card.title, url: SITE + encodeURI(`/bn/article/${BN_SLUG}`) },
    hreflang: [
        { hreflang: 'bn-BD', href: SITE + encodeURI(`/bn/article/${BN_SLUG}`) },
        { hreflang: 'en-US', href: `${SITE}/en/article/${EN_SLUG}` },
        { hreflang: 'x-default', href: SITE + encodeURI(`/bn/article/${BN_SLUG}`) },
    ],
    article: {
        published_time: card.published_at,
        modified_time: article.updated_at,
        section: 'জাতীয়',
        tags: ['আবহাওয়া'],
        author: 'রহিম উদ্দিন',
        author_url: SITE + encodeURI('/bn/author/রহিম-উদ্দিন'),
    },
});

const categories: CategoryNode[] = [
    { ...category, parent_id: null, description: null, show_in_menu: true, children: [] },
];

const home: HomeResponse = {
    data: { breaking: [card], featured: [card], latest: [], popular: [card], sections: [], banners: {} },
    meta: { locale: 'bn', seo: seo('/bn', 'নিউজ পোর্টাল') },
};

const pagination = { current_page: 1, last_page: 1, per_page: 12, total: 1 };

const categoryPage: CategoryResponse = {
    data: { ...category, parent_id: null, description: 'দেশের খবর', show_in_menu: true, children: [], alternates: { bn: category.url } },
    articles: { data: [card], pagination },
    meta: {
        locale: 'bn',
        breadcrumbs: [
            { name: 'প্রচ্ছদ', url: '/bn' },
            { name: 'জাতীয়', url: category.url },
        ],
        seo: seo(category.url, 'জাতীয়'),
    },
};

export const site: SiteSettings = {
    contact: { email: 'news@news.test', phone: '+880 2 5555 0000', hours: 'Sat–Thu, 9am–6pm', chat_url: 'https://wa.me/8801000000000' },
    social: {
        facebook: 'https://www.facebook.com/newsportal',
        x: null,
        youtube: 'https://www.youtube.com/@newsportal',
        instagram: null,
        linkedin: null,
        facebook_page_embed: true,
    },
    analytics: { ga4_id: 'G-TEST1234', gtm_id: null },
    consent: { required: true },
    adsense: {
        enabled: true,
        publisher_id: 'ca-pub-1234567890123456',
        auto_ads: true,
        page_types: ['home', 'article'],
        slots: {},
    },
};

function routes(path: string, query: URLSearchParams): unknown {
    const locale = query.get('locale') ?? 'bn';

    switch (path) {
        case '/categories':
            return { data: categories, meta: { locale } };
        case '/home':
            return locale === 'en'
                ? { ...home, data: { ...home.data, breaking: [], featured: [], popular: [] }, meta: { locale, seo: seo('/en', 'News Portal') } }
                : home;
        case `/articles/${BN_SLUG}`:
            return {
                data: article,
                related: [],
                meta: { locale, breadcrumbs: categoryPage.meta.breadcrumbs, seo: articleSeo },
            } satisfies ArticleResponse;
        case '/preview/secret-token':
            return {
                data: { ...article, status: 'draft' },
                related: [],
                meta: { locale, breadcrumbs: [], seo: { ...articleSeo, robots: 'noindex, nofollow' }, preview: true },
            } satisfies ArticleResponse;
        case `/categories/${BN_CATEGORY}`:
            return categoryPage;
        case '/search':
            return {
                data: [card],
                meta: { locale, query: query.get('q') ?? '', pagination, seo: seo('/bn/search', 'অনুসন্ধান') },
            } satisfies SearchResponse;
        case '/galleries':
            return { data: [], meta: { locale, type: null, pagination: { ...pagination, total: 0 } } } satisfies GalleriesResponse;
        case '/site':
            return { data: site } satisfies SiteResponse;
        case '/sitemap':
            return { data: { article_files: 1 } };
        case '/sitemap/pages':
            return { data: [{ path: '/bn', lastmod: null, alternates: { bn: '/bn', en: '/en' } }] };
        case '/sitemap/articles':
            return query.get('page') === '1'
                ? { data: [{ path: card.url, lastmod: article.updated_at, alternates: article.alternates }] }
                : { data: [] };
        case '/sitemap/news':
            return { data: [{ path: card.url, language: 'bn', title: 'ঝড় & বৃষ্টি <সতর্কতা>', published_at: card.published_at }] };
        default:
            return undefined;
    }
}

/**
 * Stand-in for the Laravel public API (/api/v1) used by the SSR tests.
 */
export async function startMockApi(): Promise<{ server: Server; base: string; requests: { path: string; headers: IncomingHttpHeaders }[] }> {
    const requests: { path: string; headers: IncomingHttpHeaders }[] = [];

    const server = createServer((request, response) => {
        const url = new URL(request.url ?? '/', 'http://localhost');
        const path = decodeURIComponent(url.pathname.replace(/^\/api\/v1/, ''));
        requests.push({ path, headers: request.headers });

        const body = request.method === 'GET' ? routes(path, url.searchParams) : undefined;

        response.setHeader('Content-Type', 'application/json; charset=utf-8');
        response.statusCode = body === undefined ? 404 : 200;
        response.end(JSON.stringify(body ?? { message: 'Not Found' }));
    });

    await new Promise<void>((resolve) => server.listen(0, '127.0.0.1', resolve));
    const { port } = server.address() as AddressInfo;

    return { server, base: `http://127.0.0.1:${port}/api/v1`, requests };
}
