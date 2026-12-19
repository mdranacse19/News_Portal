import { router } from '@inertiajs/vue3';
import { refDebounced } from '@vueuse/core';
import type { DataTablePageEvent } from 'primevue/datatable';
import { ref, watch } from 'vue';

/**
 * Server-side search and pagination for Inertia list pages.
 * Every change re-requests the current URL with the new query string.
 */
type QueryValue = string | number | boolean | null | undefined;

export function useTableQuery(
    url: () => string,
    initial: Record<string, QueryValue> = {},
) {
    const search = ref(String(initial.search ?? ''));
    const debounced = refDebounced(search, 350);
    const extra = ref<Record<string, QueryValue>>({ ...initial });

    function visit(params: Record<string, QueryValue> = {}): void {
        const merged: Record<string, QueryValue> = {
            ...extra.value,
            search: debounced.value,
            ...params,
        };
        const query: Record<string, string> = {};

        for (const [key, value] of Object.entries(merged)) {
            if (
                value === '' ||
                value === null ||
                value === undefined ||
                value === false
            ) {
                continue;
            }

            query[key] = value === true ? '1' : String(value);
        }

        router.get(url(), query, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    }

    watch(debounced, () => visit({ page: 1 }));

    function onPage(event: DataTablePageEvent): void {
        visit({ page: event.page + 1, per_page: event.rows });
    }

    function setFilter(name: string, value: QueryValue): void {
        extra.value[name] = value;
        visit({ page: 1 });
    }

    return { search, onPage, setFilter, visit };
}
