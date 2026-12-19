<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import Button from 'primevue/button';
import Column from 'primevue/column';
import DataTable from 'primevue/datatable';
import IconField from 'primevue/iconfield';
import InputIcon from 'primevue/inputicon';
import InputText from 'primevue/inputtext';
import Select from 'primevue/select';
import Tag from 'primevue/tag';
import { useConfirm } from 'primevue/useconfirm';
import Heading from '@/components/Heading.vue';
import ScheduleStatusTag from '@/components/monetization/ScheduleStatusTag.vue';
import { useTableQuery } from '@/composables/useTableQuery';
import { hasPermission } from '@/lib/authorization';
import { scheduleWindow } from '@/lib/schedule';
import { dashboard } from '@/routes';
import { create, destroy, edit, index } from '@/routes/advertisements';
import type { Option } from '@/types/content';
import type {
    AdType,
    PlacementOption,
    ScheduleStatus,
} from '@/types/monetization';
import type { Paginated } from '@/types/pagination';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Advertisements', href: index() },
        ],
    },
});

type AdRow = {
    id: number;
    name: string;
    type: AdType;
    placement: string;
    device: string;
    locale: string | null;
    thumb_url: string | null;
    priority: number;
    impressions: number;
    clicks: number;
    ctr: number | null;
    starts_at: string | null;
    ends_at: string | null;
    status: ScheduleStatus;
};

const props = defineProps<{
    ads: Paginated<AdRow>;
    filters: {
        placement: string | null;
        type: string | null;
        search: string | null;
    };
    placements: PlacementOption[];
    types: Option<string>[];
    devices: Option<string>[];
}>();

const confirm = useConfirm();
const { search, onPage, setFilter } = useTableQuery(() => index().url, {
    search: props.filters.search,
    placement: props.filters.placement,
    type: props.filters.type,
});

const typeIcons: Record<AdType, string> = {
    image: 'pi pi-image',
    html: 'pi pi-code',
    adsense: 'pi pi-google',
};

function remove(row: AdRow): void {
    confirm.require({
        header: 'Delete ad',
        message: `Delete "${row.name}" and its statistics?`,
        icon: 'pi pi-exclamation-triangle',
        acceptProps: { label: 'Delete', severity: 'danger' },
        rejectProps: { label: 'Cancel', severity: 'secondary', text: true },
        accept: () =>
            router.delete(destroy(row.id).url, { preserveScroll: true }),
    });
}
</script>

<template>
    <Head title="Advertisements" />

    <div class="flex flex-1 flex-col gap-4 p-4 md:p-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <Heading
                title="Advertisements"
                description="Paid placements with impression and click counts."
            />
            <Link v-if="hasPermission('advertisement_create')" :href="create()">
                <Button label="New ad" icon="pi pi-plus" size="small" />
            </Link>
        </div>

        <section class="admin-panel">
            <div class="list-table-shell">
                <DataTable
                    :value="ads.data"
                    lazy
                    paginator
                    :rows="ads.per_page"
                    :total-records="ads.total"
                    :first="(ads.current_page - 1) * ads.per_page"
                    data-key="id"
                    @page="onPage"
                >
                    <template #header>
                        <div class="flex flex-wrap gap-2">
                            <IconField>
                                <InputIcon class="pi pi-search" />
                                <InputText
                                    v-model="search"
                                    placeholder="Search ads"
                                    size="small"
                                />
                            </IconField>
                            <Select
                                :model-value="filters.placement"
                                :options="placements"
                                option-label="label"
                                option-value="value"
                                placeholder="All placements"
                                show-clear
                                size="small"
                                @update:model-value="
                                    setFilter('placement', $event)
                                "
                            />
                            <Select
                                :model-value="filters.type"
                                :options="types"
                                option-label="label"
                                option-value="value"
                                placeholder="All types"
                                show-clear
                                size="small"
                                @update:model-value="setFilter('type', $event)"
                            />
                        </div>
                    </template>
                    <template #empty>No ads yet.</template>

                    <Column header="Ad">
                        <template #body="{ data }">
                            <div class="flex items-center gap-3">
                                <img
                                    v-if="data.thumb_url"
                                    :src="data.thumb_url"
                                    alt=""
                                    class="h-10 w-16 rounded object-cover"
                                />
                                <span
                                    v-else
                                    class="flex h-10 w-16 items-center justify-center rounded bg-muted text-muted-foreground"
                                >
                                    <i
                                        :class="typeIcons[data.type as AdType]"
                                    />
                                </span>
                                <div>
                                    <div class="font-medium">
                                        {{ data.name }}
                                    </div>
                                    <div class="text-xs text-muted-foreground">
                                        {{ data.placement }} ·
                                        {{ data.device }} ·
                                        {{
                                            data.locale?.toUpperCase() ?? 'All'
                                        }}
                                    </div>
                                </div>
                            </div>
                        </template>
                    </Column>
                    <Column header="Type" class="w-24">
                        <template #body="{ data }">
                            <Tag :value="data.type" severity="secondary" />
                        </template>
                    </Column>
                    <Column header="Impressions" class="w-28">
                        <template #body="{ data }">
                            {{ data.impressions.toLocaleString() }}
                        </template>
                    </Column>
                    <Column header="Clicks" class="w-24">
                        <template #body="{ data }">
                            {{ data.clicks.toLocaleString() }}
                        </template>
                    </Column>
                    <Column header="CTR" class="w-20">
                        <template #body="{ data }">
                            {{ data.ctr === null ? '—' : `${data.ctr}%` }}
                        </template>
                    </Column>
                    <Column header="Window">
                        <template #body="{ data }">
                            <span class="text-xs">{{
                                scheduleWindow(data.starts_at, data.ends_at)
                            }}</span>
                        </template>
                    </Column>
                    <Column header="Status" class="w-28">
                        <template #body="{ data }">
                            <ScheduleStatusTag :status="data.status" />
                        </template>
                    </Column>
                    <Column class="w-28">
                        <template #header
                            ><span class="sr-only">Actions</span></template
                        >
                        <template #body="{ data }">
                            <div class="flex justify-end gap-1">
                                <Link
                                    v-if="hasPermission('advertisement_update')"
                                    :href="edit(data.id)"
                                >
                                    <Button
                                        icon="pi pi-pencil"
                                        size="small"
                                        text
                                        rounded
                                        aria-label="Edit"
                                    />
                                </Link>
                                <Button
                                    v-if="hasPermission('advertisement_delete')"
                                    icon="pi pi-trash"
                                    size="small"
                                    severity="danger"
                                    text
                                    rounded
                                    aria-label="Delete"
                                    @click="remove(data)"
                                />
                            </div>
                        </template>
                    </Column>
                </DataTable>
            </div>
        </section>
    </div>
</template>
