<script setup lang="ts">
import { useI18n } from '@/composables/useI18n';
import {
    consoleDelete,
    consoleGet,
    consolePost,
    errorMessage,
    formatBytes,
    type ConsoleTools,
} from '@/lib/developerApi';
import {
    destroy as destroyDump,
    index as dumpsIndex,
    importMethod as importDump,
    store as storeDump,
} from '@/routes/developer/dumps';
import Button from 'primevue/button';
import Checkbox from 'primevue/checkbox';
import Column from 'primevue/column';
import DataTable from 'primevue/datatable';
import Dialog from 'primevue/dialog';
import InputText from 'primevue/inputtext';
import Message from 'primevue/message';
import { useConfirm } from 'primevue/useconfirm';
import { useToast } from '@/composables/useToast';
import { onMounted, ref } from 'vue';

const props = defineProps<{ tools: ConsoleTools }>();

const { t } = useI18n();
const toast = useToast();
const confirm = useConfirm();

const dumps = ref<Array<{ file: string; size: number; modified_at: string }>>(
    [],
);
const loading = ref(false);
const uploading = ref(false);
const progress = ref(0);
const fileInput = ref<HTMLInputElement | null>(null);

const importTarget = ref<string | null>(null);
const importConfirm = ref('');
const dropFirst = ref(true);
const skipBackup = ref(false);
const importing = ref(false);
const importOutput = ref<{
    exit_code: number;
    output: string;
    backup: string | null;
} | null>(null);

const fail = (e: unknown) =>
    toast.add({
        severity: 'error',
        summary: t('Failed'),
        detail: errorMessage(e),
        life: 8000,
        group: 'br',
    });

const load = async () => {
    loading.value = true;

    try {
        dumps.value = (await consoleGet(dumpsIndex().url)).dumps;
    } catch (e) {
        fail(e);
    } finally {
        loading.value = false;
    }
};

const xsrf = () =>
    decodeURIComponent(
        document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/)?.[1] ?? '',
    );

// XHR instead of fetch for upload progress on large dumps.
const upload = (event: Event) => {
    const file = (event.target as HTMLInputElement).files?.[0];

    if (!file) {
        return;
    }

    if (file.size > props.tools.dbUploadMaxMb * 1024 * 1024) {
        fail(
            new Error(
                t('The file is larger than :max MB.', {
                    max: props.tools.dbUploadMaxMb,
                }),
            ),
        );

        return;
    }

    const form = new FormData();
    form.append('file', file);

    const xhr = new XMLHttpRequest();
    xhr.open('POST', storeDump().url);
    xhr.setRequestHeader('Accept', 'application/json');
    xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
    xhr.setRequestHeader('X-XSRF-TOKEN', xsrf());

    uploading.value = true;
    progress.value = 0;

    xhr.upload.onprogress = (e) => {
        if (e.lengthComputable) {
            progress.value = Math.round((e.loaded / e.total) * 100);
        }
    };

    xhr.onloadend = () => {
        uploading.value = false;

        if (fileInput.value) {
            fileInput.value.value = '';
        }

        let data: any = {};
        try {
            data = JSON.parse(xhr.responseText || '{}');
        } catch {
            data = { message: xhr.statusText };
        }

        if (xhr.status >= 200 && xhr.status < 300) {
            dumps.value = data.dumps;
            toast.add({
                severity: 'success',
                summary: t('Uploaded'),
                detail: data.file,
                life: 4000,
                group: 'br',
            });
        } else {
            const validation = data.errors
                ? Object.values(data.errors).flat().join(' ')
                : '';
            fail(
                new Error(
                    validation ||
                        data.message ||
                        `Upload failed (${xhr.status})`,
                ),
            );
        }
    };

    xhr.send(form);
};

const openImport = (file: string) => {
    importTarget.value = file;
    importConfirm.value = '';
    dropFirst.value = true;
    skipBackup.value = false;
    importOutput.value = null;
};

const runImport = async () => {
    if (!importTarget.value) {
        return;
    }

    importing.value = true;

    try {
        importOutput.value = await consolePost(
            importDump(importTarget.value).url,
            {
                confirm: importConfirm.value,
                drop_first: dropFirst.value,
                skip_backup: skipBackup.value,
            },
        );
        toast.add({
            severity: 'success',
            summary: t('Import finished'),
            life: 5000,
            group: 'br',
        });
    } catch (e: any) {
        importOutput.value = e?.data?.output ? e.data : null;
        fail(e);
    } finally {
        importing.value = false;
    }
};

const remove = (file: string) => {
    confirm.require({
        header: t('Delete dump'),
        message: t('Delete :file?', { file }),
        acceptLabel: t('Delete'),
        rejectLabel: t('Cancel'),
        accept: async () => {
            try {
                dumps.value = (
                    await consoleDelete(destroyDump(file).url)
                ).dumps;
            } catch (e) {
                fail(e);
            }
        },
    });
};

