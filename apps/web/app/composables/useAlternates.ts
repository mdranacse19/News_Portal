/**
 * Paths of the current page in each locale, so the language switch lands on the
 * same story (slugs differ per language). Pages without alternates fall back to
 * i18n's path switching.
 */
export function useAlternates() {
    return useState<Record<string, string> | null>('page-alternates', () => null);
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
