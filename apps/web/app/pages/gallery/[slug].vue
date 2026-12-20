<script setup lang="ts">
import type { GalleryResponse } from '~/types/api';

definePageMeta({ pageType: 'gallery' });

const route = useRoute();
const slug = computed(() => String(route.params.slug));

const { data, error } = await useApiData<GalleryResponse>(
    () => `gallery:${slug.value}`,
    () => `/galleries/${encodeURIComponent(slug.value)}`,
);

throwIfFailed(error);
await redirectIfMoved(data.value?.data.alternates);

const seo = computed(() => data.value?.meta.seo);

useApiSeo(seo);
setAlternates(() => data.value?.data.alternates);

const gallery = computed(() => data.value?.data);
const photos = computed(() => gallery.value?.items.filter((item) => item.image && item.type === 'image') ?? []);
const videos = computed(() => gallery.value?.items.filter((item) => item.type === 'video' && item.video) ?? []);
const open = ref<number | null>(null);
</script>

<template>
    <div v-if="gallery && seo" class="container-news py-6 md:py-10">
        <header class="mx-auto mb-8 max-w-4xl">
            <p class="mb-2 flex items-center gap-2 font-semibold text-brand">
                <AppIcon :name="gallery.type === 'video' ? 'play' : 'camera'" :size="18" />
                {{ gallery.type === 'video' ? $t('gallery.videos') : $t('gallery.photos') }}
            </p>
            <h1 class="headline text-3xl md:text-[2.5rem]" data-test="page-title">{{ gallery.title }}</h1>
            <p v-if="gallery.description" class="mt-4 text-lg text-ink-soft">{{ gallery.description }}</p>
            <div class="mt-5 flex flex-col gap-3 border-y border-rule py-3 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-sm text-muted"><NewsTime :value="gallery.published_at" absolute /></p>
                <NewsShareBar :url="seo.canonical" :title="gallery.title" />
            </div>
        </header>

        <div v-if="videos.length" class="mx-auto max-w-4xl space-y-8">
            <figure v-for="item in videos" :key="item.id">
                <NewsVideoEmbed :video="item.video!" :title="item.caption ?? gallery.title" :poster="item.image" />
                <figcaption v-if="item.caption" class="mt-2 text-sm text-muted">{{ item.caption }}</figcaption>
            </figure>
        </div>

        <ul v-if="photos.length" class="mx-auto mt-8 grid max-w-6xl gap-3 sm:grid-cols-2 lg:grid-cols-3" data-test="gallery-photos">
            <li v-for="(item, position) in photos" :key="item.id">
                <button
                    type="button"
                    class="group block w-full text-start"
                    :aria-label="`${$t('gallery.open')}: ${item.caption ?? item.image?.alt ?? position + 1}`"
                    @click="open = position"
                >
                    <NewsImage
                        :image="item.image"
                        sizes="(min-width: 1024px) 33vw, (min-width: 640px) 50vw, 100vw"
                        :priority="position === 0"
                        ratio="4 / 3"
                        class="transition-opacity group-hover:opacity-90"
                    />
                    <span v-if="item.caption" class="mt-1.5 block text-sm text-ink-soft">{{ item.caption }}</span>
                </button>
            </li>
        </ul>

        <NewsLightbox v-model:index="open" :items="photos" />
    </div>
</template>
