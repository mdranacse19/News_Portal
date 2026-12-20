/**
 * Public languages, as served by `GET /api/v1/locales` (Administration →
 * Languages). Read once at build time by `i18n/module.ts`; the list
 * below is used when the API cannot be reached.
 */
export interface SiteLanguage {
    code: string;
    /** Native name, e.g. "বাংলা". */
    name: string;
    english_name: string;
    /** BCP 47 tag, e.g. "bn-BD". */
    language: string;
    dir: 'ltr' | 'rtl';
    script: string | null;
    /** Font family group: latin, bengali, arabic, devanagari, urdu, cjk or system. */
    font_stack: string | null;
    number_system: string | null;
    /** Languages tried, in order, when a text is missing. */
    fallbacks: string[];
    is_default: boolean;
}

export const STATIC_LANGUAGES: SiteLanguage[] = [
    {
        code: 'bn',
        name: 'বাংলা',
        english_name: 'Bengali',
        language: 'bn-BD',
        dir: 'ltr',
        script: 'Beng',
        font_stack: 'bengali',
        number_system: 'beng',
        fallbacks: [],
        is_default: true,
    },
    {
        code: 'en',
        name: 'English',
        english_name: 'English',
        language: 'en-US',
        dir: 'ltr',
        script: 'Latn',
        font_stack: 'latin',
        number_system: null,
        fallbacks: ['bn'],
        is_default: false,
    },
];

export function defaultLanguage(languages: SiteLanguage[]): SiteLanguage {
    return languages.find((language) => language.is_default) ?? languages[0] ?? STATIC_LANGUAGES[0]!;
}

/** Keeps well-formed entries only, so a bad API response cannot break the build. */
export function normalizeLanguages(input: unknown): SiteLanguage[] | null {
    if (!Array.isArray(input)) {
        return null;
    }

    const languages = input.filter(
        (item): item is SiteLanguage =>
            typeof item === 'object' &&
            item !== null &&
            typeof item.code === 'string' &&
            /^[a-z]{2,3}(-[a-z0-9]{2,4})?$/.test(item.code) &&
            typeof item.name === 'string' &&
            typeof item.language === 'string',
    );

    if (languages.length === 0) {
        return null;
    }

    const codes = new Set(languages.map((language) => language.code));
    const fallbackDefault = languages.some((language) => language.is_default) ? null : languages[0]!.code;

    return languages.map((language) => ({
        code: language.code,
        name: language.name,
        english_name: typeof language.english_name === 'string' ? language.english_name : language.name,
        language: language.language,
        dir: language.dir === 'rtl' ? 'rtl' : 'ltr',
        script: language.script ?? null,
        font_stack: language.font_stack ?? null,
        number_system: language.number_system ?? null,
        fallbacks: Array.isArray(language.fallbacks)
            ? language.fallbacks.filter((code) => codes.has(code) && code !== language.code)
            : [],
        is_default: language.is_default === true || language.code === fallbackDefault,
    }));
}
