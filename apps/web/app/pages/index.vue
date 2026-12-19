<script setup lang="ts">
import type { HomeResponse } from '~/types/api';

definePageMeta({ pageType: 'home' });

const { data, error } = await useApiData<HomeResponse>(
    () => 'home',
    () => '/home',
);

throwIfFailed(error);
useApiSeo(() => data.value?.meta.seo);

const { t, locale } = useI18n();
const site = useSite();

const home = computed(() => data.value?.data);
const siteName = computed(() => site.value?.appearance?.theme.site_name?.[locale.value] || t('site.name'));
const breakingConfig = computed(() => site.value?.appearance?.breaking);

const breakingArticles = computed(() => {
    if (breakingConfig.value?.enabled === false) {
        return [];
    }

    if (home.value?.breaking?.length) {
        return home.value.breaking;
    }

    return site.value?.breaking?.[locale.value] ?? [];
});

const layoutConfig = computed(() => ({
    hero_layout: home.value?.layout?.hero_layout ?? site.value?.appearance?.homepage.hero_layout ?? 'split',
    show_latest: home.value?.layout?.show_latest ?? site.value?.appearance?.homepage.show_latest ?? true,
    show_popular: home.value?.layout?.show_popular ?? site.value?.appearance?.homepage.show_popular ?? true,
    show_trending_strip:
        home.value?.layout?.show_trending_strip ?? site.value?.appearance?.homepage.show_trending_strip ?? true,
}));

// The lead is the newest featured (or pinned) story; otherwise the newest story overall.
const stories = computed(() => {
    const featured = home.value?.featured ?? [];
    const latest = home.value?.latest ?? [];

    if (featured.length) {
        return { lead: featured[0], supporting: featured.slice(1, 5), latest };
    }

    return { lead: latest[0], supporting: latest.slice(1, 5), latest: latest.slice(5) };
});

const heroSlides = computed(() => {
    if (!stories.value.lead) {
        return [];
    }

    return [stories.value.lead, ...stories.value.supporting].slice(0, 5);
});

const activeSlide = ref(0);
const currentSlide = computed(() => heroSlides.value[activeSlide.value % Math.max(1, heroSlides.value.length)] ?? stories.value.lead);

const trendingStories = computed(() => (home.value?.popular ?? []).slice(0, 5));
</script>

