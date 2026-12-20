<script setup lang="ts">
import type { Pagination } from '~/types/api';

/**
 * Previous / next links that keep the current query string (crawlable, no JS needed).
 */
const props = defineProps<{
    pagination: Pagination;
}>();

const route = useRoute();
const format = useFormat();

function pageLink(page: number) {
    return { path: route.path, query: { ...route.query, page: page > 1 ? String(page) : undefined } };
}

const hasPrevious = computed(() => props.pagination.current_page > 1);
const hasNext = computed(() => props.pagination.current_page < props.pagination.last_page);
</script>

<template>
    <nav
        v-if="pagination.last_page > 1"
        :aria-label="$t('pagination.label')"
        class="mt-10 flex items-center justify-between gap-4 border-t border-rule pt-6"
    >
        <NuxtLink
            v-if="hasPrevious"
            :to="pageLink(pagination.current_page - 1)"
            rel="prev"
            class="flex items-center gap-1 font-semibold text-brand hover:underline"
        >
            <AppIcon name="chevronLeft" class="rtl:-scale-x-100" :size="18" />
            {{ $t('pagination.previous') }}
        </NuxtLink>
        <span v-else />
        <span class="text-sm text-muted">
            {{
                $t('pagination.position', {
                    current: format.number(pagination.current_page),
                    total: format.number(pagination.last_page),
                })
            }}
        </span>
        <NuxtLink
            v-if="hasNext"
            :to="pageLink(pagination.current_page + 1)"
            rel="next"
            class="flex items-center gap-1 font-semibold text-brand hover:underline"
        >
            {{ $t('pagination.next') }}
            <AppIcon name="chevronRight" class="rtl:-scale-x-100" :size="18" />
        </NuxtLink>
        <span v-else />
    </nav>
</template>
