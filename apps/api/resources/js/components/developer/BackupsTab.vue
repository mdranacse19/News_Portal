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
    index as backupsIndex,
    destroy as destroyBackup,
    download as downloadBackup,
    restore as restoreBackup,
    store as storeBackup,
} from '@/routes/developer/backups';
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

const backups = ref<Array<{ file: string; size: number; created_at: string }>>(
    [],
);
const loading = ref(false);
const creating = ref(false);

const restoreTarget = ref<string | null>(null);
const restoreConfirm = ref('');
const skipBackup = ref(false);
const restoring = ref(false);
const restoreOutput = ref<string | null>(null);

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
        backups.value = (await consoleGet(backupsIndex().url)).backups;
    } catch (e) {
        fail(e);
    } finally {
        loading.value = false;
    }
};

const create = async () => {
    creating.value = true;

    try {
        backups.value = (await consolePost(storeBackup().url)).backups;
        toast.add({
            severity: 'success',
            summary: t('Backup created'),
            life: 4000,
            group: 'br',
        });
    } catch (e) {
        fail(e);
    } finally {
        creating.value = false;
    }
};

const remove = (file: string) => {
    confirm.require({
        header: t('Delete backup'),
        message: t('Delete :file?', { file }),
        acceptLabel: t('Delete'),
        rejectLabel: t('Cancel'),
        accept: async () => {
            try {
                backups.value = (
                    await consoleDelete(destroyBackup(file).url)
                ).backups;
            } catch (e) {
                fail(e);
            }
        },
    });
};

const openRestore = (file: string) => {
    restoreTarget.value = file;
    restoreConfirm.value = '';
    skipBackup.value = false;
    restoreOutput.value = null;
};

const runRestore = async () => {
    if (!restoreTarget.value) {
        return;
    }

    restoring.value = true;

    try {
        const result = await consolePost(
            restoreBackup(restoreTarget.value).url,
            {
                confirm: restoreConfirm.value,
                skip_backup: skipBackup.value,
            },
        );
        restoreOutput.value = result.output;
        toast.add({
            severity: 'success',
            summary: t('Restore finished'),
            life: 5000,
            group: 'br',
        });
        await load();
    } catch (e: any) {
        restoreOutput.value = e?.data?.output ?? null;
        fail(e);
    } finally {
        restoring.value = false;
    }
};

onMounted(load);
</script>

<template>
    <div class="flex flex-col gap-4">
        <section class="admin-panel">
            <header class="admin-panel__head admin-panel__head--split">
                <div class="flex min-w-0 items-center gap-3">
                    <span class="admin-panel__badge"
                        ><i class="pi pi-box"
                    /></span>
                    <div class="min-w-0">
                        <h2>{{ t('Database backups') }}</h2>
                        <p>
                            {{
                                t(
                                    'Full database dumps (every company). Download, delete or restore one.',
                                )
                            }}
                        </p>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <Button
                        :label="t('Create backup')"
                        icon="pi pi-plus"
                        size="small"
                        :loading="creating"
                        @click="create"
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
                <DataTable :value="backups" size="small" stripedRows>
                    <template #empty>{{ t('No backups yet.') }}</template>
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
                    <Column :header="t('Created')"
                        ><template #body="{ data }">{{
                            new Date(data.created_at).toLocaleString()
                        }}</template></Column
                    >
                    <Column :header="t('Actions')" style="width: 170px">
                        <template #body="{ data }">
                            <div class="flex gap-1">
                                <Button
                                    as="a"
                                    :href="downloadBackup(data.file).url"
                                    icon="pi pi-download"
                                    severity="info"
                                    size="small"
                                    text
                                    rounded
                                    v-tooltip.top="t('Download')"
                                />
                                <Button
                                    icon="pi pi-replay"
                                    severity="warn"
                                    size="small"
                                    text
                                    rounded
                                    :disabled="!props.tools.dbImportEnabled"
                                    v-tooltip.top="t('Restore')"
                                    @click="openRestore(data.file)"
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
            :visible="restoreTarget !== null"
            modal
            :header="t('Restore backup')"
            :style="{ width: '640px' }"
            @update:visible="(v) => !v && !restoring && (restoreTarget = null)"
        >
            <div class="flex flex-col gap-3">
                <Message severity="error" :closable="false">
                    {{
                        t(
                            'This replaces the whole database with :file. All tables are dropped first. Everyone may be signed out.',
                            { file: restoreTarget ?? '' },
                        )
                    }}
                </Message>
                <label class="flex items-center gap-2 text-sm">
                    <Checkbox
                        v-model="skipBackup"
                        binary
                        :disabled="restoring"
                    />
                    {{
                        t(
                            'Skip the safety backup of the current database (not recommended)',
                        )
                    }}
                </label>
                <label class="text-sm">
                    {{ t('Type IMPORT to confirm') }}
                    <InputText
                        v-model="restoreConfirm"
                        class="mt-1 w-full font-mono"
                        placeholder="IMPORT"
                        :disabled="restoring"
                    />
                </label>
                <pre
                    v-if="restoreOutput"
                    class="max-h-64 overflow-auto rounded bg-zinc-950 p-3 font-mono text-xs whitespace-pre-wrap text-zinc-100"
                    >{{ restoreOutput }}</pre>
            </div>
            <template #footer>
                <Button
                    :label="t('Close')"
                    severity="secondary"
                    text
                    :disabled="restoring"
                    @click="restoreTarget = null"
                />
                <Button
                    :label="t('Restore')"
                    icon="pi pi-replay"
                    severity="danger"
                    :disabled="restoreConfirm !== 'IMPORT'"
                    :loading="restoring"
                    @click="runRestore"
                />
            </template>
        </Dialog>
    </div>
</template>
