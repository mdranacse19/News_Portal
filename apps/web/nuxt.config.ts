import tailwindcss from '@tailwindcss/vite';

const FONT_CSS =
    'https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&family=Source+Serif+4:opsz,wght@8..60,500;8..60,700&family=Inter:wght@400;500;600;700&display=swap';

export default defineNuxtConfig({
    compatibilityDate: '2026-12-01',
    devtools: { enabled: true },

    modules: ['@nuxtjs/i18n', '@nuxt/image', '@nuxt/eslint'],

    css: ['~/assets/css/main.css'],

    vite: {
        plugins: [tailwindcss()],
    },

    runtimeConfig: {
        // Server-side only: lets SSR reach Laravel over the internal network.
        apiBaseServer: '',
        // Server-side only: sent as X-Server-Key so SSR is not rate limited per IP.
        apiServerKey: '',
        public: {
            apiBase: 'http://localhost:8000/api/v1',
            siteUrl: 'http://localhost:3000',
            siteName: 'News Portal',
            // Newsroom time zone for every date shown to readers.
            timezone: 'Asia/Dhaka',
            // false on staging / preview deployments: robots.txt then blocks all crawlers.
            indexable: true,
        },
    },

    app: {
        head: {
            meta: [
                { charset: 'utf-8' },
                {
                    name: 'viewport',
                    content: 'width=device-width, initial-scale=1',
                },
                { name: 'theme-color', content: '#b80000' },
            ],
            link: [
                { rel: 'icon', type: 'image/svg+xml', href: '/favicon.svg' },
                { rel: 'preconnect', href: 'https://fonts.googleapis.com' },
                {
                    rel: 'preconnect',
                    href: 'https://fonts.gstatic.com',
                    crossorigin: '',
                },
                // Loaded without blocking the first paint; system fonts show until it arrives.
                {
                    rel: 'stylesheet',
                    href: FONT_CSS,
                    media: 'print',
                    onload: "this.media='all'",
                },
            ],
            noscript: [{ innerHTML: `<link rel="stylesheet" href="${FONT_CSS}">` }],
        },
    },

    i18n: {
        // Bengali (default) lives at the root, English under /en.
        strategy: 'prefix_except_default',
        defaultLocale: 'bn',
        locales: [
            {
                code: 'bn',
                language: 'bn-BD',
                name: 'বাংলা',
                file: 'bn.json',
                dir: 'ltr',
            },
            {
                code: 'en',
                language: 'en-US',
                name: 'English',
                file: 'en.json',
                dir: 'ltr',
            },
        ],
        detectBrowserLanguage: false,
        baseUrl: process.env.NUXT_PUBLIC_SITE_URL ?? 'http://localhost:3000',
    },

    image: {
        quality: 80,
        format: ['webp'],
        domains: ['localhost', '127.0.0.1'],
    },

    // Static assets are pre-compressed at build time (gzip + brotli).
    nitro: { compressPublicAssets: true },

    // Server HTML is identical for every visitor (consent is resolved in the
    // browser), so pages can be cached by Nitro and the CDN. Stale pages are
    // served while a fresh copy renders in the background. Development renders
    // every request.
    routeRules: {
        // Old `/bn/...` links are redirected by server/middleware/legacy-locale-prefix.ts.
        ...(process.env.NODE_ENV === 'production'
            ? {
                  '/': { swr: 60 },
                  '/en': { swr: 60 },
                  '/category/**': { swr: 60 },
                  '/en/category/**': { swr: 60 },
                  '/tag/**': { swr: 120 },
                  '/en/tag/**': { swr: 120 },
                  '/author/**': { swr: 300 },
                  '/en/author/**': { swr: 300 },
                  '/article/**': { swr: 120 },
                  '/en/article/**': { swr: 120 },
                  '/gallery': { swr: 120 },
                  '/en/gallery': { swr: 120 },
                  '/gallery/**': { swr: 300 },
                  '/en/gallery/**': { swr: 300 },
                  '/contact': { swr: 3600 },
                  '/en/contact': { swr: 3600 },
              }
            : {}),
        // Unpublished stories and search results are never shared.
        '/preview/**': { headers: { 'cache-control': 'private, no-store' } },
        '/en/preview/**': { headers: { 'cache-control': 'private, no-store' } },
        '/search': { headers: { 'cache-control': 'private, no-cache' } },
        '/en/search': { headers: { 'cache-control': 'private, no-cache' } },
    },

    typescript: {
        strict: true,
    },
});
