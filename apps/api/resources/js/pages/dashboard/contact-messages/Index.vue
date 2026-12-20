<script setup lang="ts">
import { formatDateTime } from '@/lib/datetime';
import { Head, Link } from '@inertiajs/vue3';
import Column from 'primevue/column';
import DataTable from 'primevue/datatable';
import IconField from 'primevue/iconfield';
import InputIcon from 'primevue/inputicon';
import InputText from 'primevue/inputtext';
import SelectButton from 'primevue/selectbutton';
import { computed } from 'vue';
import ContactStatusTag from '@/components/engagement/ContactStatusTag.vue';
import Heading from '@/components/Heading.vue';
import { useTableQuery } from '@/composables/useTableQuery';
import { dashboard } from '@/routes';
import { index, show } from '@/routes/contact-messages';
import type { ContactStatus } from '@/components/engagement/ContactStatusTag.vue';
import type { Paginated } from '@/types/pagination';
import EmptyState from '@/components/content/EmptyState.vue';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Contact messages', href: index() },
        ],
    },
});

type MessageRow = {
    id: number;
    name: string;
    email: string;
    subject: string | null;
    excerpt: string;
    locale: string | null;
    status: ContactStatus;
    created_at: string | null;
};

const props = defineProps<{
    messages: Paginated<MessageRow>;
    filters: { status: ContactStatus | null; search: string | null };
    counts: Partial<Record<ContactStatus, number>>;
    statuses: ContactStatus[];
}>();

const { search, onPage, setFilter } = useTableQuery(() => index().url, {
    search: props.filters.search,
    status: props.filters.status,
});

const statusOptions = computed(() => [
    { value: null, label: 'All' },
    ...props.statuses.map((status) => ({
        value: status,
        label: `${status.charAt(0).toUpperCase()}${status.slice(1)} (${props.counts[status] ?? 0})`,
    })),
]);
</script>

<template>
    <Head title="Contact messages" />

    <div class="admin-page">
        <Heading
            title="Contact messages"
            description="Sent by readers through the contact page."
        />

        <SelectButton
            :model-value="filters.status"
            :options="statusOptions"
            option-label="label"
            option-value="value"
            :allow-empty="false"
            class="self-start"
            @update:model-value="setFilter('status', $event)"
        />

        <section class="admin-panel">
            <div class="list-table-shell">
                <DataTable
                    :value="messages.data"
                    lazy
                    paginator
                    :rows="messages.per_page"
                    :total-records="messages.total"
                    :first="(messages.current_page - 1) * messages.per_page"
                    data-key="id"
                    :row-class="
                        (row: MessageRow) =>
                            row.status === 'new' ? 'font-semibold' : ''
                    "
                    @page="onPage"
                >
                    <template #header>
                        <IconField>
                            <InputIcon class="pi pi-search" />
                            <InputText
                                v-model="search"
                                placeholder="Search name, email or subject"
                                size="small"
                            />
                        </IconField>
                    </template>
                    <template #empty>
                        <EmptyState
                            icon="pi-envelope"
                            title="The inbox is empty"
                            text="Messages sent from the Contact page on the public site arrive here."
                        />
                    </template>

                    <Column header="From" class="w-56">
                        <template #body="{ data }">
                            <div>{{ data.name }}</div>
                            <div
                                class="text-xs font-normal text-muted-foreground"
                            >
                                {{ data.email }}
                            </div>
                        </template>
                    </Column>
                    <Column header="Message">
                        <template #body="{ data }">
                            <Link
                                :href="show(data.id)"
                                class="block hover:underline"
                            >
                                {{ data.subject ?? '(no subject)' }}
                                <span
                                    class="block text-xs font-normal text-muted-foreground"
                                    >{{ data.excerpt }}</span
                                >
                            </Link>
                        </template>
                    </Column>
                    <Column header="Received" class="w-44">
                        <template #body="{ data }">
                            <span class="text-xs font-normal">{{
                                data.created_at
                                    ? formatDateTime(data.created_at)
                                    : '—'
                            }}</span>
                        </template>
                    </Column>
                    <Column header="Status" class="w-28">
                        <template #body="{ data }">
                            <ContactStatusTag :status="data.status" />
                        </template>
                    </Column>
                </DataTable>
            </div>
        </section>
    </div>
</template>