<template>
    <div>
        <NewsBreakingStrip
            v-if="breakingArticles.length"
            :articles="breakingArticles"
            :interval-ms="breakingConfig?.interval_ms ?? 6000"
            :dismissible="breakingConfig?.dismissible ?? true"
        />

        <div class="container-news">
            <h1 class="sr-only">{{ siteName }}</h1>

            <NewsEmptyState v-if="!stories.lead" :message="t('home.empty')" class="my-10" />

            <template v-else>
                <div
                    v-if="layoutConfig.show_trending_strip && trendingStories.length"
                    class="flex items-center gap-3 overflow-x-auto border-b border-rule py-2.5 text-sm"
                >
                    <span class="shrink-0 font-bold tracking-wide text-brand uppercase">
                        {{ t('home.trending') }}
                    </span>
                    <ul class="scrollbar-none flex items-center gap-5 overflow-x-auto">
                        <li v-for="(item, idx) in trendingStories" :key="item.id" class="shrink-0">
                            <NuxtLink :to="item.url" class="flex items-center gap-1.5 text-ink-soft hover:text-brand">
                                <span class="font-bold text-muted tabular-nums">{{ idx + 1 }}.</span>
                                <span class="max-w-xs truncate font-medium">{{ item.title }}</span>
                            </NuxtLink>
                        </li>
                    </ul>
                </div>

                <!-- Hero Mode 1: Magazine 3-Column (Supporting | Center Lead | Most Read / Stack) -->
                <section
                    v-if="layoutConfig.hero_layout === 'magazine'"
                    aria-labelledby="top-stories"
                    class="grid gap-6 border-b border-rule py-6 md:py-8 lg:grid-cols-12"
                >
                    <h2 id="top-stories" class="sr-only">{{ t('home.topStories') }}</h2>
                    <div class="order-2 grid content-start gap-5 sm:grid-cols-2 lg:order-1 lg:col-span-3 lg:grid-cols-1 lg:border-r lg:border-rule lg:pr-5">
                        <NewsArticleCard
                            v-for="article in stories.supporting.slice(0, 2)"
                            :key="article.id"
                            :article="article"
                            variant="standard"
                        />
                    </div>
                    <NewsArticleCard
                        :article="stories.lead"
                        variant="lead"
                        priority
                        :level="2"
                        class="order-1 lg:order-2 lg:col-span-6"
                        data-test="lead"
                    />
                    <div class="order-3 grid content-start gap-5 sm:grid-cols-2 lg:col-span-3 lg:grid-cols-1 lg:border-l lg:border-rule lg:pl-5">
                        <NewsArticleCard
                            v-for="article in stories.supporting.slice(2, 5)"
                            :key="article.id"
                            :article="article"
                            variant="compact"
                        />
                    </div>
                </section>

                <!-- Hero Mode 2: Interactive Featured Slider -->
                <section
                    v-else-if="layoutConfig.hero_layout === 'slider' && currentSlide"
                    aria-labelledby="top-stories"
                    class="border-b border-rule py-6 md:py-8"
                >
                    <h2 id="top-stories" class="sr-only">{{ t('home.topStories') }}</h2>
                    <div class="grid gap-6 lg:grid-cols-3">
                        <NewsArticleCard
                            :article="currentSlide"
                            variant="lead"
                            priority
                            :level="2"
                            class="lg:col-span-2"
                            data-test="lead"
                        />
                        <div class="flex flex-col justify-between gap-3 lg:border-l lg:border-rule lg:pl-6">
                            <button
                                v-for="(slide, idx) in heroSlides"
                                :key="slide.id"
                                type="button"
                                class="border-l-4 px-3 py-2.5 text-left transition-colors"
                                :class="
                                    idx === activeSlide
                                        ? 'border-brand bg-wash text-ink'
                                        : 'border-transparent text-ink-soft hover:bg-wash/60'
                                "
                                @click="activeSlide = idx"
                            >
                                <p v-if="slide.category" class="text-xs font-semibold text-brand">
                                    {{ slide.category.name }}
                                </p>
                                <p class="headline mt-0.5 line-clamp-2 text-base">{{ slide.title }}</p>
                            </button>
                        </div>
                    </div>
                </section>

                <!-- Hero Mode 3: Bento Grid -->
                <section
                    v-else-if="layoutConfig.hero_layout === 'bento'"
                    aria-labelledby="top-stories"
                    class="grid gap-6 border-b border-rule py-6 md:py-8 lg:grid-cols-4"
                >
                    <h2 id="top-stories" class="sr-only">{{ t('home.topStories') }}</h2>
                    <NewsArticleCard
                        :article="stories.lead"
                        variant="lead"
                        priority
                        :level="2"
                        class="lg:col-span-2 lg:row-span-2"
                        data-test="lead"
                    />
                    <NewsArticleCard
                        v-for="article in stories.supporting.slice(0, 4)"
                        :key="article.id"
                        :article="article"
                        variant="standard"
                    />
                </section>

                <!-- Hero Mode 4 (Default): Asymmetric Split Lead -->
                <section
                    v-else
                    aria-labelledby="top-stories"
                    class="grid gap-6 border-b border-rule py-6 md:py-8 lg:grid-cols-3"
                >
                    <h2 id="top-stories" class="sr-only">{{ t('home.topStories') }}</h2>
                    <NewsArticleCard
                        :article="stories.lead"
                        variant="lead"
                        priority
                        :level="2"
                        class="lg:col-span-2"
                        data-test="lead"
                    />
                    <div class="grid content-start gap-5 sm:grid-cols-2 lg:grid-cols-1 lg:border-l lg:border-rule lg:pl-6">
                        <NewsArticleCard
                            v-for="(article, index) in stories.supporting"
                            :key="article.id"
                            :article="article"
                            :variant="index === 0 ? 'standard' : 'horizontal'"
                        />
                    </div>
                </section>

                <NewsAdSlot placement="home_top" />

                <div
                    v-if="(layoutConfig.show_latest && stories.latest.length) || layoutConfig.show_popular"
                    class="grid gap-10 py-8 lg:grid-cols-3"
                >
                    <section
                        v-if="layoutConfig.show_latest && stories.latest.length"
                        aria-labelledby="latest"
                        :class="layoutConfig.show_popular ? 'lg:col-span-2' : 'lg:col-span-3'"
                    >
                        <NewsSectionHeader id="latest" :title="t('home.latest')" />
                        <div
                            class="grid gap-6 sm:grid-cols-2"
                            :class="layoutConfig.show_popular ? 'md:grid-cols-3' : 'md:grid-cols-4'"
                        >
                            <NewsArticleCard v-for="article in stories.latest" :key="article.id" :article="article" />
                        </div>
                    </section>
                    <aside v-if="layoutConfig.show_popular" :class="layoutConfig.show_latest && stories.latest.length ? 'lg:col-start-3' : 'lg:col-span-3'">
                        <NewsAdSlot placement="sidebar_top" />
                        <NewsMostRead :articles="home?.popular ?? []" />
                        <NewsFacebookPage />
                        <NewsAdSlot placement="sidebar_bottom" />
                    </aside>
                </div>

                <NewsAdSlot placement="home_middle" />

                <div class="divide-y divide-rule">
                    <NewsHomeSection v-for="section in home?.sections ?? []" :key="section.id" :section="section" />
                </div>

                <NewsAdSlot placement="home_bottom" />
            </template>
        </div>
    </div>
</template>
