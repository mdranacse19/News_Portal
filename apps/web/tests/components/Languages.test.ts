import { describe, expect, it } from 'vitest';
import { defaultLanguage, normalizeLanguages, STATIC_LANGUAGES } from '~~/i18n/languages';

describe('normalizeLanguages', () => {
    it('rejects responses that are not a usable language list', () => {
        expect(normalizeLanguages(null)).toBeNull();
        expect(normalizeLanguages([])).toBeNull();
        expect(normalizeLanguages([{ code: 'Not A Code', name: 'x', language: 'x' }])).toBeNull();
    });

    it('keeps valid languages, direction and known fallbacks only', () => {
        const languages = normalizeLanguages([
            { code: 'bn', name: 'বাংলা', language: 'bn-BD', dir: 'ltr', fallbacks: [], is_default: true },
            { code: 'ar', name: 'العربية', language: 'ar-SA', dir: 'rtl', fallbacks: ['en', 'bn'] },
        ]);

        expect(languages?.map((language) => language.code)).toEqual(['bn', 'ar']);
        expect(languages?.[1]?.dir).toBe('rtl');
        expect(languages?.[1]?.fallbacks).toEqual(['bn']);
        expect(defaultLanguage(languages!).code).toBe('bn');
    });

    it('treats the first language as the default when none is marked', () => {
        const languages = normalizeLanguages([{ code: 'en', name: 'English', language: 'en-US' }]);

        expect(languages?.[0]?.is_default).toBe(true);
        expect(defaultLanguage(STATIC_LANGUAGES).code).toBe('bn');
    });
});
