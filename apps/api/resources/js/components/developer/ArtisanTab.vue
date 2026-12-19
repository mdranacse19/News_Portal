<script setup lang="ts">
import { useI18n } from '@/composables/useI18n';
import { ConsoleError, consolePost, errorMessage } from '@/lib/developerApi';
import { artisan as artisanRoute } from '@/routes/developer';
import Button from 'primevue/button';
import InputText from 'primevue/inputtext';
import Message from 'primevue/message';
import Tag from 'primevue/tag';
import { ref } from 'vue';

const { t } = useI18n();

const QUICK = [
    'about',
    'migrate:status',
    'migrate --force',
    'optimize:clear',
    'permission:cache-reset',
    'queue:failed',
    'queue:retry all',
    'schedule:list',
    'backup:list',
    'route:list --except-vendor',
];

const command = ref('');
const running = ref(false);
const error = ref('');
const confirmFor = ref<string | null>(null);
const confirmText = ref('');
const runs = ref<
    Array<{
        command: string;
        exit_code: number;
        output: string;
        duration_ms: number;
        at: string;
    }>
>([]);

const run = async (line?: string) => {
    const value = (line ?? command.value).trim();

    if (!value || running.value) {
        return;
    }

    command.value = value;
    running.value = true;
    error.value = '';

    try {
        const result = await consolePost(artisanRoute().url, {
            command: value,
            confirm: confirmFor.value ? confirmText.value : null,
        });

        runs.value.unshift({ ...result, at: new Date().toLocaleTimeString() });
        confirmFor.value = null;
        confirmText.value = '';
    } catch (e) {
        if (e instanceof ConsoleError && e.requiresConfirmation) {
            confirmFor.value = e.data.command_name;
            error.value = '';
        } else {
            error.value = errorMessage(e);
        }
    } finally {
        running.value = false;
    }
};

const cancelConfirm = () => {
    confirmFor.value = null;
    confirmText.value = '';
};
</script>

<template>
    <div class="flex flex-col gap-3">
        <div class="flex flex-wrap gap-2">
            <Button
                v-for="item in QUICK"
                :key="item"
                :label="item"
                size="small"
                severity="secondary"
                outlined
                class="font-mono text-xs!"
                :disabled="running"
                @click="run(item)"
            />
        </div>

        <form class="flex gap-2" @submit.prevent="run()">
            <div
                class="flex flex-1 items-center rounded-md border bg-background px-2 font-mono text-sm"
            >
                <span class="mr-2 text-muted-foreground">php artisan</span>
                <InputText
                    v-model="command"
                    class="flex-1 border-0! font-mono shadow-none!"
                    :placeholder="t('e.g. migrate:status')"
                    autocomplete="off"
                />
            </div>
            <Button
                type="submit"
                :label="t('Run')"
                icon="pi pi-play"
                :loading="running"
            />
        </form>

        <Message v-if="confirmFor" severity="warn" :closable="false">
            <form
                class="flex flex-wrap items-center gap-2"
                @submit.prevent="run()"
            >
                <span>{{
                    t(
                        '":name" is destructive. Type the command name to confirm:',
                        { name: confirmFor },
                    )
                }}</span>
                <InputText
                    v-model="confirmText"
                    size="small"
                    class="font-mono"
                    :placeholder="confirmFor"
                    autofocus
                />
                <Button
                    type="submit"
                    :label="t('Confirm and run')"
                    size="small"
                    severity="danger"
                    :disabled="confirmText !== confirmFor"
                    :loading="running"
                />
                <Button
                    :label="t('Cancel')"
                    size="small"
                    severity="secondary"
                    text
                    @click="cancelConfirm"
                />
            </form>
        </Message>

        <Message v-if="error" severity="error" :closable="false">{{
            error
        }}</Message>

        <section v-for="(item, index) in runs" :key="index" class="admin-panel">
            <header class="admin-panel__head admin-panel__head--split">
                <code class="truncate text-sm"
                    >php artisan {{ item.command }}</code
                >
                <div
                    class="flex shrink-0 items-center gap-2 text-xs text-muted-foreground"
                >
                    <Tag
                        :severity="item.exit_code === 0 ? 'success' : 'danger'"
                        :value="`exit ${item.exit_code}`"
                    />
                    {{ item.duration_ms }} ms · {{ item.at }}
                </div>
            </header>
            <pre
                class="max-h-[50vh] overflow-auto bg-zinc-950 p-3 font-mono text-xs whitespace-pre-wrap text-zinc-100"
                >{{ item.output || t('(no output)') }}</pre>
        </section>
    </div>
</template>
