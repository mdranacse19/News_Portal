<script setup lang="ts">
import type { ArticleCard } from '~/types/api';

const { t, locale } = useI18n();
const site = useSite();
const pageType = usePageType();

const breakingConfig = computed(() => site.value?.appearance?.breaking);

const breakingArticles = computed<ArticleCard[]>(() => {
    // Homepage renders its own breaking strip directly from the awaited `/home` payload.
    if (pageType.value === 'home' || breakingConfig.value?.enabled === false) {
        return [];
    }

    if ((breakingConfig.value?.placement ?? 'all_pages') === 'home_only') {
        return [];
    }

    return site.value?.breaking?.[locale.value] ?? [];
});
</script>

<template>
    <div class="flex min-h-screen flex-col bg-paper">
        <a
            href="#main"
            class="sr-only focus:not-sr-only focus:absolute focus:top-2 focus:start-2 focus:z-50 focus:bg-ink focus:px-4 focus:py-2 focus:text-white"
        >
            {{ t('site.skipToContent') }}
        </a>
        <SiteHeader />
        <NewsBreakingStrip
            v-if="breakingArticles.length"
            :articles="breakingArticles"
            :interval-ms="breakingConfig?.interval_ms ?? 6000"
            :dismissible="breakingConfig?.dismissible ?? true"
        />
        <NewsAdSlot placement="header" class="container-news" />
        <main id="main" class="relative flex-1">
            <slot />
            <LoaderOverlay />
        </main>
        <NewsAdSlot placement="footer" class="container-news" />
        <SiteFooter />
        <ConsentBanner />
        <SiteIntegrations />
    </div>
</template>
