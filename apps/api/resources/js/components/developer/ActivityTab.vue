<script setup lang="ts">
import { useI18n } from '@/composables/useI18n';
import { consoleGet, errorMessage } from '@/lib/developerApi';
import { activity as activityRoute } from '@/routes/developer';
import { refDebounced } from '@vueuse/core';
import Button from 'primevue/button';
import Column from 'primevue/column';
import DataTable from 'primevue/datatable';
import InputText from 'primevue/inputtext';
import Select from 'primevue/select';
import Tag from 'primevue/tag';
import { useToast } from '@/composables/useToast';
import { onMounted, ref, watch } from 'vue';

const { t } = useI18n();
const toast = useToast();

const ACTIONS = [
    { label: 'SQL', value: 'sql' },
    { label: 'Artisan', value: 'artisan' },
    { label: 'Account switching', value: 'impersonation' },
    { label: 'Database', value: 'database' },
    { label: 'Backups', value: 'backup' },
    { label: 'Logs', value: 'logs' },
    { label: 'Maintenance', value: 'maintenance' },
    { label: 'Cache', value: 'cache' },
];

const rows = ref<any[]>([]);
const total = ref(0);
const perPage = ref(25);
const page = ref(1);
const loading = ref(false);
const action = ref<string | null>(null);
const status = ref<string | null>(null);
const search = ref('');
const debouncedSearch = refDebounced(search, 400);
const expandedRows = ref({});

const load = async () => {
    loading.value = true;

    try {
        const query: Record<string, string | number> = {
            page: page.value,
            per_page: perPage.value,
        };
        if (action.value) query.action = action.value;
        if (status.value) query.status = status.value;
        if (debouncedSearch.value) query.search = debouncedSearch.value;

        const data = await consoleGet(activityRoute({ query }).url);
        rows.value = data.data;
        total.value = data.total;
    } catch (e) {
        toast.add({
            severity: 'error',
            summary: t('Failed'),
            detail: errorMessage(e),
            life: 6000,
            group: 'br',
        });
    } finally {
        loading.value = false;
    }
};

const onPage = (event: { page: number; rows: number }) => {
    page.value = event.page + 1;
    perPage.value = event.rows;
    load();
};

const summary = (row: any): string => {
    const details = row.details ?? {};

    return (
        details.sql ??
        details.command ??
        details.path ??
        details.file ??
        row.message ??
        ''
    );
};

watch([action, status, debouncedSearch], () => {
    page.value = 1;
    load();
});

onMounted(load);
</script>

<template>
    <div class="flex flex-col gap-3">
        <div class="flex flex-wrap items-center gap-2">
            <Select
                v-model="action"
                :options="ACTIONS"
                optionLabel="label"
                optionValue="value"
                showClear
                :placeholder="t('All actions')"
                size="small"
                class="w-52"
            />
            <Select
                v-model="status"
                :options="['success', 'failed']"
                showClear
                :placeholder="t('Any status')"
                size="small"
                class="w-36"
            />
            <InputText
                v-model="search"
                size="small"
                :placeholder="t('Search')"
                class="w-60"
            />
            <Button
                icon="pi pi-refresh"
                size="small"
                severity="secondary"
                text
                :loading="loading"
                @click="load"
            />
        </div>

        <section class="admin-panel">
            <div
                class="admin-panel__body admin-panel__body--flush list-table-shell"
            >
                <DataTable
                    v-model:expandedRows="expandedRows"
                    :value="rows"
                    dataKey="id"
                    lazy
                    paginator
                    :rows="perPage"
                    :rowsPerPageOptions="[25, 50, 100]"
                    :totalRecords="total"
                    :loading="loading"
                    size="small"
                    stripedRows
                    @page="onPage"
                >
                    <template #empty>{{ t('No activity yet.') }}</template>
                    <Column expander style="width: 3rem" />
                    <Column :header="t('When')" style="width: 170px">
                        <template #body="{ data }">{{
                            new Date(data.created_at).toLocaleString()
                        }}</template>
                    </Column>
                    <Column :header="t('Developer')">
                        <template #body="{ data }">{{
                            data.user?.name ?? data.user?.email ?? '—'
                        }}</template>
                    </Column>
                    <Column :header="t('Action')">
                        <template #body="{ data }"
                            ><code class="text-xs">{{
                                data.action
                            }}</code></template
                        >
                    </Column>
                    <Column :header="t('Status')">
                        <template #body="{ data }">
                            <Tag
                                :severity="
                                    data.status === 'success'
                                        ? 'success'
                                        : 'danger'
                                "
                                :value="data.status"
                            />
                        </template>
                    </Column>
                    <Column :header="t('Details')">
                        <template #body="{ data }">
                            <span
                                class="line-clamp-1 max-w-xl font-mono text-xs"
                                :title="summary(data)"
                            >
                                <template v-if="data.target"
                                    >→ {{ data.target.name }} · </template
                                >{{ summary(data) }}
                            </span>
                        </template>
                    </Column>
                    <Column :header="t('Time')" style="width: 80px">
                        <template #body="{ data }">{{
                            data.duration_ms !== null &&
                            data.duration_ms !== undefined
                                ? `${data.duration_ms} ms`
                                : '—'
                        }}</template>
                    </Column>
                    <template #expansion="{ data }">
                        <div class="grid gap-2 p-3 text-xs">
                            <div v-if="data.message">
                                <strong>{{ t('Message') }}:</strong>
                                {{ data.message }}
                            </div>
                            <div><strong>IP:</strong> {{ data.ip ?? '—' }}</div>
                            <pre
                                class="max-h-80 overflow-auto rounded bg-zinc-950 p-3 font-mono whitespace-pre-wrap text-zinc-100"
                                >{{
                                    JSON.stringify(
                                        {
                                            details: data.details,
                                            target: data.target,
                                        },
                                        null,
                                        2,
                                    )
                                }}</pre>
                        </div>
                    </template>
                </DataTable>
            </div>
        </section>
    </div>
</template>
