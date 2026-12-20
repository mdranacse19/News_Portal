<script setup lang="ts">
import { formatDateTime } from '@/lib/datetime';
import { Head, Link, router } from '@inertiajs/vue3';
import Button from 'primevue/button';
import Column from 'primevue/column';
import DataTable from 'primevue/datatable';
import IconField from 'primevue/iconfield';
import InputIcon from 'primevue/inputicon';
import InputText from 'primevue/inputtext';
import SelectButton from 'primevue/selectbutton';
import Tag from 'primevue/tag';
import { useConfirm } from 'primevue/useconfirm';
import { computed, ref, watch } from 'vue';
import type { GalleryType } from '@/components/galleries/GalleryForm.vue';
import Heading from '@/components/Heading.vue';
import { useTableQuery } from '@/composables/useTableQuery';
import { hasPermission } from '@/lib/authorization';
import { dashboard } from '@/routes';
import { create, destroy, edit, index, restore } from '@/routes/galleries';
import type { Translations } from '@/types/content';
import type { Paginated } from '@/types/pagination';
import EmptyState from '@/components/content/EmptyState.vue';
import TrashToggle from '@/components/content/TrashToggle.vue';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Galleries', href: index() },
        ],
    },
});

type GalleryRow = {
    id: number;
    translations: Translations<'title'>;
    cover_url: string | null;
    items_count: number;
    status: 'draft' | 'published';
    is_featured: boolean;
    published_at: string | null;
    public_url: string | null;
};

const props = defineProps<{
    galleries: Paginated<GalleryRow>;
    type: GalleryType;
    types: GalleryType[];
    filters: { search: string | null; trashed: boolean };
}>();

const confirm = useConfirm();
const { search, onPage, setFilter } = useTableQuery(() => index().url, {
    search: props.filters.search,
    type: props.type,
    trashed: props.filters.trashed,
});
const trashed = ref(props.filters.trashed);
watch(trashed, (value) => setFilter('trashed', value));

const typeOptions = computed(() =>
    props.types.map((value) => ({
        value,
        label: value === 'photo' ? 'Photo galleries' : 'Video galleries',
    })),
);

function titles(row: GalleryRow): string {
    return (
        Object.values(row.translations)
            .map((t) => t.title)
            .filter(Boolean)
            .join(' / ') || `Gallery #${row.id}`
    );
}

function remove(row: GalleryRow): void {
    confirm.require({
        header: 'Move gallery to trash',
        message: `Move "${titles(row)}" to trash? It leaves the site at once; you can restore it from Show trash.`,
        icon: 'pi pi-exclamation-triangle',
        acceptProps: { label: 'Move to trash', severity: 'danger' },
        rejectProps: { label: 'Cancel', severity: 'secondary', text: true },
        accept: () =>
            router.delete(destroy(row.id).url, { preserveScroll: true }),
    });
}
</script>

<template>
    <Head title="Galleries" />

    <div class="admin-page">
        <div class="admin-page__header">
            <Heading
                title="Galleries"
                description="Photo stories and video collections."
            />
            <Link
                v-if="hasPermission(`gallery_${type}_create`)"
                :href="create({ query: { type } })"
            >
                <Button
                    :label="
                        type === 'photo'
                            ? 'New photo gallery'
                            : 'New video gallery'
                    "
                    icon="pi pi-plus"
                    size="small"
                />
            </Link>
        </div>

        <SelectButton
            v-if="typeOptions.length > 1"
            :model-value="type"
            :options="typeOptions"
            option-label="label"
            option-value="value"
            :allow-empty="false"
            class="self-start"
            @update:model-value="setFilter('type', $event)"
        />

        <section class="admin-panel">
            <div class="list-table-shell">
                <DataTable
                    :value="galleries.data"
                    lazy
                    paginator
                    :rows="galleries.per_page"
                    :total-records="galleries.total"
                    :first="(galleries.current_page - 1) * galleries.per_page"
                    data-key="id"
                    @page="onPage"
                >
                    <template #header>
                        <div
                            class="flex flex-wrap items-center justify-between gap-3"
                        >
                            <IconField>
                                <InputIcon class="pi pi-search" />
                                <InputText
                                    v-model="search"
                                    placeholder="Search galleries"
                                    size="small"
                                />
                            </IconField>
                            <TrashToggle v-model="trashed" />
                        </div>
                    </template>
                    <template #empty>
                        <EmptyState
                            v-if="filters.trashed"
                            icon="pi-trash"
                            title="Trash is empty"
                            text="Deleted galleries wait here until you restore them."
                        />
                        <EmptyState
                            v-else
                            icon="pi-images"
                            title="No galleries yet"
                            text="A gallery is a set of photos or videos with its own page on the site."
                        />
                    </template>

                    <Column header="Gallery">
                        <template #body="{ data }">
                            <div class="flex items-center gap-3">
                                <img
                                    v-if="data.cover_url"
                                    :src="data.cover_url"
                                    alt=""
                                    class="h-10 w-16 rounded object-cover"
                                />
                                <span
                                    v-else
                                    class="flex h-10 w-16 items-center justify-center rounded bg-muted text-muted-foreground"
                                    ><i
                                        :class="
                                            type === 'photo'
                                                ? 'pi pi-images'
                                                : 'pi pi-video'
                                        "
                                /></span>
                                <div>
                                    <div class="font-medium">
                                        {{ titles(data) }}
                                    </div>
                                    <a
                                        v-if="
                                            data.public_url && !filters.trashed
                                        "
                                        :href="data.public_url"
                                        target="_blank"
                                        rel="noopener"
                                        class="text-xs text-muted-foreground underline"
                                        >View on site</a
                                    >
                                </div>
                            </div>
                        </template>
                    </Column>
                    <Column header="Items" class="w-20">
                        <template #body="{ data }">{{
                            data.items_count
                        }}</template>
                    </Column>
                    <Column header="Status" class="w-36">
                        <template #body="{ data }">
                            <div class="flex gap-1">
                                <Tag
                                    :value="
                                        data.status === 'published'
                                            ? 'Published'
                                            : 'Draft'
                                    "
                                    :severity="
                                        data.status === 'published'
                                            ? 'success'
                                            : 'secondary'
                                    "
                                />
                                <Tag
                                    v-if="data.is_featured"
                                    value="Featured"
                                    severity="info"
                                />
                            </div>
                        </template>
                    </Column>
                    <Column header="Published" class="w-44">
                        <template #body="{ data }">
                            <span class="text-xs">{{
                                data.published_at
                                    ? formatDateTime(data.published_at)
                                    : '—'
                            }}</span>
                        </template>
                    </Column>
                    <Column class="w-28">
                        <template #header
                            ><span class="sr-only">Actions</span></template
                        >
                        <template #body="{ data }">
                            <div
                                v-if="filters.trashed"
                                class="flex justify-end gap-1"
                            >
                                <Button
                                    v-if="
                                        hasPermission(`gallery_${type}_delete`)
                                    "
                                    icon="pi pi-replay"
                                    size="small"
                                    text
                                    rounded
                                    aria-label="Restore"
                                    @click="
                                        router.post(
                                            restore(data.id).url,
                                            {},
                                            { preserveScroll: true },
                                        )
                                    "
                                />
                            </div>
                            <div v-else class="flex justify-end gap-1">
                                <Link
                                    v-if="
                                        hasPermission(`gallery_${type}_update`)
                                    "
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
                                    v-if="
                                        hasPermission(`gallery_${type}_delete`)
                                    "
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
