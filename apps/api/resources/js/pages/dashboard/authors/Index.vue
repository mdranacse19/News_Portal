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
import { create, destroy, edit, index } from '@/routes/authors';
import type { Translations } from '@/types/content';
import type { Paginated } from '@/types/pagination';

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
    filters: { search: string | null };
}>();

const confirm = useConfirm();
const { search, onPage } = useTableQuery(() => index().url, {
    search: props.filters.search,
});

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
        header: 'Delete author',
        message: `Delete ${names(row)[0]}? Their ${row.articles_count} article(s) stay published without a byline.`,
        icon: 'pi pi-exclamation-triangle',
        acceptProps: { label: 'Delete', severity: 'danger' },
        rejectProps: { label: 'Cancel', severity: 'secondary', text: true },
        accept: () =>
            router.delete(destroy(row.id).url, { preserveScroll: true }),
    });
}
</script>

<template>
    <Head title="Authors" />

    <div class="flex flex-1 flex-col gap-4 p-4 md:p-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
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
                        <IconField>
                            <InputIcon class="pi pi-search" />
                            <InputText
                                v-model="search"
                                placeholder="Search authors"
                                size="small"
                            />
                        </IconField>
                    </template>
                    <template #empty>No authors found.</template>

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
                            <div class="flex justify-end gap-1">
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
