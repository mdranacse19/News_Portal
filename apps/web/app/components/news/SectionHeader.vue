<script setup lang="ts">
defineProps<{
    title: string;
    to?: string | null;
    id?: string;
}>();
</script>

<template>
    <div class="section-title mb-4 flex items-baseline justify-between gap-4">
        <h2 :id="id" class="headline text-xl md:text-2xl">
            <NuxtLink v-if="to" :to="to" class="hover:text-brand">{{ title }}</NuxtLink>
            <template v-else>{{ title }}</template>
        </h2>
        <NuxtLink
            v-if="to"
            :to="to"
            class="flex shrink-0 items-center gap-1 text-sm font-semibold text-brand hover:underline"
        >
            {{ $t('home.more') }}
            <AppIcon name="chevronRight" :size="16" />
        </NuxtLink>
    </div>
</template>
