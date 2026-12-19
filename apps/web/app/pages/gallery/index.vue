<script setup lang="ts">
import type { GalleriesResponse } from '~/types/api';

definePageMeta({ pageType: 'gallery' });

const route = useRoute();
const { t } = useI18n();

const type = computed(() => (route.query.type === 'photo' || route.query.type === 'video' ? route.query.type : undefined));
const page = computed(() => Number(route.query.page) || 1);

const { data, error } = await useApiData<GalleriesResponse>(
    () => 'galleries',
    () => '/galleries',
    () => ({ type: type.value, page: page.value > 1 ? page.value : undefined }),
);

throwIfFailed(error);

const title = computed(() =>
    type.value === 'photo' ? t('gallery.photos') : type.value === 'video' ? t('gallery.videos') : t('gallery.title'),
);

useStaticSeo({
    title,
    robots: () => (type.value || page.value > 1 ? 'noindex, follow' : undefined),
});

const tabs = computed(() => [
    { label: t('gallery.all'), type: undefined },
    { label: t('gallery.photos'), type: 'photo' },
    { label: t('gallery.videos'), type: 'video' },
]);
</script>

<template>
    <div class="container-news py-6 md:py-10">
        <h1 class="headline section-title text-3xl md:text-4xl" data-test="page-title">{{ title }}</h1>

        <nav :aria-label="t('gallery.title')" class="mt-5 flex gap-2">
            <NuxtLink
                v-for="tab in tabs"
                :key="tab.label"
                :to="{ path: $route.path, query: tab.type ? { type: tab.type } : {} }"
                class="rounded-full border px-4 py-1.5 text-sm font-semibold"
                :class="type === tab.type ? 'border-brand bg-brand text-white' : 'border-rule hover:border-brand hover:text-brand'"
                :aria-current="type === tab.type ? 'page' : undefined"
            >
                {{ tab.label }}
            </NuxtLink>
        </nav>

        <div class="mt-8">
            <NewsEmptyState v-if="!data?.data.length" :message="t('gallery.empty')" />
            <div v-else class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                <NewsGalleryCard v-for="gallery in data.data" :key="gallery.id" :gallery="gallery" :level="2" />
            </div>
            <NewsPagination v-if="data" :pagination="data.meta.pagination" />
        </div>
    </div>
</template>
