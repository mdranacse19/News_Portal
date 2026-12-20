import { defaultLanguage } from '~~/i18n/languages';

/**
 * Missing interface text falls back along each language's chain from
 * Administration → Languages (e.g. Arabic → English → Bengali).
 */
export default defineNuxtPlugin((nuxtApp) => {
    const languages = useLanguages();

    type Fallbacks = typeof nuxtApp.$i18n.fallbackLocale.value;

    // Codes come from the API at build time, so they are wider than the generated locale union.
    nuxtApp.$i18n.fallbackLocale.value = {
        ...Object.fromEntries(languages.map((language) => [language.code, language.fallbacks])),
        default: [defaultLanguage(languages).code],
    } as Fallbacks;
});
