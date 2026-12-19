<script setup lang="ts">
import { useI18n } from '@/composables/useI18n';
import {
    ConsoleError,
    consoleGet,
    consolePost,
    errorMessage,
    type ConsoleTools,
} from '@/lib/developerApi';
import { schema as schemaRoute, sql as sqlRoute } from '@/routes/developer';
import Button from 'primevue/button';
import Column from 'primevue/column';
import DataTable from 'primevue/datatable';
import InputText from 'primevue/inputtext';
import Message from 'primevue/message';
import Textarea from 'primevue/textarea';
import { computed, onMounted, ref } from 'vue';

const props = defineProps<{ tools: ConsoleTools }>();

const { t } = useI18n();
const HISTORY_KEY = 'tilecore_dev_sql_history';

const sql = ref('SELECT * FROM users LIMIT 10');
const running = ref(false);
const error = ref('');
const pendingWrite = ref<string | null>(null);
const result = ref<any>(null);
const history = ref<string[]>(
    JSON.parse(localStorage.getItem(HISTORY_KEY) ?? '[]'),
);

// Schema sidebar
const tables = ref<Array<{ name: string; size: number | null }>>([]);
const tableFilter = ref('');
const expanded = ref<string | null>(null);
const columns = ref<
    Record<string, Array<{ name: string; type: string; nullable: boolean }>>
>({});

const filteredTables = computed(() =>
    tables.value.filter((table) =>
        table.name.toLowerCase().includes(tableFilter.value.toLowerCase()),
    ),
);

const rows = computed(() =>
    (result.value?.rows ?? []).map((row: unknown[]) =>
        Object.fromEntries(row.map((value, index) => [`c${index}`, value])),
    ),
);

const remember = (statement: string) => {
    history.value = [
        statement,
        ...history.value.filter((item) => item !== statement),
    ].slice(0, 20);
    localStorage.setItem(HISTORY_KEY, JSON.stringify(history.value));
};

const run = async (confirmWrite = false) => {
    const statement = sql.value.trim();

    if (!statement || running.value) {
        return;
    }

    running.value = true;
    error.value = '';

    if (!confirmWrite) {
        pendingWrite.value = null;
    }

    try {
        result.value = await consolePost(sqlRoute().url, {
            sql: statement,
            confirm_write: confirmWrite,
        });
        pendingWrite.value = null;
        remember(statement);
    } catch (e) {
        if (e instanceof ConsoleError && e.requiresConfirmation) {
            pendingWrite.value = e.data.keyword ?? 'WRITE';
        } else {
            error.value = errorMessage(e);
            result.value = null;
        }
    } finally {
        running.value = false;
    }
};

const onKeydown = (event: KeyboardEvent) => {
    if ((event.ctrlKey || event.metaKey) && event.key === 'Enter') {
        event.preventDefault();
        run();
    }
};

