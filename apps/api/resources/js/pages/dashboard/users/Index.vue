<script setup lang="ts">
import { newsroomTimeZone } from '@/lib/datetime';
import { Head, Link, router } from '@inertiajs/vue3';
import Button from 'primevue/button';
import Column from 'primevue/column';
import DataTable from 'primevue/datatable';
import IconField from 'primevue/iconfield';
import InputIcon from 'primevue/inputicon';
import InputText from 'primevue/inputtext';
import Tag from 'primevue/tag';
import ToggleSwitch from 'primevue/toggleswitch';
import { useConfirm } from 'primevue/useconfirm';
import { ref } from 'vue';
import Heading from '@/components/Heading.vue';
import { useTableQuery } from '@/composables/useTableQuery';
import { hasPermission } from '@/lib/authorization';
import { dashboard } from '@/routes';
import { impersonate } from '@/routes/developer';
import { create, destroy, edit, index, restore } from '@/routes/users';
import type { Paginated } from '@/types/pagination';
import EmptyState from '@/components/content/EmptyState.vue';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Users', href: index() },
        ],
    },
});

type UserRow = {
    id: number;
    name: string;
    email: string;
    phone: string | null;
    is_active: boolean;
    role: string | null;
    last_login_at: string | null;
    deleted_at: string | null;
    can: {
        update: boolean;
        delete: boolean;
        restore: boolean;
        impersonate: boolean;
    };
};

const props = defineProps<{
    users: Paginated<UserRow>;
    filters: { search: string | null; trashed: boolean };
}>();

const confirm = useConfirm();
const trashed = ref(props.filters.trashed);
const { search, onPage, setFilter } = useTableQuery(() => index().url, {
    search: props.filters.search,
    trashed: props.filters.trashed,
});

const dateFormat = new Intl.DateTimeFormat(undefined, {
    timeZone: newsroomTimeZone(),
    dateStyle: 'medium',
    timeStyle: 'short',
});

function remove(user: UserRow): void {
    confirm.require({
        header: 'Remove user',
        message: `Remove ${user.name}? They will no longer be able to sign in. You can restore the account later.`,
        icon: 'pi pi-exclamation-triangle',
        acceptProps: { label: 'Remove', severity: 'danger' },
        rejectProps: { label: 'Cancel', severity: 'secondary', text: true },
        accept: () =>
            router.delete(destroy(user.id).url, { preserveScroll: true }),
    });
}

function switchInto(user: UserRow): void {
    confirm.require({
        header: 'Switch account',
        message: `Act as ${user.name}? Every change you make is recorded in the developer log.`,
        icon: 'pi pi-arrow-right-arrow-left',
        acceptProps: { label: 'Switch' },
        rejectProps: { label: 'Cancel', severity: 'secondary', text: true },
        accept: () => router.post(impersonate(user.id).url),
    });
}
</script>

<template>
    <Head title="Users" />

    <div class="admin-page">
        <div class="admin-page__header">
            <Heading
                title="Users"
                description="Newsroom staff accounts and their roles."
            />
            <Link v-if="hasPermission('user_create')" :href="create()">
                <Button label="New user" icon="pi pi-plus" size="small" />
            </Link>
        </div>

        <section class="admin-panel">
            <div class="list-table-shell">
                <DataTable
                    :value="users.data"
                    lazy
                    paginator
                    :rows="users.per_page"
                    :total-records="users.total"
                    :first="(users.current_page - 1) * users.per_page"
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
                                    placeholder="Search name or email"
                                    size="small"
                                />
                            </IconField>
                            <label class="flex items-center gap-2 text-sm">
                                <ToggleSwitch
                                    v-model="trashed"
                                    @update:model-value="
                                        setFilter('trashed', $event)
                                    "
                                />
                                Show removed
                            </label>
                        </div>
                    </template>
                    <template #empty>
                        <EmptyState
                            icon="pi-users"
                            title="No users match"
                            text="Clear the search, or use New user to invite an editor or reporter."
                        />
                    </template>

                    <Column header="User">
                        <template #body="{ data }">
                            <div class="font-medium">{{ data.name }}</div>
                            <div class="text-xs text-muted-foreground">
                                {{ data.email }}
                            </div>
                        </template>
                    </Column>
                    <Column field="role" header="Role">
                        <template #body="{ data }">
                            <Tag
                                v-if="data.role"
                                :value="data.role"
                                severity="secondary"
                            />
                        </template>
                    </Column>
                    <Column header="Status">
                        <template #body="{ data }">
                            <Tag
                                v-if="data.deleted_at"
                                value="Removed"
                                severity="danger"
                            />
                            <Tag
                                v-else
                                :value="data.is_active ? 'Active' : 'Inactive'"
                                :severity="data.is_active ? 'success' : 'warn'"
                            />
                        </template>
                    </Column>
                    <Column header="Last sign-in">
                        <template #body="{ data }">
                            <span class="text-xs text-muted-foreground">{{
                                data.last_login_at
                                    ? dateFormat.format(
                                          new Date(data.last_login_at),
                                      )
                                    : 'Never'
                            }}</span>
                        </template>
                    </Column>
                    <Column class="w-40">
                        <template #header
                            ><span class="sr-only">Actions</span></template
                        >
                        <template #body="{ data }">
                            <div class="flex justify-end gap-1">
                                <Button
                                    v-if="data.can.impersonate"
                                    v-tooltip.left="'Switch into this account'"
                                    icon="pi pi-arrow-right-arrow-left"
                                    size="small"
                                    text
                                    rounded
                                    aria-label="Switch into account"
                                    data-test="impersonate"
                                    @click="switchInto(data)"
                                />
                                <Link
                                    v-if="data.can.update && !data.deleted_at"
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
                                    v-if="data.can.restore"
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
                                <Button
                                    v-else-if="
                                        data.can.delete && !data.deleted_at
                                    "
                                    icon="pi pi-trash"
                                    size="small"
                                    severity="danger"
                                    text
                                    rounded
                                    aria-label="Remove"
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
