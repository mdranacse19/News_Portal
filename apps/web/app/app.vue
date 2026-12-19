<script setup lang="ts">
// SEO tags come from the API per page; i18n only sets lang/dir here.
const localeHead = useLocaleHead({ dir: true, lang: true, seo: false });
const { t, locale } = useI18n();
const localePath = useLocalePath();
const absolute = useSiteUrl();

useHead(() => ({
    htmlAttrs: localeHead.value.htmlAttrs,
}));

useJsonLd(
    () => [
        {
            '@context': 'https://schema.org',
            '@type': 'WebSite',
            name: t('site.name'),
            url: absolute(localePath('/')),
            inLanguage: locale.value === 'bn' ? 'bn-BD' : 'en-US',
            potentialAction: {
                '@type': 'SearchAction',
                target: `${absolute(localePath('/search'))}?q={search_term_string}`,
                'query-input': 'required name=search_term_string',
            },
        },
        {
            '@context': 'https://schema.org',
            '@type': 'NewsMediaOrganization',
            name: t('site.name'),
            url: absolute('/'),
            logo: absolute('/favicon.svg'),
        },
    ],
    'json-ld-site',
);
</script>

<template>
    <NuxtLoadingIndicator color="#b80000" :height="3" />
    <NuxtLayout>
        <NuxtPage />
    </NuxtLayout>
</template>
