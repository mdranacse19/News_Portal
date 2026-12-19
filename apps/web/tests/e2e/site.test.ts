import { $fetch, fetch, setup, url } from '@nuxt/test-utils/e2e';
import { afterAll, describe, expect, it } from 'vitest';
import { BN_CATEGORY, BN_SLUG, EN_SLUG, SITE, startMockApi } from '../fixtures/api';

const api = await startMockApi();

function jsonLd(html: string): Record<string, unknown>[] {
    return [...html.matchAll(/<script type="application\/ld\+json"[^>]*>(.*?)<\/script>/gs)].flatMap((match) =>
        [JSON.parse(match[1]!)].flat(),
    );
}

describe('public site (SSR against the API)', async () => {
    await setup({
        server: true,
        browser: false,
        env: {
            NUXT_PUBLIC_API_BASE: api.base,
            NUXT_PUBLIC_SITE_URL: SITE,
            NUXT_API_SERVER_KEY: 'ssr-key',
        },
    });

    afterAll(() => {
        api.server.close();
    });

    it('serves Bengali at the root without a language prefix', async () => {
        const response = await fetch('/', { redirect: 'manual' });

        expect(response.status).toBe(200);
    });

    it('permanently redirects old prefixed Bengali links to the unprefixed address', async () => {
        // Node's own fetch, so the redirect is observed instead of followed.
        const home = await globalThis.fetch(url('/bn'), { redirect: 'manual' });
        const article = await globalThis.fetch(url(`/bn/article/${encodeURIComponent(BN_SLUG)}`), { redirect: 'manual' });

        expect(home.status).toBe(301);
        expect(home.headers.get('location')).toBe('/');
        expect(article.status).toBe(301);
        expect(decodeURIComponent(article.headers.get('location') ?? '')).toBe(`/article/${BN_SLUG}`);
    });

    it('sends security headers on every page', async () => {
        const response = await fetch('/');
        const csp = response.headers.get('content-security-policy') ?? '';

        expect(response.headers.get('x-content-type-options')).toBe('nosniff');
        expect(response.headers.get('x-frame-options')).toBe('SAMEORIGIN');
        expect(response.headers.get('referrer-policy')).toBe('strict-origin-when-cross-origin');
        expect(response.headers.get('strict-transport-security')).toContain('max-age=31536000');
        expect(csp).toContain("frame-ancestors 'self'");
        expect(csp).toContain("object-src 'none'");
        expect(csp).toContain('upgrade-insecure-requests');
    });

    it('renders the Bengali homepage with the lead story, breaking strip and API SEO', async () => {
        const html = await $fetch<string>('/');

        expect(html).toContain('lang="bn-BD"');
        expect(html).toContain('নিউজ পোর্টাল');
        expect(html).toContain('data-test="breaking"');
        expect(html).toContain('data-test="lead"');
        expect(html).toContain('ঢাকায় টানা বৃষ্টিতে জলাবদ্ধতা');
        expect(html).toContain('fetchpriority="high"');
        expect(html).toContain(`<link rel="canonical" href="${SITE}/"`);
        expect(html).toContain('href="/en"');
        expect(jsonLd(html).map((item) => item['@type'])).toEqual(
            expect.arrayContaining(['WebSite', 'NewsMediaOrganization']),
        );
    });

    it('sends the server key to the API during SSR', () => {
        const home = api.requests.find((request) => request.path === '/home');

        expect(home?.headers['x-server-key']).toBe('ssr-key');
    });

    it('renders the English edition', async () => {
        const html = await $fetch<string>('/en');

        expect(html).toContain('lang="en-US"');
        expect(html).toContain('News Portal');
        expect(html).toContain('data-test="empty"');
    });

    it('renders an article with byline, body, share links and structured data', async () => {
        const html = await $fetch<string>(`/article/${encodeURIComponent(BN_SLUG)}`);
        const canonical = SITE + encodeURI(`/article/${BN_SLUG}`);

        expect(html).toMatch(/<h1[^>]*data-test="headline"[^>]*>ঢাকায় টানা বৃষ্টিতে জলাবদ্ধতা<\/h1>/);
        expect(html).toContain('রহিম উদ্দিন');
        expect(html).toContain('<h2>যান চলাচল ব্যাহত</h2>');
        expect(html).toContain('property="og:type" content="article"');
        expect(html).toContain('property="og:image" content="https://cdn.test/rain-og.webp"');
        expect(html).toContain(`hreflang="en-US" href="${SITE}/en/article/${EN_SLUG}"`);
        expect(html).toContain(`href="https://www.facebook.com/sharer/sharer.php?u=${encodeURIComponent(canonical)}"`);
        expect(html).toContain('https://wa.me/?text=');

        // The server cannot know the translated slug for the switcher; it links to the other edition's homepage until the page mounts.
        expect(html).toContain('data-test="locale-switch"');

        const article = jsonLd(html).find((item) => item['@type'] === 'NewsArticle');
        const crumbs = jsonLd(html).find((item) => item['@type'] === 'BreadcrumbList');

        expect(article).toMatchObject({
            headline: 'ঢাকায় টানা বৃষ্টিতে জলাবদ্ধতা',
            datePublished: '2026-12-19T09:00:00+06:00',
            author: { '@type': 'Person', name: 'রহিম উদ্দিন' },
            inLanguage: 'bn-BD',
        });
        expect(crumbs).toMatchObject({ itemListElement: [{ position: 1 }, { position: 2 }] });
    });

    it('answers a missing article with a real 404 page', async () => {
        const response = await fetch('/article/missing-story', { headers: { Accept: 'text/html' } });
        const html = await response.text();

        expect(response.status).toBe(404);
        expect(html).toContain('data-test="error-page"');
        expect(html).toContain('পাতাটি পাওয়া যায়নি');
    });

    it('keeps editor previews out of search engines', async () => {
        const html = await $fetch<string>('/preview/secret-token');

        expect(html).toContain('data-test="preview-banner"');
        expect(html).toContain('name="robots" content="noindex, nofollow"');
    });

    it('renders a category hub with breadcrumbs', async () => {
        const html = await $fetch<string>(`/category/${encodeURIComponent(BN_CATEGORY)}`);

        expect(html).toMatch(/data-test="page-title"[^>]*>জাতীয়</);
        expect(html).toContain('দেশের খবর');
        expect(html).toContain('aria-label="Breadcrumb"');
    });

    it('renders search results without indexing them', async () => {
        const html = await $fetch<string>(`/search?q=${encodeURIComponent('বৃষ্টি')}`);

        expect(html).toContain('data-test="search-summary"');
        expect(html).toContain('১টি ফলাফল');
        expect(html).toContain('name="robots" content="noindex, follow"');
    });

    it('renders the contact form with a honeypot', async () => {
        const html = await $fetch<string>('/en/contact');

        expect(html).toContain('data-test="contact-form"');
        expect(html).toContain('name="website"');
    });

    it('lists the support channels configured in the admin', async () => {
        const html = await $fetch<string>('/en/contact');

        expect(html).toContain('data-test="contact-channels"');
        expect(html).toContain('href="https://wa.me/8801000000000"');
        expect(html).toContain('Sat–Thu, 9am–6pm');
    });

    it('serves robots.txt pointing at the sitemap', async () => {
        const text = await $fetch<string>('/robots.txt');

        expect(text).toContain('Disallow: /preview/');
        expect(text).toContain(`Sitemap: ${SITE}/sitemap.xml`);
    });

    it('serves the sitemap index and per-file sitemaps with hreflang alternates', async () => {
        const index = await $fetch<string>('/sitemap.xml');

        expect(index).toContain(`<loc>${SITE}/sitemaps/pages.xml</loc>`);
        expect(index).toContain(`<loc>${SITE}/sitemaps/news.xml</loc>`);
        expect(index).toContain(`<loc>${SITE}/sitemaps/articles-1.xml</loc>`);

        const articles = await $fetch<string>('/sitemaps/articles-1.xml');

        expect(articles).toContain(`<loc>${SITE}${encodeURI(`/article/${BN_SLUG}`)}</loc>`);
        expect(articles).toContain(`hreflang="en-US" href="${SITE}/en/article/${EN_SLUG}"`);
        expect(articles).toContain('hreflang="x-default"');

        const news = await $fetch<string>('/sitemaps/news.xml');

        expect(news).toContain('<news:title>ঝড় &amp; বৃষ্টি &lt;সতর্কতা&gt;</news:title>');
        expect(news).toContain('<news:language>bn</news:language>');

        const missing = await fetch('/sitemaps/articles-99.xml');

        expect(missing.status).toBe(404);
    });

    it('renders the same HTML for every visitor, whatever their consent cookie says', async () => {
        const anonymous = await $fetch<string>('/');
        const granted = await $fetch<string>('/', { headers: { cookie: 'np_consent=granted' } });
        const declined = await $fetch<string>('/', { headers: { cookie: 'np_consent=denied' } });
        // The render timestamp in the payload is the only per-request value.
        const stable = (html: string) => html.replace(/\b17\d{11}\b/g, 'NOW');

        expect(stable(granted)).toBe(stable(anonymous));
        expect(stable(declined)).toBe(stable(anonymous));
    });

    it('keeps Google scripts and the Facebook widget out of the server HTML until the browser consents', async () => {
        const html = await $fetch<string>('/', { headers: { cookie: 'np_consent=granted' } });

        expect(html).not.toContain('googletagmanager.com');
        expect(html).not.toContain('adsbygoogle.js');
        expect(html).not.toContain('facebook.com/plugins/page.php');
        expect(html).not.toContain('data-test="consent-banner"');
        expect(html).toContain('data-test="facebook-page"');
    });

    it('server-renders nothing a Transition with `appear` would choke on while hydrating', async () => {
        for (const path of ['/', '/en/contact']) {
            const html = await $fetch<string>(path);

            expect(html).not.toContain('<template><!----></template>');
        }
    });

    it('never lets a shared cache keep search results or missing pages', async () => {
        const search = await fetch('/search?q=flood');
        const missing = await fetch('/article/does-not-exist');

        expect(search.headers.get('cache-control')).toBe('private, no-cache');
        expect(missing.status).toBe(404);
        expect(missing.headers.get('cache-control')).toBe('no-cache');
    });

    it('renders ad placements and footer social links from site settings', async () => {
        const home = await $fetch<string>('/');

        for (const placement of ['header', 'home_top', 'sidebar_top', 'home_middle', 'home_bottom', 'footer']) {
            expect(home).toContain(`data-placement="${placement}"`);
        }

        expect(home).toContain('href="https://www.youtube.com/@newsportal"');
        expect(home).toContain('href="mailto:news@news.test"');

        const article = await $fetch<string>(`/article/${encodeURIComponent(BN_SLUG)}`);

        expect(article).toContain('data-placement="article_top"');
        expect(article).toContain('data-placement="article_bottom"');

        const preview = await $fetch<string>('/preview/secret-token');

        expect(preview).not.toContain('data-placement="article_top"');
    });
});
