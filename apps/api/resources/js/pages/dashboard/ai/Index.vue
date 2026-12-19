<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { Sparkles } from '@lucide/vue';
import Button from 'primevue/button';
import Checkbox from 'primevue/checkbox';
import Dialog from 'primevue/dialog';
import InputNumber from 'primevue/inputnumber';
import InputText from 'primevue/inputtext';
import Message from 'primevue/message';
import MultiSelect from 'primevue/multiselect';
import Select from 'primevue/select';
import Tag from 'primevue/tag';
import Textarea from 'primevue/textarea';
import ToggleSwitch from 'primevue/toggleswitch';
import { useConfirm } from 'primevue/useconfirm';
import { computed, ref, watch } from 'vue';
import FormField from '@/components/content/FormField.vue';
import Heading from '@/components/Heading.vue';
import { errorMessage, postJson } from '@/lib/http';
import { dashboard } from '@/routes';
import {
    index as indexRoute,
    reset as resetRoute,
    test as testRoute,
    update as updateRoute,
} from '@/routes/ai-assistant';
import {
    destroy as removeKeyRoute,
    update as saveKeyRoute,
} from '@/routes/ai-assistant/keys';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'AI Assistant', href: indexRoute() },
        ],
    },
});

type ProviderRow = {
    value: string;
    label: string;
    source: 'dashboard' | 'env' | null;
    hint: string | null;
};

type Usage = {
    requests: number;
    failed: number;
    input_tokens: number;
    output_tokens: number;
    daily_limit: number;
    by_tool: Record<string, number>;
    top_users: { name: string; total: number }[];
};

type TestResult = {
    ok: boolean;
    provider: string;
    model: string | null;
    ms: number;
    message: string;
};

const props = defineProps<{
    settings: {
        enabled: boolean;
        provider: string;
        model: string;
        failover: string[];
        timeout: number;
        max_input_chars: number;
        per_minute: number;
        daily_limit: number;
        tools: string[];
        style_notes: string;
    };
    providers: ProviderRow[];
    tools: { value: string; label: string }[];
    styleNotesMax: number;
    locked: boolean;
    customized: boolean;
    ready: boolean;
    usage: Usage;
}>();

const confirm = useConfirm();

const form = useForm({
    enabled: props.settings.enabled,
    provider: props.settings.provider,
    model: props.settings.model,
    failover: [...props.settings.failover],
    timeout: props.settings.timeout,
    max_input_chars: props.settings.max_input_chars,
    per_minute: props.settings.per_minute,
    daily_limit: props.settings.daily_limit,
    tools: [...props.settings.tools],
    style_notes: props.settings.style_notes,
});

const backupOptions = computed(() =>
    props.providers.filter((p) => p.value !== form.provider),
);

const providerRow = computed(() =>
    props.providers.find((p) => p.value === form.provider),
);

const status = computed<{
    tone: 'success' | 'warn' | 'secondary';
    label: string;
    detail: string;
}>(() => {
    if (props.ready) {
        return {
            tone: 'success',
            label: 'Ready',
            detail: 'Editors see the AI assistant in the article editor.',
        };
    }

    if (!props.settings.enabled) {
        return {
            tone: 'secondary',
            label: 'Switched off',
            detail: 'The assistant is hidden from editors. Turn it on below and save.',
        };
    }

    return {
        tone: 'warn',
        label: 'Needs an API key',
        detail: `Add a key for ${providerRow.value?.label ?? 'the chosen provider'} to start.`,
    };
});

const dirty = computed(() => form.isDirty);

const fieldErrors = computed(
    () => form.errors as Record<string, string | undefined>,
);
const failoverError = computed(
    () => fieldErrors.value.failover ?? fieldErrors.value['failover.0'],
);

// After a save or a reset the server sends the values back: make them the new baseline.
watch(
    () => props.settings,
    (next) => {
        form.defaults({
            ...next,
            failover: [...next.failover],
            tools: [...next.tools],
        });
        form.reset();
    },
);

function save(): void {
    form.transform((data) => ({
        ...data,
        model: data.model.trim(),
    })).put(updateRoute().url, { preserveScroll: true });
}

function toggleTool(tool: string, on: boolean): void {
    form.tools = on
        ? [...form.tools, tool]
        : form.tools.filter((t) => t !== tool);
}

