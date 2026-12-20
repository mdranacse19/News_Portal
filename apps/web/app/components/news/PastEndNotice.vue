<script setup lang="ts">
import type { Pagination } from '~/types/api';

/**
 * Shown instead of "no stories yet" when the address asks for a page after
 * the last one (an old link, or a typed ?page=).
 */
const props = defineProps<{ pagination: Pagination }>();

const route = useRoute();
const format = useFormat();

const pastEnd = computed(() => props.pagination.total > 0 && props.pagination.current_page > props.pagination.last_page);
const lastPage = computed(() => ({ query: { ...route.query, page: props.pagination.last_page > 1 ? props.pagination.last_page : undefined } }));
</script>

<template>
    <div v-if="pastEnd" class="my-10 border border-rule p-6 text-center" data-test="past-end">
        <p class="text-ink-soft">{{ $t('pagination.pastEnd', { n: format.number(pagination.last_page) }) }}</p>
        <NuxtLink :to="lastPage" class="mt-3 inline-block font-semibold text-brand underline">{{ $t('pagination.lastPage') }}</NuxtLink>
    </div>
</template>
