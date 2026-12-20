<script setup lang="ts">
import { useI18n } from '@/composables/useI18n';
import {
    consoleDelete,
    consoleGet,
    errorMessage,
    formatBytes,
} from '@/lib/developerApi';
import {
    clear as clearLog,
    download as downloadLog,
    index as logsIndex,
    show as showLog,
} from '@/routes/developer/logs';
import { refDebounced } from '@vueuse/core';
import Button from 'primevue/button';
import InputText from 'primevue/inputtext';
import Message from 'primevue/message';
import Select from 'primevue/select';
import Tag from 'primevue/tag';
import { useConfirm } from 'primevue/useconfirm';
import { useToast } from '@/composables/useToast';
import { onMounted, ref, watch } from 'vue';

interface LogEntry {
    date: string;
    env: string;
    level: string;
    message: string;
    context: string;
}

const { t } = useI18n();
const toast = useToast();
const confirm = useConfirm();

const files = ref<Array<{ file: string; size: number; modified_at: string }>>(
    [],
);
const levels = ref<string[]>([]);
const selected = ref<string | null>(null);
const level = ref<string | null>(null);
const search = ref('');
const debouncedSearch = refDebounced(search, 400);
const entries = ref<LogEntry[]>([]);
const truncated = ref(false);
const loading = ref(false);
const open = ref<Set<number>>(new Set());

const SEVERITY: Record<string, string> = {
    emergency: 'danger',
    alert: 'danger',
    critical: 'danger',
    error: 'danger',
    warning: 'warn',
    notice: 'info',
    info: 'info',
    debug: 'secondary',
};

const fail = (e: unknown) =>
    toast.add({
        severity: 'error',
        summary: t('Failed'),
        detail: errorMessage(e),
        life: 6000,
        group: 'br',
    });

const loadFiles = async () => {
    try {
        const data = await consoleGet(logsIndex().url);
        files.value = data.files;
        levels.value = data.levels;

        if (!selected.value && files.value.length) {
            selected.value = files.value[0].file;
        }
    } catch (e) {
        fail(e);
    }
};

const loadEntries = async () => {
    if (!selected.value) {
        entries.value = [];

        return;
    }

    loading.value = true;
    open.value = new Set();

    try {
        const query: Record<string, string> = {};
        if (level.value) query.level = level.value;
        if (debouncedSearch.value) query.search = debouncedSearch.value;

        const data = await consoleGet(showLog(selected.value, { query }).url);
        entries.value = data.entries;
        truncated.value = data.truncated;
    } catch (e) {
        fail(e);
    } finally {
        loading.value = false;
    }
};

const toggle = (index: number) => {
    const next = new Set(open.value);
    if (next.has(index)) {
        next.delete(index);
    } else {
        next.add(index);
    }
    open.value = next;
};

const clear = () => {
    if (!selected.value) {
        return;
    }

    const file = selected.value;

    confirm.require({
        header: t('Clear log'),
        message: t('Empty :file? This cannot be undone.', { file }),
        acceptLabel: t('Clear'),
        rejectLabel: t('Cancel'),
        accept: async () => {
            try {
                files.value = (await consoleDelete(clearLog(file).url)).files;
                await loadEntries();
            } catch (e) {
                fail(e);
            }
        },
    });
};

watch([selected, level, debouncedSearch], loadEntries);

onMounted(async () => {
    await loadFiles();
    await loadEntries();
});
</script>

<template>
    <div class="flex flex-col gap-3">
        <div class="flex flex-wrap items-center gap-2">
            <Select
                v-model="selected"
                :options="files"
                optionLabel="file"
                optionValue="file"
                :placeholder="t('Log file')"
                size="small"
                class="min-w-64"
            >
                <template #option="{ option }">
                    <span class="font-mono text-xs">{{ option.file }}</span>
                    <span class="ml-auto pl-3 text-xs text-muted-foreground">{{
                        formatBytes(option.size)
                    }}</span>
                </template>
            </Select>
            <Select
                v-model="level"
                :options="levels"
                showClear
                :placeholder="t('All levels')"
                size="small"
                class="w-40"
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
                @click="loadFiles().then(loadEntries)"
            />
            <div class="ml-auto flex gap-2">
                <Button
                    v-if="selected"
                    as="a"
                    :href="downloadLog(selected).url"
                    :label="t('Download')"
                    icon="pi pi-download"
                    size="small"
                    severity="secondary"
                />
                <Button
                    v-if="selected"
                    :label="t('Clear')"
                    icon="pi pi-trash"
                    size="small"
                    severity="danger"
                    outlined
                    @click="clear"
                />
            </div>
        </div>

        <Message v-if="truncated" severity="secondary" :closable="false">
            {{ t('Showing the newest entries from the end of the file only.') }}
        </Message>

        <div
            v-if="!files.length"
            class="py-10 text-center text-sm text-muted-foreground"
        >
            {{ t('No log files.') }}
        </div>
        <div
            v-else-if="!entries.length && !loading"
            class="py-10 text-center text-sm text-muted-foreground"
        >
            {{ t('No entries.') }}
        </div>

        <ul class="flex flex-col gap-1">
            <li
                v-for="(entry, index) in entries"
                :key="index"
                class="rounded-md border bg-card text-sm"
            >
                <button
                    type="button"
                    class="flex w-full items-start gap-2 px-3 py-2 text-left"
                    @click="toggle(index)"
                >
                    <Tag
                        :severity="SEVERITY[entry.level] ?? 'secondary'"
                        :value="entry.level"
                        class="shrink-0 uppercase"
                    />
                    <span
                        class="shrink-0 font-mono text-xs text-muted-foreground"
                        >{{ entry.date }}</span
                    >
                    <span class="min-w-0 flex-1 break-words">{{
                        entry.message
                    }}</span>
                    <i
                        v-if="entry.context"
                        :class="
                            open.has(index)
                                ? 'pi pi-chevron-up'
                                : 'pi pi-chevron-down'
                        "
                        class="mt-1 text-xs"
                    />
                </button>
                <pre
                    v-if="open.has(index) && entry.context"
                    class="max-h-96 overflow-auto border-t bg-zinc-950 p-3 font-mono text-[11px] whitespace-pre-wrap text-zinc-100"
                    >{{ entry.context }}</pre>
            </li>
        </ul>
    </div>
</template>
