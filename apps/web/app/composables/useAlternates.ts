/**
 * Paths of the current page in each locale, so the language switch lands on the
 * same story (slugs differ per language). Pages without alternates fall back to
 * i18n's path switching.
 */
export function useAlternates() {
    return useState<Record<string, string> | null>('page-alternates', () => null);
}

function normalizePath(path: string): string {
    try {
        return decodeURI(path).replace(/\/+$/, '') || '/';
    } catch {
        return path;
    }
}

/**
 * The API also answers for a slug the item used to have; send the visitor (and
 * search engines, with a 301) on to the current address.
 */
export async function redirectIfMoved(alternates: Record<string, string> | null | undefined): Promise<void> {
    const { locale } = useNuxtApp().$i18n;
    const route = useRoute();
    const current = alternates?.[locale.value];

    if (!current || normalizePath(current) === normalizePath(route.path)) {
        return;
    }

    await navigateTo({ path: current, query: route.query }, { redirectCode: 301, replace: true });
}

export function setAlternates(alternates: MaybeRefOrGetter<Record<string, string> | null | undefined>): void {
    const state = useAlternates();

    watch(
        () => toValue(alternates),
        (value) => {
            state.value = value ?? null;
        },
        { immediate: true },
    );
}
