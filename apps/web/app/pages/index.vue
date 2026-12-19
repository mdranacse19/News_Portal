<script setup lang="ts">
const { t } = useI18n();

useSeoMeta({
    title: () => t('site.name'),
    description: () => t('site.tagline'),
});
</script>

<template>
    <section class="container-news py-10">
        <h1 class="text-3xl font-bold text-ink">{{ t('home.latest') }}</h1>
        <p class="mt-4 text-muted" data-test="home-empty">
            {{ t('home.empty') }}
        </p>
    </section>
</template>
