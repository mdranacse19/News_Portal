<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import Button from 'primevue/button';
import Column from 'primevue/column';
import DataTable from 'primevue/datatable';
import IconField from 'primevue/iconfield';
import InputIcon from 'primevue/inputicon';
import InputText from 'primevue/inputtext';
import Select from 'primevue/select';
import ToggleSwitch from 'primevue/toggleswitch';
import { useConfirm } from 'primevue/useconfirm';
import Heading from '@/components/Heading.vue';
import ScheduleStatusTag from '@/components/monetization/ScheduleStatusTag.vue';
import { useTableQuery } from '@/composables/useTableQuery';
import { hasPermission } from '@/lib/authorization';
import { scheduleWindow } from '@/lib/schedule';
import { dashboard } from '@/routes';
import { create, destroy, edit, index, toggle } from '@/routes/banners';
import type { PlacementOption, ScheduleStatus } from '@/types/monetization';
import type { Paginated } from '@/types/pagination';
import EmptyState from '@/components/content/EmptyState.vue';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Banners', href: index() },
        ],
    },
});

type BannerRow = {
    id: number;
    title: string;
    placement: string;
    thumb_url: string | null;
    link_url: string | null;
    locale: string | null;
    starts_at: string | null;
    ends_at: string | null;
    sort_order: number;
    is_active: boolean;
    status: ScheduleStatus;
};

const props = defineProps<{
    banners: Paginated<BannerRow>;
    filters: { placement: string | null; search: string | null };
    placements: PlacementOption[];
}>();

const confirm = useConfirm();
const { search, onPage, setFilter } = useTableQuery(() => index().url, {
    search: props.filters.search,
    placement: props.filters.placement,
});

function toggleRow(row: BannerRow): void {
    router.post(toggle(row.id).url, {}, { preserveScroll: true });
}

function remove(row: BannerRow): void {
    confirm.require({
        header: 'Delete banner',
        message: `Delete "${row.title}"?`,
        icon: 'pi pi-exclamation-triangle',
        acceptProps: { label: 'Delete', severity: 'danger' },
        rejectProps: { label: 'Cancel', severity: 'secondary', text: true },
        accept: () =>
            router.delete(destroy(row.id).url, { preserveScroll: true }),
    });
}
</script>

<template>
    <Head title="Banners" />

    <div class="admin-page">
        <div class="admin-page__header">
            <Heading
                title="Banners"
                description="Your own promotions (events, subscriptions, partner logos). A banner fills an ad space when no paid advertisement is live there; AdSense fills whatever is left."
            />
            <Link v-if="hasPermission('banner_create')" :href="create()">
                <Button label="New banner" icon="pi pi-plus" size="small" />
            </Link>
        </div>

        <section class="admin-panel">
            <div class="list-table-shell">
                <DataTable
                    :value="banners.data"
                    lazy
                    paginator
                    :rows="banners.per_page"
                    :total-records="banners.total"
                    :first="(banners.current_page - 1) * banners.per_page"
                    data-key="id"
                    @page="onPage"
                >
                    <template #header>
                        <div class="flex flex-wrap gap-2">
                            <IconField>
                                <InputIcon class="pi pi-search" />
                                <InputText
                                    v-model="search"
                                    placeholder="Search banners"
                                    size="small"
                                />
                            </IconField>
                            <Select
                                :model-value="filters.placement"
                                :options="placements"
                                option-label="label"
                                option-value="value"
                                placeholder="All places"
                                show-clear
                                size="small"
                                @update:model-value="
                                    setFilter('placement', $event)
                                "
                            />
                        </div>
                    </template>
                    <template #empty>
                        <EmptyState
                            icon="pi-images"
                            title="No banners"
                            text="Banners promote your own events or products in ad spaces that no paid ad is using."
                        />
                    </template>

                    <Column header="Banner">
                        <template #body="{ data }">
                            <div class="flex items-center gap-3">
                                <img
                                    v-if="data.thumb_url"
                                    :src="data.thumb_url"
                                    alt=""
                                    class="h-10 w-16 rounded object-cover"
                                />
                                <div>
                                    <div class="font-medium">
                                        {{ data.title }}
                                    </div>
                                    <div
                                        class="max-w-xs truncate text-xs text-muted-foreground"
                                    >
                                        {{ data.link_url ?? 'No link' }}
                                    </div>
                                </div>
                            </div>
                        </template>
                    </Column>
                    <Column field="placement" header="Where it shows" />
                    <Column header="Language" class="w-24">
                        <template #body="{ data }">
                            {{ data.locale?.toUpperCase() ?? 'All' }}
                        </template>
                    </Column>
                    <Column header="Runs">
                        <template #body="{ data }">
                            <span class="text-xs">{{
                                scheduleWindow(data.starts_at, data.ends_at)
                            }}</span>
                        </template>
                    </Column>
                    <Column header="Status" class="w-44">
                        <template #body="{ data }">
                            <div class="flex items-center gap-2">
                                <ToggleSwitch
                                    v-if="hasPermission('banner_update')"
                                    :model-value="data.is_active"
                                    :aria-label="`Switch ${data.title} ${data.is_active ? 'off' : 'on'}`"
                                    @update:model-value="toggleRow(data)"
                                />
                                <ScheduleStatusTag :status="data.status" />
                            </div>
                        </template>
                    </Column>
                    <Column class="w-28">
                        <template #header
                            ><span class="sr-only">Actions</span></template
                        >
                        <template #body="{ data }">
                            <div class="flex justify-end gap-1">
                                <Link
                                    v-if="hasPermission('banner_update')"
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
                                    v-if="hasPermission('banner_delete')"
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
