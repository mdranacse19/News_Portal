/**
 * Drops every cached page (route rules `swr`) so the next visit renders fresh
 * content. Laravel calls this after content changes; it authenticates with the
 * same X-Server-Key the site uses towards the API.
 */
export default defineEventHandler(async (event) => {
    const key = useRuntimeConfig(event).apiServerKey;

    if (!key || getHeader(event, 'x-server-key') !== key) {
        throw createError({ statusCode: 403, statusMessage: 'Forbidden' });
    }

    const storage = useStorage();
    const keys = await storage.getKeys('cache:nitro:routes');

    await Promise.all(keys.map((item) => storage.removeItem(item)));

    return { purged: keys.length };
});