function resetDefaults(): void {
    confirm.require({
        header: 'Back to server defaults?',
        message:
            'Your saved settings are forgotten and the values from the server configuration (.env) are used. Saved API keys are kept.',
        icon: 'pi pi-undo',
        acceptLabel: 'Reset',
        rejectLabel: 'Cancel',
        accept: () => router.delete(resetRoute().url, { preserveScroll: true }),
    });
}

// Connection test
const testing = ref(false);
const testResult = ref<TestResult | null>(null);

async function testConnection(): Promise<void> {
    testing.value = true;
    testResult.value = null;

    try {
        const response = await postJson<{ data: TestResult }>(testRoute().url);
        testResult.value = response.data;
    } catch (failure) {
        testResult.value = {
            ok: false,
            provider: props.settings.provider,
            model: null,
            ms: 0,
            message: errorMessage(failure),
        };
    } finally {
        testing.value = false;
    }
}

// API keys (write-only)
const keyDialog = ref<ProviderRow | null>(null);
const keyForm = useForm({ api_key: '', password: '' });

function openKey(row: ProviderRow): void {
    keyForm.reset();
    keyForm.clearErrors();
    keyDialog.value = row;
}

function submitKey(): void {
    const row = keyDialog.value;

    if (!row) {
        return;
    }

    keyForm.put(saveKeyRoute(row.value).url, {
        preserveScroll: true,
        onSuccess: () => {
            keyDialog.value = null;
            keyForm.reset();
            testResult.value = null;
        },
    });
}

const removeForm = useForm({ password: '' });
const removeDialog = ref<ProviderRow | null>(null);

function openRemove(row: ProviderRow): void {
    removeForm.reset();
    removeForm.clearErrors();
    removeDialog.value = row;
}

function submitRemove(): void {
    const row = removeDialog.value;

    if (!row) {
        return;
    }

    removeForm.delete(removeKeyRoute(row.value).url, {
        preserveScroll: true,
        onSuccess: () => {
            removeDialog.value = null;
            removeForm.reset();
            testResult.value = null;
        },
    });
}

const toolLabels = computed(() =>
    Object.fromEntries(props.tools.map((tool) => [tool.value, tool.label])),
);

const number = (value: number): string => value.toLocaleString();
</script>

