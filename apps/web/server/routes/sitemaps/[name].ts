/**
 * /sitemaps/pages.xml, /sitemaps/news.xml (Google News) and /sitemaps/articles-N.xml.
 */
export default defineEventHandler(async (event) => {
    const name = getRouterParam(event, 'name') ?? '';

    if (name === 'pages.xml') {
        const { data } = await fetchApi<{ data: SitemapEntry[] }>('/sitemap/pages');

        return sendXml(event, urlset(data));
    }

    if (name === 'news.xml') {
        const { data } = await fetchApi<{ data: NewsEntry[] }>('/sitemap/news');

        return sendXml(event, newsUrlset(data, useRuntimeConfig().public.siteName));
    }

    const match = /^articles-(\d{1,4})\.xml$/.exec(name);

    if (match) {
        const page = Number(match[1]);

        if (page >= 1) {
            const { data } = await fetchApi<{ data: SitemapEntry[] }>('/sitemap/articles', { page });

            if (data.length || page === 1) {
                return sendXml(event, urlset(data));
            }
        }
    }

    throw createError({ statusCode: 404, statusMessage: 'Sitemap not found' });
});
