<script setup lang="ts">
// SEO tags come from the API per page; i18n only sets lang/dir here.
const localeHead = useLocaleHead({ dir: true, lang: true, seo: false });
const { current: currentLanguage } = useCurrentLanguage();
const localePath = useLocalePath();
const absolute = useSiteUrl();
const site = useSite();
const loader = useLoader();

const HEX_RE = /^#[0-9A-Fa-f]{6}$/;

function safeHex(color: string | undefined, fallback: string): string {
    return color && HEX_RE.test(color) ? color : fallback;
}

const theme = computed(() => site.value?.appearance?.theme);
const brandColor = computed(() => safeHex(theme.value?.brand_color, '#b80000'));
const siteName = useSiteName();
const siteLogo = computed(() => theme.value?.logo_light_url || absolute('/favicon.svg'));

const themeCss = computed(() => {
    if (!theme.value) {
        return '';
    }

    const brand = safeHex(theme.value.brand_color, '#b80000');
    const dark = safeHex(theme.value.brand_dark_color, '#8a0000');
    const tint = safeHex(theme.value.brand_tint_color, '#fbeaea');
    const night = safeHex(theme.value.footer_bg_color, '#0f1113');

    return `:root{--color-brand:${brand};--color-brand-dark:${dark};--color-brand-tint:${tint};--color-night:${night};}`;
});

useHead(() => ({
    // data-font selects the script's typefaces in main.css.
    htmlAttrs: { ...localeHead.value.htmlAttrs, 'data-font': currentLanguage.value.font_stack ?? 'system' },
    meta: [{ key: 'theme-color', name: 'theme-color', content: brandColor.value }],
    link: theme.value?.favicon_url ? [{ key: 'site-favicon', rel: 'icon', href: theme.value.favicon_url }] : [],
    style: themeCss.value ? [{ key: 'appearance-tokens', innerHTML: themeCss.value }] : [],
}));

useJsonLd(
    () => [
        {
            '@context': 'https://schema.org',
            '@type': 'WebSite',
            name: siteName.value,
            url: absolute(localePath('/')),
            inLanguage: currentLanguage.value.language,
            potentialAction: {
                '@type': 'SearchAction',
                target: `${absolute(localePath('/search'))}?q={search_term_string}`,
                'query-input': 'required name=search_term_string',
            },
        },
        {
            '@context': 'https://schema.org',
            '@type': 'NewsMediaOrganization',
            name: siteName.value,
            url: absolute('/'),
            logo: siteLogo.value,
        },
    ],
    'json-ld-site',
);
</script>

<template>
    <NuxtLoadingIndicator v-if="loader.topBar.value" :color="brandColor" :height="3" />
    <NuxtLayout>
        <NuxtPage />
    </NuxtLayout>
</template>
