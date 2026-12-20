<script setup lang="ts">
import type { TagResponse } from '~/types/api';

definePageMeta({ pageType: 'category' });

const route = useRoute();
const slug = computed(() => String(route.params.slug));
const page = computed(() => Number(route.query.page) || 1);

const { data, error } = await useApiData<TagResponse>(
    () => `tag:${slug.value}`,
    () => `/tags/${encodeURIComponent(slug.value)}`,
    () => ({ page: page.value > 1 ? page.value : undefined }),
);

throwIfFailed(error);
await redirectIfMoved(data.value?.data.alternates);
useApiSeo(() => data.value?.meta.seo);
setAlternates(() => data.value?.data.alternates);
</script>

<template>
    <div v-if="data" class="container-news py-6 md:py-10">
        <header class="mb-8">
            <h1 class="headline section-title text-3xl md:text-4xl" data-test="page-title">
                {{ $t('tag.title', { name: data.data.name }) }}
            </h1>
        </header>
        <NewsAdSlot placement="category_top" />
        <NewsArticleList :articles="data.articles.data" :pagination="data.articles.pagination" :empty="$t('tag.empty')" />
    </div>
</template>
