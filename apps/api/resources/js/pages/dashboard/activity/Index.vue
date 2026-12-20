<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import Column from 'primevue/column';
import DataTable from 'primevue/datatable';
import Select from 'primevue/select';
import Tag from 'primevue/tag';
import Heading from '@/components/Heading.vue';
import { useTableQuery } from '@/composables/useTableQuery';
import { formatDateTime } from '@/lib/datetime';
import { dashboard } from '@/routes';
import { index } from '@/routes/activity';
import type { Option } from '@/types/content';
import type { Paginated } from '@/types/pagination';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Activity log', href: index() },
        ],
    },
});

type Entry = {
    id: number;
    area: string;
    event: string | null;
    description: string;
    subject: string | null;
    user: string | null;
    changes: string[];
    created_at: string | null;
};

const props = defineProps<{
    entries: Paginated<Entry>;
    filters: { area: string | null; user: number | null };
    areas: Option<string>[];
    users: Option[];
}>();

const { onPage, setFilter } = useTableQuery(() => index().url, {
    area: props.filters.area,
    user: props.filters.user,
});

const verbs: Record<string, string> = {
    created: 'Created',
    updated: 'Changed',
    deleted: 'Deleted',
    restored: 'Restored',
    two_factor_reset: 'Reset two-factor sign-in for',
};

function action(entry: Entry): string {
    return entry.event
        ? (verbs[entry.event] ?? entry.description)
        : entry.description;
}

function fieldLabel(field: string): string {
    return field.replaceAll('_id', '').replaceAll('_', ' ');
}
</script>

<template>
    <Head title="Activity log" />

    <div class="admin-page">
        <Heading
            title="Activity log"
            description="Who created, changed or deleted stories, sections, settings and accounts, newest first. Text edits to a story are kept in the story's own History."
        />

        <section class="admin-panel">
            <div class="list-table-shell">
                <DataTable
                    :value="entries.data"
                    lazy
                    paginator
                    :rows="entries.per_page"
                    :total-records="entries.total"
                    :first="(entries.current_page - 1) * entries.per_page"
                    data-key="id"
                    @page="onPage"
                >
                    <template #header>
                        <div class="flex flex-wrap gap-2">
                            <Select
                                :model-value="filters.area"
                                :options="areas"
                                option-label="label"
                                option-value="value"
                                placeholder="All areas"
                                show-clear
                                size="small"
                                class="w-40"
                                @update:model-value="setFilter('area', $event)"
                            />
                            <Select
                                :model-value="filters.user"
                                :options="users"
                                option-label="label"
                                option-value="value"
                                placeholder="Anyone"
                                show-clear
                                filter
                                size="small"
                                class="w-52"
                                @update:model-value="setFilter('user', $event)"
                            />
                        </div>
                    </template>
                    <template #empty>Nothing recorded yet.</template>

                    <Column header="When" class="w-44">
                        <template #body="{ data }">
                            <span class="text-xs">{{
                                data.created_at
                                    ? formatDateTime(data.created_at)
                                    : '—'
                            }}</span>
                        </template>
                    </Column>
                    <Column header="Who" class="w-44">
                        <template #body="{ data }">
                            {{ data.user ?? 'System' }}
                        </template>
                    </Column>
                    <Column header="What">
                        <template #body="{ data }">
                            <div>
                                {{ action(data) }}
                                <span class="font-medium">{{
                                    data.subject ?? ''
                                }}</span>
                            </div>
                            <div
                                v-if="data.changes.length"
                                class="text-xs text-muted-foreground"
                            >
                                Changed:
                                {{ data.changes.map(fieldLabel).join(', ') }}
                            </div>
                        </template>
                    </Column>
                    <Column header="Area" class="w-28">
                        <template #body="{ data }">
                            <Tag :value="data.area" severity="secondary" />
                        </template>
                    </Column>
                </DataTable>
            </div>
        </section>
    </div>
</template>
