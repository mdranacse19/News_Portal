<script setup lang="ts">
import type { ArticleResponse } from '~/types/api';

definePageMeta({ pageType: 'article' });

const route = useRoute();
const slug = computed(() => String(route.params.slug));

const { data, error } = await useApiData<ArticleResponse>(
    () => `article:${slug.value}`,
    () => `/articles/${encodeURIComponent(slug.value)}`,
);

throwIfFailed(error);
await redirectIfMoved(data.value?.data.alternates);

const seo = computed(() => data.value?.meta.seo);
const absolute = useSiteUrl();

useApiSeo(seo);
setAlternates(() => data.value?.data.alternates);
useJsonLd(() => {
    const payload = data.value;

    if (!payload) {
        return null;
    }

    return [
        newsArticleLd(payload.data, payload.meta.seo, absolute, absolute('/favicon.svg')),
        breadcrumbLd(payload.meta.breadcrumbs ?? [], absolute),
    ];
});

// Count the read from the browser only (crawlers and SSR do not count).
const { $api } = useNuxtApp();

onMounted(() => {
    const id = data.value?.data.id;

    if (id) {
        $api(`/articles/${id}/view`, { method: 'POST' }).catch(() => {});
    }
});
</script>

<template>
    <NewsArticleView
        v-if="data && seo"
        :article="data.data"
        :seo="seo"
        :breadcrumbs="data.meta.breadcrumbs ?? []"
        :related="data.related"
    />
</template>
