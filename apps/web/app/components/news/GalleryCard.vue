<script setup lang="ts">
import type { GalleryCard } from '~/types/api';

withDefaults(
    defineProps<{
        gallery: GalleryCard;
        level?: 2 | 3;
    }>(),
    { level: 3 },
);

const format = useFormat();
</script>

<template>
    <article class="group relative flex flex-col gap-3" data-test="gallery-card">
        <div class="relative">
            <NewsImage :image="gallery.cover" sizes="(min-width: 1024px) 25vw, (min-width: 640px) 50vw, 100vw" />
            <span
                class="absolute bottom-2 start-2 flex items-center gap-1.5 bg-black/75 px-2 py-1 text-xs font-semibold text-white"
            >
                <AppIcon :name="gallery.type === 'video' ? 'play' : 'camera'" :size="14" />
                {{ $t('gallery.items', { n: format.number(gallery.item_count) }) }}
            </span>
        </div>
        <component :is="`h${level}`" class="headline text-lg">
            <NuxtLink :to="gallery.url" class="story-link after:absolute after:inset-0 after:content-['']">
                {{ gallery.title }}
            </NuxtLink>
        </component>
        <p class="text-xs text-muted md:text-sm"><NewsTime :value="gallery.published_at" /></p>
    </article>
</template>
