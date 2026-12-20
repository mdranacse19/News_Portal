<script setup lang="ts">
import type { ArticleCard, GalleryCard, HomeSection } from '~/types/api';

/**
 * One editor-defined homepage block.
 * Supports layouts: grid, list, magazine, carousel, compact, multimedia
 * Supports surface tones: flat, tinted, dark
 */
const props = defineProps<{
    section: HomeSection;
}>();

const localePath = useLocalePath();
const scroller = ref<HTMLElement | null>(null);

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

const isDark = computed(() => props.section.tone === 'dark' || props.section.layout === 'multimedia');
const isTinted = computed(() => !isDark.value && props.section.tone === 'tinted');
const cardTone = computed<'light' | 'dark'>(() => (isDark.value ? 'dark' : 'light'));

function scrollDeck(direction: -1 | 1) {
    if (!scroller.value) {
        return;
    }

    const readingDirection = getComputedStyle(scroller.value).direction === 'rtl' ? -1 : 1;

    scroller.value.scrollBy({
        left: readingDirection * direction * Math.max(280, Math.round(scroller.value.clientWidth * 0.75)),
        behavior: 'smooth',
    });
}
</script>

<template>
    <section
        :aria-labelledby="headingId"
        class="py-8"
        :class="{
            '-mx-4 bg-wash px-4 sm:mx-0 sm:rounded-lg sm:px-6': isTinted,
            '-mx-4 bg-night px-4 text-white sm:mx-0 sm:rounded-lg sm:px-6': isDark,
        }"
        data-test="home-section"
    >
        <NewsSectionHeader
            :id="headingId"
            :title="section.title ?? ''"
            :to="link"
            :accent-color="section.category?.color"
            :tone="cardTone"
        />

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
                :tone="cardTone"
            />
        </div>

        <div v-else-if="section.layout === 'magazine' && articles[0]" class="grid gap-6 lg:grid-cols-3">
            <NewsArticleCard
                :article="articles[0]"
                variant="lead"
                show-summary
                :show-category="!section.category"
                :tone="cardTone"
                class="lg:col-span-2"
            />
            <div
                class="grid content-start gap-5 sm:grid-cols-2 lg:grid-cols-1 lg:border-s lg:ps-6"
                :class="isDark ? 'lg:border-white/15' : 'lg:border-rule'"
            >
                <NewsArticleCard
                    v-for="article in articles.slice(1, 5)"
                    :key="article.id"
                    :article="article"
                    variant="horizontal"
                    :show-category="!section.category"
                    :tone="cardTone"
                />
            </div>
        </div>

        <div v-else-if="section.layout === 'carousel'" class="relative">
            <div v-if="articles.length > 3" class="mb-3 flex justify-end gap-2">
                <button
                    type="button"
                    class="flex h-8 w-8 items-center justify-center rounded border transition-colors"
                    :class="isDark ? 'border-white/25 hover:bg-white/10' : 'border-rule hover:border-brand hover:text-brand'"
                    :aria-label="$t('home.previousAlert')"
                    @click="scrollDeck(-1)"
                >
                    <AppIcon name="chevronLeft" class="rtl:-scale-x-100" :size="16" />
                </button>
                <button
                    type="button"
                    class="flex h-8 w-8 items-center justify-center rounded border transition-colors"
                    :class="isDark ? 'border-white/25 hover:bg-white/10' : 'border-rule hover:border-brand hover:text-brand'"
                    :aria-label="$t('home.nextAlert')"
                    @click="scrollDeck(1)"
                >
                    <AppIcon name="chevronRight" class="rtl:-scale-x-100" :size="16" />
                </button>
            </div>
            <div
                ref="scroller"
                class="scrollbar-none -mx-1 flex snap-x snap-mandatory gap-5 overflow-x-auto px-1 pb-2"
            >
                <div
                    v-for="article in articles"
                    :key="article.id"
                    class="w-72 shrink-0 snap-start sm:w-80"
                >
                    <NewsArticleCard
                        :article="article"
                        variant="standard"
                        :show-category="!section.category"
                        :tone="cardTone"
                    />
                </div>
            </div>
        </div>

        <div
            v-else-if="section.layout === 'compact'"
            class="grid gap-x-8 gap-y-4 sm:grid-cols-2 lg:grid-cols-4"
        >
            <div
                v-for="article in articles"
                :key="article.id"
                class="border-b pb-3 last:border-b-0 sm:border-b-0 sm:pb-0"
                :class="isDark ? 'border-white/15' : 'border-rule'"
            >
                <NewsArticleCard
                    :article="article"
                    variant="compact"
                    :show-category="!section.category"
                    :tone="cardTone"
                />
            </div>
        </div>

        <div v-else-if="section.layout === 'multimedia'" class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            <NewsArticleCard
                v-for="(article, index) in articles"
                :key="article.id"
                :article="article"
                :variant="index === 0 ? 'lead' : 'standard'"
                :class="{ 'sm:col-span-2 lg:col-span-2': index === 0 && articles.length >= 3 }"
                :show-summary="index === 0"
                :show-category="!section.category"
                :tone="cardTone"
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
                :tone="cardTone"
            />
        </div>
    </section>
</template>
