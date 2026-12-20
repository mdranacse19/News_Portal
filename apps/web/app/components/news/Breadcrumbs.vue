<script setup lang="ts">
import type { Breadcrumb } from '~/types/api';

defineProps<{
    items: Breadcrumb[];
}>();
</script>

<template>
    <nav v-if="items.length > 1" :aria-label="$t('nav.breadcrumb')" class="text-sm">
        <ol class="flex flex-wrap items-center gap-1 text-muted">
            <li v-for="(item, index) in items" :key="item.url" class="flex items-center gap-1">
                <AppIcon v-if="index > 0" name="chevronRight" :size="14" />
                <NuxtLink
                    v-if="index < items.length - 1"
                    :to="item.url"
                    class="hover:text-brand hover:underline"
                >
                    {{ item.name }}
                </NuxtLink>
                <span v-else class="font-semibold text-brand" aria-current="page">{{ item.name }}</span>
            </li>
        </ol>
    </nav>
</template>
