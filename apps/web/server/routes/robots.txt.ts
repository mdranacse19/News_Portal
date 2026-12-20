/**
 * Crawl rules. Non-production deployments (NUXT_PUBLIC_INDEXABLE=false) are
 * closed to crawlers entirely.
 */
export default defineEventHandler((event) => {
    const config = useRuntimeConfig();
    const prefixes = ['', ...siteLanguages().filter((language) => language.code !== defaultLocaleCode()).map((language) => `/${language.code}`)];
    const lines = config.public.indexable
        ? [
              'User-agent: *',
              'Allow: /',
              ...prefixes.flatMap((prefix) => [`Disallow: ${prefix}/preview/`, `Disallow: ${prefix}/search`]),
              '',
              `Sitemap: ${siteUrl()}/sitemap.xml`,
          ]
        : ['User-agent: *', 'Disallow: /'];

    setResponseHeader(event, 'Content-Type', 'text/plain; charset=utf-8');
    setResponseHeader(event, 'Cache-Control', 'public, max-age=3600');

    return `${lines.join('\n')}\n`;
});
