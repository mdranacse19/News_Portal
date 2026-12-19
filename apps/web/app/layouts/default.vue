<script setup lang="ts">
const { t } = useI18n();
</script>

<template>
    <div class="flex min-h-screen flex-col bg-paper">
        <a
            href="#main"
            class="sr-only focus:not-sr-only focus:absolute focus:top-2 focus:left-2 focus:z-50 focus:bg-ink focus:px-4 focus:py-2 focus:text-white"
        >
            {{ t('site.skipToContent') }}
        </a>
        <SiteHeader />
        <main id="main" class="flex-1">
            <slot />
        </main>
        <SiteFooter />
    </div>
</template>
