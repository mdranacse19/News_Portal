import type { NuxtError } from '#app';

/**
 * useAsyncData around the public API. The current locale is always sent and is
 * part of the cache key, so switching language refetches.
 */
export function useApiData<T>(
    key: () => string,
    path: () => string,
    query: () => Record<string, string | number | undefined> = () => ({}),
) {
    const { locale } = useI18n();
    const { $api } = useNuxtApp();

    return useAsyncData<T>(
        () => `${key()}:${locale.value}:${JSON.stringify(query())}`,
        () =>
            $api<T>(path(), {
                query: { locale: locale.value, ...query() },
            }),
    );
}

/**
 * Turn a failed API call into the page's own error (404 stays 404 for crawlers).
 */
export function throwIfFailed(error: Ref<NuxtError | null | undefined>): void {
    if (!error.value) {
        return;
    }

    throw createError({
        statusCode: error.value.statusCode || 500,
        statusMessage: error.value.statusMessage,
        fatal: true,
    });
}
