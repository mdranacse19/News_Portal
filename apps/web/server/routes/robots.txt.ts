/**
 * Crawl rules. Non-production deployments (NUXT_PUBLIC_INDEXABLE=false) are
 * closed to crawlers entirely.
 */
export default defineEventHandler((event) => {
    const config = useRuntimeConfig();
    const lines = config.public.indexable
        ? [
              'User-agent: *',
              'Allow: /',
              'Disallow: /bn/preview/',
              'Disallow: /en/preview/',
              'Disallow: /bn/search',
              'Disallow: /en/search',
              '',
              `Sitemap: ${siteUrl()}/sitemap.xml`,
          ]
        : ['User-agent: *', 'Disallow: /'];

    setResponseHeader(event, 'Content-Type', 'text/plain; charset=utf-8');
    setResponseHeader(event, 'Cache-Control', 'public, max-age=3600');

    return `${lines.join('\n')}\n`;
});
