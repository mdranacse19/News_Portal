<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import Avatar from 'primevue/avatar';
import Button from 'primevue/button';
import Column from 'primevue/column';
import DataTable from 'primevue/datatable';
import IconField from 'primevue/iconfield';
import InputIcon from 'primevue/inputicon';
import InputText from 'primevue/inputtext';
import Tag from 'primevue/tag';
import { useConfirm } from 'primevue/useconfirm';
import Heading from '@/components/Heading.vue';
import { useTableQuery } from '@/composables/useTableQuery';
import { hasPermission } from '@/lib/authorization';
import { dashboard } from '@/routes';
import { create, destroy, edit, index, restore } from '@/routes/authors';
import type { Translations } from '@/types/content';
import type { Paginated } from '@/types/pagination';
import EmptyState from '@/components/content/EmptyState.vue';
import TrashToggle from '@/components/content/TrashToggle.vue';
import { ref, watch } from 'vue';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Authors', href: index() },
        ],
    },
});

type AuthorRow = {
    id: number;
    translations: Translations<'name' | 'designation'>;
    email: string | null;
    photo_url: string | null;
    user: string | null;
    is_active: boolean;
    articles_count: number;
};

const props = defineProps<{
    authors: Paginated<AuthorRow>;
    filters: { search: string | null; trashed: boolean };
}>();

const confirm = useConfirm();
const { search, onPage, setFilter } = useTableQuery(() => index().url, {
    search: props.filters.search,
    trashed: props.filters.trashed,
});
const trashed = ref(props.filters.trashed);
watch(trashed, (value) => setFilter('trashed', value));

function names(row: AuthorRow): string[] {
    return Object.values(row.translations)
        .map((t) => t.name)
        .filter((n): n is string => !!n);
}

function designations(row: AuthorRow): string {
    return Object.values(row.translations)
        .map((t) => t.designation)
        .filter(Boolean)
        .join(' / ');
}

function remove(row: AuthorRow): void {
    confirm.require({
        header: 'Move author to trash',
        message: `Move ${names(row)[0]} to trash? Their ${row.articles_count} story(ies) stay published without a byline until you restore them from Show trash.`,
        icon: 'pi pi-exclamation-triangle',
        acceptProps: { label: 'Move to trash', severity: 'danger' },
        rejectProps: { label: 'Cancel', severity: 'secondary', text: true },
        accept: () =>
            router.delete(destroy(row.id).url, { preserveScroll: true }),
    });
}
</script>

<template>
    <Head title="Authors" />

    <div class="admin-page">
        <div class="admin-page__header">
            <Heading title="Authors" description="Bylines shown on stories." />
            <Link v-if="hasPermission('author_create')" :href="create()">
                <Button label="New author" icon="pi pi-plus" size="small" />
            </Link>
        </div>

        <section class="admin-panel">
            <div class="list-table-shell">
                <DataTable
                    :value="authors.data"
                    lazy
                    paginator
                    :rows="authors.per_page"
                    :total-records="authors.total"
                    :first="(authors.current_page - 1) * authors.per_page"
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
                                    placeholder="Search authors"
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
                            text="Deleted authors wait here until you restore them."
                        />
                        <EmptyState
                            v-else
                            icon="pi-id-card"
                            title="No authors match"
                            text="Authors are the names printed on stories (bylines). They do not need to log in."
                        />
                    </template>

                    <Column header="Author">
                        <template #body="{ data }">
                            <div class="flex items-center gap-3">
                                <Avatar
                                    :image="data.photo_url ?? undefined"
                                    :label="
                                        data.photo_url
                                            ? undefined
                                            : (names(data)[0] ?? '?').charAt(0)
                                    "
                                    shape="circle"
                                />
                                <div>
                                    <div class="font-medium">
                                        {{ names(data).join(' / ') }}
                                    </div>
                                    <div class="text-xs text-muted-foreground">
                                        {{ designations(data) }}
                                    </div>
                                </div>
                            </div>
                        </template>
                    </Column>
                    <Column header="Staff account">
                        <template #body="{ data }">
                            <span class="text-xs">{{ data.user ?? '—' }}</span>
                        </template>
                    </Column>
                    <Column
                        field="articles_count"
                        header="Articles"
                        class="w-24"
                    />
                    <Column header="Status" class="w-28">
                        <template #body="{ data }">
                            <Tag
                                :value="data.is_active ? 'Active' : 'Inactive'"
                                :severity="data.is_active ? 'success' : 'warn'"
                            />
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
                                    v-if="hasPermission('author_delete')"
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
                                    v-if="hasPermission('author_update')"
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
                                    v-if="hasPermission('author_delete')"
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
