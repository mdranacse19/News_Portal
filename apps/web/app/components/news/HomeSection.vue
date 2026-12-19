<script setup lang="ts">
import type { ArticleCard, GalleryCard, HomeSection } from '~/types/api';

/**
 * One editor-defined homepage block. Layout "list" renders headline rows;
 * anything else is the default grid with the first story emphasised.
 */
const props = defineProps<{
    section: HomeSection;
}>();

const localePath = useLocalePath();

const link = computed(() => {
    if (props.section.category) {
        return props.section.category.url;
    }

    if (props.section.type === 'photo_gallery') {
        return localePath({ path: '/gallery', query: { type: 'photo' } });
    }

    if (props.section.type === 'video_gallery') {
        return localePath({ path: '/gallery', query: { type: 'video' } });
    }

    return null;
});

const articles = computed(() => (props.section.item_type === 'article' ? (props.section.items as ArticleCard[]) : []));
const galleries = computed(() => (props.section.item_type === 'gallery' ? (props.section.items as GalleryCard[]) : []));
const headingId = computed(() => `section-${props.section.id}`);
</script>

<template>
    <section :aria-labelledby="headingId" class="py-8" data-test="home-section">
        <NewsSectionHeader :id="headingId" :title="section.title ?? ''" :to="link" />

        <div v-if="galleries.length" class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
            <NewsGalleryCard v-for="gallery in galleries" :key="gallery.id" :gallery="gallery" />
        </div>

        <div v-else-if="section.layout === 'list'" class="grid gap-x-8 gap-y-5 md:grid-cols-2">
            <NewsArticleCard
                v-for="article in articles"
                :key="article.id"
                :article="article"
                variant="horizontal"
                :show-category="!section.category"
            />
        </div>

        <div v-else class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
            <NewsArticleCard
                v-for="(article, index) in articles"
                :key="article.id"
                :article="article"
                :class="{ 'sm:col-span-2 lg:row-span-2': index === 0 && articles.length > 4 }"
                :variant="index === 0 && articles.length > 4 ? 'lead' : 'standard'"
                :show-summary="index === 0"
                :show-category="!section.category"
            />
        </div>
    </section>
</template>
