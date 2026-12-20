import { defaultLanguage, type SiteLanguage } from '~~/i18n/languages';

/** Public languages from Administration → Languages, fixed at build time. */
export function useLanguages(): SiteLanguage[] {
    return useRuntimeConfig().public.languages as SiteLanguage[];
}

/**
 * The reader's current language, plus `localized()` to pick a per-language
 * value (menu labels, site name) following that language's fallback chain.
 */
export function useCurrentLanguage() {
    const { locale } = useI18n();
    const languages = useLanguages();

    const current = computed<SiteLanguage>(
        () => languages.find((language) => language.code === locale.value) ?? defaultLanguage(languages),
    );

    function localized(values: Record<string, string | null | undefined> | null | undefined): string {
        if (!values) {
            return '';
        }

        for (const code of [current.value.code, ...current.value.fallbacks]) {
            if (values[code]) {
                return values[code];
            }
        }

        return Object.values(values).find((value): value is string => !!value) ?? '';
    }

    return { current, localized };
}
