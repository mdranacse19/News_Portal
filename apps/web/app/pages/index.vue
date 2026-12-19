<script setup lang="ts">
import type { HomeResponse } from '~/types/api';

definePageMeta({ pageType: 'home' });

const { data, error } = await useApiData<HomeResponse>(
    () => 'home',
    () => '/home',
);

throwIfFailed(error);
useApiSeo(() => data.value?.meta.seo);

const { t } = useI18n();

const home = computed(() => data.value?.data);

// The lead is the newest featured story; otherwise the newest story overall.
const stories = computed(() => {
    const featured = home.value?.featured ?? [];
    const latest = home.value?.latest ?? [];

    if (featured.length) {
        return { lead: featured[0], supporting: featured.slice(1, 5), latest };
    }

    return { lead: latest[0], supporting: latest.slice(1, 5), latest: latest.slice(5) };
});
</script>

<template>
    <div>
        <NewsBreakingStrip v-if="home?.breaking.length" :articles="home.breaking" />

        <div class="container-news">
            <h1 class="sr-only">{{ t('site.name') }}</h1>

            <NewsEmptyState v-if="!stories.lead" :message="t('home.empty')" class="my-10" />

            <template v-else>
                <section aria-labelledby="top-stories" class="grid gap-6 border-b border-rule py-6 md:py-8 lg:grid-cols-3">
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

                <div class="grid gap-10 py-8 lg:grid-cols-3">
                    <section v-if="stories.latest.length" aria-labelledby="latest" class="lg:col-span-2">
                        <NewsSectionHeader id="latest" :title="t('home.latest')" />
                        <div class="grid gap-6 sm:grid-cols-2 md:grid-cols-3">
                            <NewsArticleCard v-for="article in stories.latest" :key="article.id" :article="article" />
                        </div>
                    </section>
                    <aside class="lg:col-start-3">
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
