<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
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
import { create, destroy, edit, index } from '@/routes/roles';
import type { Paginated } from '@/types/pagination';
import EmptyState from '@/components/content/EmptyState.vue';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Roles & Permissions', href: index() },
        ],
    },
});

type RoleRow = {
    id: number;
    name: string;
    description: string | null;
    users_count: number;
    locked: boolean;
    read_only: boolean;
};

const props = defineProps<{
    roles: Paginated<RoleRow>;
    filters: { search: string | null };
}>();

const confirm = useConfirm();
const { search, onPage } = useTableQuery(() => index().url, {
    search: props.filters.search,
});

function remove(role: RoleRow): void {
    confirm.require({
        header: 'Delete role',
        message: `Delete "${role.name}"? Roles that still have users cannot be deleted.`,
        icon: 'pi pi-exclamation-triangle',
        acceptProps: { label: 'Delete', severity: 'danger' },
        rejectProps: { label: 'Cancel', severity: 'secondary', text: true },
        accept: () =>
            router.delete(destroy(role.id).url, { preserveScroll: true }),
    });
}
</script>

<template>
    <Head title="Roles & Permissions" />

    <div class="admin-page">
        <div class="admin-page__header">
            <Heading
                title="Roles & Permissions"
                description="Newsroom roles and what each one may do."
            />
            <Link v-if="hasPermission('role_create')" :href="create()">
                <Button label="New role" icon="pi pi-plus" size="small" />
            </Link>
        </div>

        <section class="admin-panel">
            <div class="list-table-shell">
                <DataTable
                    :value="roles.data"
                    lazy
                    paginator
                    :rows="roles.per_page"
                    :total-records="roles.total"
                    :first="(roles.current_page - 1) * roles.per_page"
                    :rows-per-page-options="[15, 30, 50]"
                    data-key="id"
                    @page="onPage"
                >
                    <template #header>
                        <IconField>
                            <InputIcon class="pi pi-search" />
                            <InputText
                                v-model="search"
                                placeholder="Search roles"
                                size="small"
                            />
                        </IconField>
                    </template>
                    <template #empty>
                        <EmptyState
                            icon="pi-shield"
                            title="No roles match"
                            text="Clear the search to see every role."
                        />
                    </template>

                    <Column field="name" header="Role">
                        <template #body="{ data }">
                            <div class="flex items-center gap-2">
                                <span class="font-medium">{{ data.name }}</span>
                                <Tag
                                    v-if="data.locked"
                                    value="System"
                                    severity="secondary"
                                />
                            </div>
                            <p
                                v-if="data.description"
                                class="text-xs text-muted-foreground"
                            >
                                {{ data.description }}
                            </p>
                        </template>
                    </Column>
                    <Column field="users_count" header="Users" />
                    <Column class="w-32 text-right">
                        <template #header
                            ><span class="sr-only">Actions</span></template
                        >
                        <template #body="{ data }">
                            <div class="flex justify-end gap-1">
                                <Link
                                    v-if="hasPermission('role_update')"
                                    :href="edit(data.id)"
                                >
                                    <Button
                                        :icon="
                                            data.read_only
                                                ? 'pi pi-eye'
                                                : 'pi pi-pencil'
                                        "
                                        size="small"
                                        text
                                        rounded
                                        :aria-label="
                                            data.read_only ? 'View' : 'Edit'
                                        "
                                    />
                                </Link>
                                <Button
                                    v-if="
                                        hasPermission('role_delete') &&
                                        !data.locked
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
