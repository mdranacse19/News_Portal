<script setup lang="ts">
const { t } = useI18n();
const localePath = useLocalePath();
</script>

<template>
    <header class="bg-brand text-white">
        <div class="container-news flex h-16 items-center justify-between gap-4">
            <NuxtLink
                :to="localePath('/')"
                class="flex items-baseline gap-3"
                data-test="masthead"
            >
                <span class="text-2xl font-bold tracking-tight md:text-3xl">
                    {{ t('site.name') }}
                </span>
                <span class="hidden text-sm text-white/80 md:inline">
                    {{ t('site.tagline') }}
                </span>
            </NuxtLink>
            <LocaleSwitcher />
        </div>
    </header>
</template>
