<script setup lang="ts">
withDefaults(
    defineProps<{
        title: string;
        to?: string | null;
        id?: string;
        accentColor?: string | null;
        tone?: 'light' | 'dark';
    }>(),
    {
        to: null,
        id: undefined,
        accentColor: null,
        tone: 'light',
    },
);
</script>

<template>
    <div
        class="section-title mb-4 flex items-baseline justify-between gap-4"
        :class="{ 'border-white/20 text-white': tone === 'dark' }"
        :style="accentColor ? { '--section-accent': accentColor, borderTopColor: tone === 'dark' ? 'rgba(255,255,255,0.2)' : undefined } : undefined"
    >
        <h2 :id="id" class="headline text-xl md:text-2xl" :class="{ 'text-white': tone === 'dark' }">
            <NuxtLink
                v-if="to"
                :to="to"
                :class="tone === 'dark' ? 'hover:text-white/80' : 'hover:text-brand'"
            >
                {{ title }}
            </NuxtLink>
            <template v-else>{{ title }}</template>
        </h2>
        <NuxtLink
            v-if="to"
            :to="to"
            class="flex shrink-0 items-center gap-1 text-sm font-semibold hover:underline"
            :class="tone === 'dark' ? 'text-white/85' : 'text-brand'"
            :style="accentColor && tone !== 'dark' ? { color: accentColor } : undefined"
        >
            {{ $t('home.more') }}
            <AppIcon name="chevronRight" class="rtl:-scale-x-100" :size="16" />
        </NuxtLink>
    </div>
</template>
