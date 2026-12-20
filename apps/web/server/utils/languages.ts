import { defaultLanguage, type SiteLanguage } from '../../i18n/languages';

/** Public languages baked in at build time (Administration → Languages). */
export function siteLanguages(): SiteLanguage[] {
    return useRuntimeConfig().public.languages as SiteLanguage[];
}

/** Code of the language served without a URL prefix. */
export function defaultLocaleCode(): string {
    return defaultLanguage(siteLanguages()).code;
}
