<script setup lang="ts">
import type { ArticleResponse } from '~/types/api';

/**
 * Editor preview of an unpublished story (link from the admin). Never indexed.
 */
const route = useRoute();
const token = computed(() => String(route.params.token));

const { data, error } = await useApiData<ArticleResponse>(
    () => `preview:${token.value}`,
    () => `/preview/${encodeURIComponent(token.value)}`,
);

throwIfFailed(error);

const seo = computed(() => data.value?.meta.seo);

useApiSeo(seo);
useSeoMeta({ robots: 'noindex, nofollow' });
</script>

<template>
    <NewsArticleView
        v-if="data && seo"
        :article="data.data"
        :seo="seo"
        :breadcrumbs="data.meta.breadcrumbs ?? []"
        :related="[]"
        preview
    />
</template>
