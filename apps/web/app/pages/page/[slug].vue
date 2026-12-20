<script setup lang="ts">
import type { PageResponse } from '~/types/api';

definePageMeta({ pageType: 'other' });

const route = useRoute();
const slug = computed(() => String(route.params.slug));
const format = useFormat();

const { data, error } = await useApiData<PageResponse>(
    () => `page:${slug.value}`,
    () => `/pages/${encodeURIComponent(slug.value)}`,
);

throwIfFailed(error);
await redirectIfMoved(data.value?.data.alternates);
useApiSeo(() => data.value?.meta.seo);
setAlternates(() => data.value?.data.alternates);

const updated = computed(() => (data.value?.data.updated_at ? format.date(data.value.data.updated_at, false) : null));
</script>

<template>
    <article v-if="data" class="container-news py-6 md:py-10">
        <header class="mx-auto mb-8 max-w-3xl">
            <h1 class="headline text-3xl md:text-4xl" data-test="page-title">{{ data.data.title }}</h1>
            <p v-if="updated" class="mt-2 text-sm text-muted">{{ $t('page.updated', { date: updated }) }}</p>
        </header>
        <!-- eslint-disable-next-line vue/no-v-html -- body is purified by the API on save -->
        <div class="prose-news mx-auto max-w-3xl" v-html="data.data.body ?? ''" />
    </article>
</template>
