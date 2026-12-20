import { existsSync } from 'node:fs';
import { resolve } from 'node:path';
import { defineNuxtModule, useLogger } from 'nuxt/kit';
import { defaultLanguage, normalizeLanguages, STATIC_LANGUAGES, type SiteLanguage } from './languages';

/**
 * Builds the public language list from Administration → Languages.
 *
 * Locale routes are generated at build time, so the API is asked once here;
 * the result configures @nuxtjs/i18n, prefixes the cache route rules for each
 * non-default language, and is exposed as `runtimeConfig.public.languages`.
 * Set NUXT_LANGUAGES_SOURCE=static to build offline with the bundled list.
 * Must be listed before '@nuxtjs/i18n' in `modules`.
 */
export default defineNuxtModule({
    meta: { name: 'news-languages' },
    async setup(_options, nuxt) {
        const logger = useLogger('languages');
        const apiBase =
            process.env.NUXT_API_BASE_SERVER ||
            process.env.NUXT_PUBLIC_API_BASE ||
            String(nuxt.options.runtimeConfig.public.apiBase ?? '');

        let languages: SiteLanguage[] | null = null;

        if (process.env.NUXT_LANGUAGES_SOURCE !== 'static' && apiBase) {
            try {
                const response = await fetch(`${apiBase.replace(/\/$/, '')}/locales`, {
                    headers: { Accept: 'application/json' },
                    signal: AbortSignal.timeout(5000),
                });
                const body = response.ok ? ((await response.json()) as { data?: unknown }) : null;
                languages = normalizeLanguages(body?.data);
            } catch {
                languages = null;
            }

            if (!languages) {
                logger.warn(`Could not read ${apiBase}/locales; using the bundled language list.`);
            }
        }

        languages ??= STATIC_LANGUAGES;

        const fallback = defaultLanguage(languages);
        const localesDir = resolve(nuxt.options.rootDir, 'i18n/locales');

        nuxt.options.i18n = {
            ...nuxt.options.i18n,
            defaultLocale: fallback.code,
            locales: languages.map((language) => ({
                code: language.code,
                language: language.language,
                name: language.name,
                dir: language.dir,
                // Languages without a bundled file start from the fallback's text
                // and are completed in Administration → Languages → Interface text.
                ...(existsSync(resolve(localesDir, `${language.code}.json`)) ? { file: `${language.code}.json` } : {}),
            })),
        };

        nuxt.options.runtimeConfig.public.languages = languages as unknown as typeof nuxt.options.runtimeConfig.public.languages;

        const rules = { ...nuxt.options.routeRules };

        for (const language of languages) {
            if (language.code === fallback.code) {
                continue;
            }

            for (const [path, rule] of Object.entries(rules)) {
                nuxt.options.routeRules[path === '/' ? `/${language.code}` : `/${language.code}${path}`] ??= rule;
            }
        }

        logger.info(`Public languages: ${languages.map((language) => language.code).join(', ')} (default ${fallback.code})`);
    },
});