<template>
    <Head title="AI Assistant" />

    <div class="admin-page">
        <div class="admin-page__header">
            <Heading
                title="AI Assistant"
                description="Choose the AI provider, keep the API keys, set limits and decide which tools editors get in the article editor."
            />
            <div class="flex flex-wrap items-center gap-2">
                <Button
                    v-if="customized && !locked"
                    label="Back to defaults"
                    icon="pi pi-undo"
                    severity="secondary"
                    outlined
                    size="small"
                    @click="resetDefaults"
                />
                <Button
                    label="Test connection"
                    icon="pi pi-bolt"
                    size="small"
                    :loading="testing"
                    @click="testConnection"
                />
            </div>
        </div>

        <Message v-if="locked" severity="warn" :closable="false">
            This site is locked to its server configuration
            (<code>AI_ASSISTANT_LOCK_ENV=true</code>). Everything here is
            read-only, and only the values in the <code>.env</code> file are
            used.
        </Message>

        <section class="admin-panel">
            <header class="admin-panel__head">
                <span class="admin-panel__badge"
                    ><Sparkles class="size-4"
                /></span>
                <div>
                    <h2>Status</h2>
                    <p>{{ status.detail }}</p>
                </div>
                <Tag
                    class="ml-auto"
                    :severity="status.tone"
                    :value="status.label"
                />
            </header>
            <div v-if="testResult" class="admin-panel__body">
                <Message
                    :severity="testResult.ok ? 'success' : 'error'"
                    :closable="false"
                >
                    <template v-if="testResult.ok">
                        {{ testResult.message }}
                        <span class="opacity-80">
                            {{
                                testResult.model
                                    ? `Model: ${testResult.model}.`
                                    : ''
                            }}
                            {{ testResult.ms }} ms.
                        </span>
                    </template>
                    <template v-else>{{ testResult.message }}</template>
                </Message>
            </div>
        </section>

        <section class="admin-panel">
            <header class="admin-panel__head">
                <span class="admin-panel__badge"
                    ><i class="pi pi-key" aria-hidden="true"
                /></span>
                <div>
                    <h2>API keys</h2>
                    <p>
                        Keys are stored encrypted and are never shown again: you
                        only see the last four characters. Changing a key asks
                        for your password.
                    </p>
                </div>
            </header>
            <ul class="divide-y divide-border/80">
                <li
                    v-for="row in providers"
                    :key="row.value"
                    class="flex flex-wrap items-center gap-3 px-4 py-3"
                    :data-test="`ai-key-${row.value}`"
                >
                    <div class="min-w-40 font-medium">{{ row.label }}</div>
                    <Tag
                        v-if="row.source === 'dashboard'"
                        severity="success"
                        :value="`Saved here  ••••${row.hint}`"
                    />
                    <Tag
                        v-else-if="row.source === 'env'"
                        severity="info"
                        :value="`From .env  ••••${row.hint}`"
                    />
                    <Tag v-else severity="secondary" value="No key" />
                    <span
                        v-if="row.source === 'env'"
                        class="text-xs text-muted-foreground"
                    >
                        Saving a key here takes priority over the .env one.
                    </span>
                    <div v-if="!locked" class="ml-auto flex gap-2">
                        <Button
                            :label="
                                row.source === 'dashboard'
                                    ? 'Replace'
                                    : 'Add key'
                            "
                            size="small"
                            severity="secondary"
                            outlined
                            @click="openKey(row)"
                        />
                        <Button
                            v-if="row.source === 'dashboard'"
                            label="Remove"
                            size="small"
                            severity="danger"
                            text
                            @click="openRemove(row)"
                        />
                    </div>
                </li>
            </ul>
        </section>

        <form class="space-y-4" @submit.prevent="save">
            <section class="admin-panel">
                <header class="admin-panel__head">
                    <span class="admin-panel__badge"
                        ><i class="pi pi-cog" aria-hidden="true"
                    /></span>
                    <div>
                        <h2>Provider and model</h2>
                        <p>
                            Story text is sent to the provider you choose. Check
                            its data terms first.
                        </p>
                    </div>
                </header>
                <div class="admin-panel__body grid gap-4 sm:grid-cols-2">
                    <label
                        class="flex items-center gap-2.5 text-sm font-medium sm:col-span-2"
                    >
                        <ToggleSwitch
                            v-model="form.enabled"
                            :disabled="locked"
                            input-id="ai-enabled"
                        />
                        <span>Switch the AI assistant on for editors</span>
                    </label>
                    <FormField
                        label="Provider"
                        input-id="ai-provider"
                        :error="form.errors.provider"
                    >
                        <Select
                            v-model="form.provider"
                            input-id="ai-provider"
                            :options="providers"
                            option-label="label"
                            option-value="value"
                            :disabled="locked"
                            class="w-full"
                        />
                    </FormField>
                    <FormField
                        label="Model"
                        input-id="ai-model"
                        hint="Leave empty to use the provider's default text model."
                        :error="form.errors.model"
                    >
                        <InputText
                            id="ai-model"
                            v-model="form.model"
                            placeholder="Provider default"
                            :disabled="locked"
                            class="w-full"
                            autocomplete="off"
                        />
                    </FormField>
                    <FormField
                        label="Backup providers"
                        input-id="ai-failover"
                        hint="Tried in this order when the main provider is busy or down. Each needs its own key."
                        :error="failoverError"
                        class="sm:col-span-2"
                    >
                        <MultiSelect
                            v-model="form.failover"
                            input-id="ai-failover"
                            :options="backupOptions"
                            option-label="label"
                            option-value="value"
                            placeholder="None"
                            :disabled="locked"
                            display="chip"
                            class="w-full"
                        />
                    </FormField>
                </div>
            </section>

            <section class="admin-panel">
                <header class="admin-panel__head">
                    <span class="admin-panel__badge"
                        ><i class="pi pi-sliders-h" aria-hidden="true"
                    /></span>
                    <div>
                        <h2>Tools for editors</h2>
                        <p>
                            Switch off anything you do not want people to use.
                            Switched-off tools disappear from the article
                            editor.
                        </p>
                    </div>
                </header>
                <div class="admin-panel__body grid gap-3 sm:grid-cols-2">
                    <label
                        v-for="tool in tools"
                        :key="tool.value"
                        class="flex items-center gap-2.5 text-sm"
                    >
                        <Checkbox
                            :model-value="form.tools.includes(tool.value)"
                            binary
                            :input-id="`ai-tool-${tool.value}`"
                            :disabled="locked"
                            @update:model-value="
                                toggleTool(tool.value, !!$event)
                            "
                        />
                        <span>{{ tool.label }}</span>
                    </label>
                </div>
            </section>

            <section class="admin-panel">
                <header class="admin-panel__head">
                    <span class="admin-panel__badge"
                        ><i class="pi pi-shield" aria-hidden="true"
                    /></span>
                    <div>
                        <h2>Limits</h2>
                        <p>Keeps cost predictable. Limits are per person.</p>
                    </div>
                </header>
                <div
                    class="admin-panel__body grid gap-4 sm:grid-cols-2 lg:grid-cols-4"
                >
                    <FormField
                        label="Requests per minute"
                        input-id="ai-per-minute"
                        :error="form.errors.per_minute"
                    >
                        <InputNumber
                            v-model="form.per_minute"
                            input-id="ai-per-minute"
                            :min="1"
                            :max="120"
                            :disabled="locked"
                            fluid
                        />
                    </FormField>
                    <FormField
                        label="Requests per day"
                        input-id="ai-daily-limit"
                        hint="0 means unlimited."
                        :error="form.errors.daily_limit"
                    >
                        <InputNumber
                            v-model="form.daily_limit"
                            input-id="ai-daily-limit"
                            :min="0"
                            :max="5000"
                            :disabled="locked"
                            fluid
                        />
                    </FormField>
                    <FormField
                        label="Story length cut-off (characters)"
                        input-id="ai-max-input"
                        hint="Longer text is cut before it is sent."
                        :error="form.errors.max_input_chars"
                    >
                        <InputNumber
                            v-model="form.max_input_chars"
                            input-id="ai-max-input"
                            :min="1000"
                            :max="50000"
                            :disabled="locked"
                            fluid
                        />
                    </FormField>
                    <FormField
                        label="Wait for an answer (seconds)"
                        input-id="ai-timeout"
                        :error="form.errors.timeout"
                    >
                        <InputNumber
                            v-model="form.timeout"
                            input-id="ai-timeout"
                            :min="10"
                            :max="180"
                            :disabled="locked"
                            fluid
                        />
                    </FormField>
                </div>
            </section>

            <section class="admin-panel">
                <header class="admin-panel__head">
                    <span class="admin-panel__badge"
                        ><i class="pi pi-pencil" aria-hidden="true"
                    /></span>
                    <div>
                        <h2>House style</h2>
                        <p>
                            Optional extra rules added to every request, for
                            example spelling choices or words to avoid. The AI
                            already follows a neutral BBC-style tone.
                        </p>
                    </div>
                </header>
                <div class="admin-panel__body">
                    <FormField
                        label="Extra rules"
                        input-id="ai-style"
                        :hint="`${form.style_notes.length} / ${styleNotesMax} characters`"
                        :error="form.errors.style_notes"
                    >
                        <Textarea
                            id="ai-style"
                            v-model="form.style_notes"
                            :rows="4"
                            :maxlength="styleNotesMax"
                            :disabled="locked"
                            class="w-full"
                            placeholder="Never use exclamation marks. Write numbers under ten as words."
                        />
                    </FormField>
                </div>
                <footer v-if="!locked" class="admin-panel__footer">
                    <Button
                        type="submit"
                        label="Save settings"
                        icon="pi pi-check"
                        :loading="form.processing"
                        :disabled="!dirty"
                    />
                </footer>
            </section>
        </form>

        <section class="admin-panel">
            <header class="admin-panel__head">
                <span class="admin-panel__badge"
                    ><i class="pi pi-chart-bar" aria-hidden="true"
                /></span>
                <div>
                    <h2>Usage, last 30 days</h2>
                    <p>
                        Counts and tokens only. The text of stories is never
                        stored. Compare the tokens with your provider's price
                        list.
                    </p>
                </div>
            </header>
            <div class="admin-panel__body space-y-4">
                <dl class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <dt class="text-xs text-muted-foreground">Requests</dt>
                        <dd class="text-xl font-semibold tabular-nums">
                            {{ number(usage.requests) }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs text-muted-foreground">Failed</dt>
                        <dd class="text-xl font-semibold tabular-nums">
                            {{ number(usage.failed) }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs text-muted-foreground">Tokens in</dt>
                        <dd class="text-xl font-semibold tabular-nums">
                            {{ number(usage.input_tokens) }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs text-muted-foreground">
                            Tokens out
                        </dt>
                        <dd class="text-xl font-semibold tabular-nums">
                            {{ number(usage.output_tokens) }}
                        </dd>
                    </div>
                </dl>
                <div class="grid gap-6 sm:grid-cols-2">
                    <div>
                        <h3 class="mb-1.5 text-sm font-medium">By tool</h3>
                        <p
                            v-if="!Object.keys(usage.by_tool).length"
                            class="text-sm text-muted-foreground"
                        >
                            No requests yet.
                        </p>
                        <ul v-else class="space-y-1 text-sm">
                            <li
                                v-for="(count, tool) in usage.by_tool"
                                :key="tool"
                                class="flex justify-between gap-3"
                            >
                                <span>{{ toolLabels[tool] ?? tool }}</span>
                                <span class="tabular-nums">{{ count }}</span>
                            </li>
                        </ul>
                    </div>
                    <div>
                        <h3 class="mb-1.5 text-sm font-medium">Top users</h3>
                        <p
                            v-if="!usage.top_users.length"
                            class="text-sm text-muted-foreground"
                        >
                            No requests yet.
                        </p>
                        <ul v-else class="space-y-1 text-sm">
                            <li
                                v-for="user in usage.top_users"
                                :key="user.name"
                                class="flex justify-between gap-3"
                            >
                                <span>{{ user.name }}</span>
                                <span class="tabular-nums">{{
                                    user.total
                                }}</span>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </section>
    </div>

    <Dialog
        :visible="!!keyDialog"
        modal
        :header="`${keyDialog?.source === 'dashboard' ? 'Replace' : 'Add'} ${keyDialog?.label} API key`"
        class="w-full max-w-md"
        @update:visible="(open) => !open && (keyDialog = null)"
    >
        <form class="space-y-4" @submit.prevent="submitKey">
            <FormField
                label="API key"
                input-id="ai-key-input"
                :error="keyForm.errors.api_key"
                hint="Paste the secret key from your provider's dashboard."
            >
                <InputText
                    id="ai-key-input"
                    v-model="keyForm.api_key"
                    type="password"
                    class="w-full"
                    autocomplete="off"
                    spellcheck="false"
                    autofocus
                />
            </FormField>
            <FormField
                label="Your password"
                input-id="ai-key-password"
                :error="keyForm.errors.password"
                hint="Needed to confirm it is you."
            >
                <InputText
                    id="ai-key-password"
                    v-model="keyForm.password"
                    type="password"
                    class="w-full"
                    autocomplete="current-password"
                />
            </FormField>
            <div class="flex justify-end gap-2">
                <Button
                    type="button"
                    label="Cancel"
                    severity="secondary"
                    text
                    @click="keyDialog = null"
                />
                <Button
                    type="submit"
                    label="Save key"
                    icon="pi pi-check"
                    :loading="keyForm.processing"
                />
            </div>
        </form>
    </Dialog>

    <Dialog
        :visible="!!removeDialog"
        modal
        :header="`Remove ${removeDialog?.label} API key?`"
        class="w-full max-w-md"
        @update:visible="(open) => !open && (removeDialog = null)"
    >
        <form class="space-y-4" @submit.prevent="submitRemove">
            <p class="text-sm text-muted-foreground">
                The saved key is deleted. If the server's .env file has a key
                for this provider, that one is used again; otherwise the
                assistant stops working for this provider.
            </p>
            <FormField
                label="Your password"
                input-id="ai-remove-password"
                :error="removeForm.errors.password"
            >
                <InputText
                    id="ai-remove-password"
                    v-model="removeForm.password"
                    type="password"
                    class="w-full"
                    autocomplete="current-password"
                    autofocus
                />
            </FormField>
            <div class="flex justify-end gap-2">
                <Button
                    type="button"
                    label="Cancel"
                    severity="secondary"
                    text
                    @click="removeDialog = null"
                />
                <Button
                    type="submit"
                    label="Remove key"
                    severity="danger"
                    icon="pi pi-trash"
                    :loading="removeForm.processing"
                />
            </div>
        </form>
    </Dialog>
</template>
