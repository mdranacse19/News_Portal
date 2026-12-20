/**
 * AdSense asks every site to publish an ads.txt naming its publisher ID. It
 * is built from Site Settings → AdSense, so nobody has to upload a file.
 */
export default defineEventHandler(async (event) => {
    const publisher = await fetchApi<{ data: { adsense?: { publisher_id?: string | null } } }>('/site')
        .then((site) => site.data.adsense?.publisher_id ?? null)
        .catch(() => null);

    setResponseHeader(event, 'Content-Type', 'text/plain; charset=utf-8');
    setResponseHeader(event, 'Cache-Control', 'public, max-age=3600');

    const id = publisher?.replace(/^ca-/, '');

    return id ? `google.com, ${id}, DIRECT, f08c47fec0942fa0\n` : '# No ad networks configured.\n';
});
