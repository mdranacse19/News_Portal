/**
 * `$api`: $fetch bound to the Laravel public API.
 *
 * During SSR it may use an internal URL and identifies itself with the server
 * key, so the whole site is not rate limited as one IP.
 */
export default defineNuxtPlugin(() => {
    const config = useRuntimeConfig();
    const headers: Record<string, string> = { Accept: 'application/json' };

    if (import.meta.server && config.apiServerKey) {
        headers['X-Server-Key'] = config.apiServerKey;
    }

    const api = $fetch.create({
        baseURL: import.meta.server
            ? config.apiBaseServer || config.public.apiBase
            : config.public.apiBase,
        headers,
        timeout: 10_000,
        retry: import.meta.server ? 1 : 0,
    });

    return { provide: { api } };
});
