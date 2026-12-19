export default defineEventHandler(async (event) => {
    const { data } = await fetchApi<{ data: { article_files: number } }>('/sitemap');
    const articleFiles = Array.from({ length: Math.max(1, data.article_files) }, (_, index) => `articles-${index + 1}.xml`);

    return sendXml(event, sitemapIndex(['pages.xml', 'news.xml', ...articleFiles]));
});