onMounted(load);
</script>

<template>
    <div class="flex flex-col gap-4">
        <Message
            v-if="!props.tools.dbImportEnabled"
            severity="info"
            :closable="false"
        >
            {{
                t(
                    'Uploading works, but importing is disabled. Set DEVELOPER_DB_IMPORT_ENABLED=true to allow imports.',
                )
            }}
        </Message>

        <section class="admin-panel">
            <header class="admin-panel__head admin-panel__head--split">
                <div class="flex min-w-0 items-center gap-3">
                    <span class="admin-panel__badge"
                        ><i class="pi pi-upload"
                    /></span>
                    <div class="min-w-0">
                        <h2>{{ t('SQL dumps') }}</h2>
                        <p>
                            {{
                                t(
                                    'Upload a .sql, .sql.gz or .zip file (max :max MB), then import it into the database.',
                                    { max: props.tools.dbUploadMaxMb },
                                )
                            }}
                        </p>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <input
                        ref="fileInput"
                        type="file"
                        accept=".sql,.gz,.zip"
                        class="hidden"
                        @change="upload"
                    />
                    <Button
                        :label="uploading ? `${progress}%` : t('Upload dump')"
                        icon="pi pi-upload"
                        size="small"
                        :loading="uploading"
                        @click="fileInput?.click()"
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
            </header>
            <div
                class="admin-panel__body admin-panel__body--flush list-table-shell"
            >
                <DataTable :value="dumps" size="small" stripedRows>
                    <template #empty>{{
                        t('No dumps uploaded yet.')
                    }}</template>
                    <Column field="file" :header="t('File')">
                        <template #body="{ data }"
                            ><span class="font-mono text-xs">{{
                                data.file
                            }}</span></template
                        >
                    </Column>
                    <Column :header="t('Size')"
                        ><template #body="{ data }">{{
                            formatBytes(data.size)
                        }}</template></Column
                    >
                    <Column :header="t('Uploaded')"
                        ><template #body="{ data }">{{
                            new Date(data.modified_at).toLocaleString()
                        }}</template></Column
                    >
                    <Column :header="t('Actions')" style="width: 140px">
                        <template #body="{ data }">
                            <div class="flex gap-1">
                                <Button
                                    icon="pi pi-database"
                                    severity="warn"
                                    size="small"
                                    text
                                    rounded
                                    :disabled="!props.tools.dbImportEnabled"
                                    v-tooltip.top="t('Import')"
                                    @click="openImport(data.file)"
                                />
                                <Button
                                    icon="pi pi-trash"
                                    severity="danger"
                                    size="small"
                                    text
                                    rounded
                                    v-tooltip.top="t('Delete')"
                                    @click="remove(data.file)"
                                />
                            </div>
                        </template>
                    </Column>
                </DataTable>
            </div>
        </section>

        <Dialog
            :visible="importTarget !== null"
            modal
            :header="t('Import database')"
            :style="{ width: '640px' }"
            @update:visible="(v) => !v && !importing && (importTarget = null)"
        >
            <div class="flex flex-col gap-3">
                <Message severity="error" :closable="false">
                    {{
                        t(
                            'This overwrites the current database with :file. Everyone may be signed out.',
                            { file: importTarget ?? '' },
                        )
                    }}
                </Message>
                <label class="flex items-center gap-2 text-sm">
                    <Checkbox
                        v-model="dropFirst"
                        binary
                        :disabled="importing"
                    />
                    {{ t('Drop all existing tables first (recommended)') }}
                </label>
                <label class="flex items-center gap-2 text-sm">
                    <Checkbox
                        v-model="skipBackup"
                        binary
                        :disabled="importing"
                    />
                    {{ t('Skip the safety backup (not recommended)') }}
                </label>
                <label class="text-sm">
                    {{ t('Type IMPORT to confirm') }}
                    <InputText
                        v-model="importConfirm"
                        class="mt-1 w-full font-mono"
                        placeholder="IMPORT"
                        :disabled="importing"
                    />
                </label>
                <pre
                    v-if="importOutput"
                    class="max-h-64 overflow-auto rounded bg-zinc-950 p-3 font-mono text-xs whitespace-pre-wrap text-zinc-100"
                    >{{ importOutput.output }}</pre>
                <p
                    v-if="importOutput?.backup"
                    class="text-xs text-muted-foreground"
                >
                    {{ t('Safety backup:') }} {{ importOutput.backup }}
                </p>
            </div>
            <template #footer>
                <Button
                    :label="t('Close')"
                    severity="secondary"
                    text
                    :disabled="importing"
                    @click="importTarget = null"
                />
                <Button
                    :label="t('Import')"
                    icon="pi pi-database"
                    severity="danger"
                    :disabled="importConfirm !== 'IMPORT'"
                    :loading="importing"
                    @click="runImport"
                />
            </template>
        </Dialog>
    </div>
</template>
