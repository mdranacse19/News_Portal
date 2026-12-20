import type { H3Event } from 'h3';

export interface SitemapEntry {
    path: string;
    lastmod: string | null;
    alternates: Record<string, string>;
}

export interface NewsEntry {
    path: string;
    language: string;
    title: string;
    published_at: string | null;
}

/**
 * GET from the Laravel public API on the server (internal base URL + server key).
 */
export function fetchApi<T>(path: string, query: Record<string, string | number> = {}): Promise<T> {
    const config = useRuntimeConfig();

    return $fetch<T>(path, {
        baseURL: config.apiBaseServer || config.public.apiBase,
        query,
        headers: config.apiServerKey ? { 'X-Server-Key': config.apiServerKey } : {},
        timeout: 15_000,
    });
}

export function siteUrl(): string {
    return useRuntimeConfig().public.siteUrl.replace(/\/$/, '');
}

/** Absolute URL with each path segment percent-encoded (Bengali slugs). */
export function absoluteUrl(path: string): string {
    return (
        siteUrl() +
        path
            .split('/')
            .map((segment) => encodeURIComponent(decodeURIComponent(segment)))
            .join('/')
    );
}

export function escapeXml(value: string): string {
    return value
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&apos;');
}

export function urlset(entries: SitemapEntry[]): string {
    const hreflang = Object.fromEntries(siteLanguages().map((language) => [language.code, language.language]));
    const fallback = defaultLocaleCode();
    const urls = entries.map((entry) => {
        const alternates = Object.entries(entry.alternates);
        const links = alternates.length > 1
            ? [
                  ...alternates.map(
                      ([locale, path]) =>
                          `<xhtml:link rel="alternate" hreflang="${hreflang[locale] ?? locale}" href="${escapeXml(absoluteUrl(path))}"/>`,
                  ),
                  `<xhtml:link rel="alternate" hreflang="x-default" href="${escapeXml(absoluteUrl(entry.alternates[fallback] ?? alternates[0]![1]))}"/>`,
              ]
            : [];

        return [
            '<url>',
            `<loc>${escapeXml(absoluteUrl(entry.path))}</loc>`,
            entry.lastmod ? `<lastmod>${escapeXml(entry.lastmod)}</lastmod>` : '',
            ...links,
            '</url>',
        ].join('');
    });

    return xml(
        `<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">${urls.join('')}</urlset>`,
    );
}

export function newsUrlset(entries: NewsEntry[], publication: string): string {
    const urls = entries.map((entry) =>
        [
            '<url>',
            `<loc>${escapeXml(absoluteUrl(entry.path))}</loc>`,
            '<news:news>',
            `<news:publication><news:name>${escapeXml(publication)}</news:name><news:language>${escapeXml(entry.language)}</news:language></news:publication>`,
            entry.published_at ? `<news:publication_date>${escapeXml(entry.published_at)}</news:publication_date>` : '',
            `<news:title>${escapeXml(entry.title)}</news:title>`,
            '</news:news>',
            '</url>',
        ].join(''),
    );

    return xml(
        `<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:news="http://www.google.com/schemas/sitemap-news/0.9">${urls.join('')}</urlset>`,
    );
}

export function sitemapIndex(files: string[]): string {
    const items = files.map((file) => `<sitemap><loc>${escapeXml(`${siteUrl()}/sitemaps/${file}`)}</loc></sitemap>`);

    return xml(`<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">${items.join('')}</sitemapindex>`);
}

function xml(body: string): string {
    return `<?xml version="1.0" encoding="UTF-8"?>\n${body}`;
}

export function sendXml(event: H3Event, body: string): string {
    setResponseHeader(event, 'Content-Type', 'application/xml; charset=utf-8');
    setResponseHeader(event, 'Cache-Control', 'public, max-age=300, s-maxage=600');

    return body;
}
