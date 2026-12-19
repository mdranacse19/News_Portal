<script setup lang="ts">
const { locale, locales } = useI18n();
const switchLocalePath = useSwitchLocalePath();

const available = computed(() =>
    locales.value.filter((item) => item.code !== locale.value),
);
</script>

<template>
    <nav :aria-label="$t('nav.language')" class="flex items-center gap-1">
        <NuxtLink
            v-for="item in available"
            :key="item.code"
            :to="switchLocalePath(item.code)"
            :hreflang="item.language"
            :lang="item.code"
            class="rounded-sm border border-white/40 px-2.5 py-1 text-sm font-medium text-white transition-colors hover:bg-white hover:text-brand"
            data-test="locale-switch"
        >
            {{ item.name }}
        </NuxtLink>
    </nav>
</template>