const exportCsv = () => {
    if (!result.value?.columns) {
        return;
    }

    const escape = (value: unknown) => {
        if (value === null || value === undefined) {
            return '';
        }

        const text = String(value);

        return /[",\n\r]/.test(text) ? `"${text.replace(/"/g, '""')}"` : text;
    };

    const lines = [
        result.value.columns.map(escape).join(','),
        ...result.value.rows.map((row: unknown[]) => row.map(escape).join(',')),
    ];

    const blob = new Blob([lines.join('\n')], {
        type: 'text/csv;charset=utf-8',
    });
    const link = document.createElement('a');
    link.href = URL.createObjectURL(blob);
    link.download = `query-${new Date().toISOString().slice(0, 19).replace(/[:T]/g, '-')}.csv`;
    link.click();
    URL.revokeObjectURL(link.href);
};

const loadTables = async () => {
    try {
        tables.value = (await consoleGet(schemaRoute().url)).tables;
    } catch (e) {
        error.value = errorMessage(e);
    }
};

const toggleTable = async (name: string) => {
    expanded.value = expanded.value === name ? null : name;

    if (expanded.value && !columns.value[name]) {
        try {
            columns.value[name] = (
                await consoleGet(schemaRoute({ query: { table: name } }).url)
            ).columns;
        } catch (e) {
            error.value = errorMessage(e);
        }
    }
};

const useTable = (name: string) => {
    sql.value = `SELECT * FROM ${name} LIMIT 50`;
};

const formatCell = (value: unknown) => (value === null ? 'NULL' : value);

onMounted(loadTables);
</script>

<template>
    <div class="grid gap-4 lg:grid-cols-[260px_1fr]">
        <!-- Schema -->
        <aside class="admin-panel max-h-[70vh] overflow-hidden">
            <header class="admin-panel__head">
                <span class="admin-panel__badge"
                    ><i class="pi pi-table"
                /></span>
                <h2>{{ t('Tables') }} ({{ tables.length }})</h2>
            </header>
            <div
                class="flex max-h-[calc(70vh-60px)] flex-col gap-2 overflow-y-auto p-2"
            >
                <InputText
                    v-model="tableFilter"
                    size="small"
                    :placeholder="t('Filter tables')"
                />
                <div
                    v-for="table in filteredTables"
                    :key="table.name"
                    class="text-sm"
                >
                    <div class="flex items-center gap-1">
                        <button
                            type="button"
                            class="flex min-w-0 flex-1 items-center gap-1 rounded px-1 py-0.5 text-left hover:bg-muted"
                            @click="toggleTable(table.name)"
                        >
                            <i
                                :class="
                                    expanded === table.name
                                        ? 'pi pi-chevron-down'
                                        : 'pi pi-chevron-right'
                                "
                                class="text-[10px]"
                            />
                            <span class="truncate font-mono text-xs">{{
                                table.name
                            }}</span>
                        </button>
                        <button
                            type="button"
                            class="rounded px-1 text-xs text-primary hover:bg-muted"
                            :title="t('Query this table')"
                            @click="useTable(table.name)"
                        >
                            <i class="pi pi-play text-[10px]" />
                        </button>
                    </div>
                    <ul
                        v-if="expanded === table.name"
                        class="ml-5 border-l pl-2"
                    >
                        <li
                            v-for="column in columns[table.name] ?? []"
                            :key="column.name"
                            class="flex justify-between gap-2 font-mono text-[11px]"
                        >
                            <span class="truncate">{{ column.name }}</span>
                            <span class="shrink-0 text-muted-foreground"
                                >{{ column.type
                                }}{{ column.nullable ? '?' : '' }}</span
                            >
                        </li>
                    </ul>
                </div>
            </div>
        </aside>

        <!-- Editor + result -->
        <div class="flex min-w-0 flex-col gap-3">
            <Message
                v-if="!props.tools.sqlWriteEnabled"
                severity="info"
                :closable="false"
            >
                {{
                    t(
                        'Read-only mode: SELECT, SHOW, EXPLAIN and DESCRIBE work. Set DEVELOPER_SQL_WRITE_ENABLED=true to allow writes.',
                    )
                }}
            </Message>

            <Textarea
                v-model="sql"
                rows="8"
                class="w-full font-mono text-sm"
                spellcheck="false"
                :placeholder="t('One SQL statement. Ctrl+Enter to run.')"
                @keydown="onKeydown"
            />

            <div class="flex flex-wrap items-center gap-2">
                <Button
                    :label="t('Run')"
                    icon="pi pi-play"
                    size="small"
                    :loading="running"
                    @click="run()"
                />
                <Button
                    v-if="result?.type === 'read' && result.rows.length"
                    :label="t('Export CSV')"
                    icon="pi pi-download"
                    size="small"
                    severity="secondary"
                    @click="exportCsv"
                />
                <span class="text-xs text-muted-foreground">Ctrl+Enter</span>
                <select
                    v-if="history.length"
                    class="ml-auto max-w-xs rounded border bg-background px-2 py-1 text-xs"
                    @change="
                        (e) => {
                            sql = (e.target as HTMLSelectElement).value;
                            (e.target as HTMLSelectElement).selectedIndex = 0;
                        }
                    "
                >
                    <option value="">{{ t('History') }}…</option>
                    <option v-for="item in history" :key="item" :value="item">
                        {{ item.slice(0, 80) }}
                    </option>
                </select>
            </div>

            <Message v-if="pendingWrite" severity="warn" :closable="false">
                <div class="flex flex-wrap items-center gap-3">
                    <span>{{
                        t(
                            'This :keyword statement changes data or schema. Run it?',
                            { keyword: pendingWrite },
                        )
                    }}</span>
                    <Button
                        :label="t('Confirm and run')"
                        icon="pi pi-exclamation-triangle"
                        size="small"
                        severity="danger"
                        :loading="running"
                        @click="run(true)"
                    />
                    <Button
                        :label="t('Cancel')"
                        size="small"
                        severity="secondary"
                        text
                        @click="pendingWrite = null"
                    />
                </div>
            </Message>

            <Message v-if="error" severity="error" :closable="false">
                <pre class="font-mono text-xs whitespace-pre-wrap">{{
                    error
                }}</pre>
            </Message>

            <template v-if="result">
                <div class="text-xs text-muted-foreground">
                    <template v-if="result.type === 'read'">
                        {{ t(':count row(s)', { count: result.row_count }) }}
                        <span
                            v-if="result.truncated"
                            class="font-semibold text-amber-600"
                            >·
                            {{
                                t('limited to :max rows', {
                                    max: result.max_rows,
                                })
                            }}</span
                        >
                    </template>
                    <template v-else>{{
                        t(':count row(s) affected', { count: result.affected })
                    }}</template>
                    · {{ result.duration_ms }} ms
                </div>

                <section v-if="result.type === 'read'" class="admin-panel">
                    <div
                        class="admin-panel__body admin-panel__body--flush list-table-shell"
                    >
                        <DataTable
                            :value="rows"
                            size="small"
                            stripedRows
                            scrollable
                            scrollHeight="55vh"
                            class="text-xs"
                        >
                            <template #empty>{{ t('No rows.') }}</template>
                            <Column
                                v-for="(column, index) in result.columns"
                                :key="index"
                                :field="`c${index}`"
                                :header="column"
                            >
                                <template #body="{ data }">
                                    <span
                                        class="font-mono whitespace-pre"
                                        :class="{
                                            'text-muted-foreground italic':
                                                data[`c${index}`] === null,
                                        }"
                                        >{{
                                            formatCell(data[`c${index}`])
                                        }}</span
                                    >
                                </template>
                            </Column>
                        </DataTable>
                    </div>
                </section>
            </template>
        </div>
    </div>
</template>
