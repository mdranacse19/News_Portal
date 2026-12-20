<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import {
    Archive,
    Languages,
    Pencil,
    Plus,
    RefreshCw,
    Star,
    Trash2,
} from '@lucide/vue';
import Button from 'primevue/button';
import Column from 'primevue/column';
import DataTable from 'primevue/datatable';
import type { DataTableRowReorderEvent } from 'primevue/datatable';
import Dialog from 'primevue/dialog';
import InputText from 'primevue/inputtext';
import Select from 'primevue/select';
import SelectButton from 'primevue/selectbutton';
import { useConfirm } from 'primevue/useconfirm';
import { computed, ref, watch } from 'vue';
import FormField from '@/components/content/FormField.vue';
import Heading from '@/components/Heading.vue';
import { dashboard } from '@/routes';
import languageRoutes from '@/routes/languages';
import { index as interfaceTextIndex } from '@/routes/languages/interface';
import type { Option } from '@/types/content';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Languages', href: languageRoutes.index() },
        ],
    },
});

type LanguageStatus = 'active' | 'editorial' | 'archived';

type LanguageRow = {
    id: number;
    code: string;
    bcp47: string;
    name: string;
    native_name: string;
    direction: 'ltr' | 'rtl';
    script: string | null;
    font_stack: string | null;
    number_system: string | null;
    fallback_code: string | null;
    status: LanguageStatus;
    is_default: boolean;
    sort_order: number;
    usage: Record<string, number>;
    usage_total: number;
    article_coverage: number;
};

type Preset = {
    code: string;
    bcp47: string;
    name: string;
    native_name: string;
    direction: 'ltr' | 'rtl';
    script: string;
    font_stack: string;
    number_system: string | null;
};

const props = defineProps<{
    languages: LanguageRow[];
    presets: Preset[];
    statuses: Option<string>[];
    fontStacks: string[];
    usageLabels: Record<string, string>;
    rebuild: { required: boolean; hookConfigured: boolean };
    can: {
        create: boolean;
        update: boolean;
        delete: boolean;
        translate: boolean;
    };
}>();

const confirm = useConfirm();

const rows = ref<LanguageRow[]>([...props.languages]);
watch(
    () => props.languages,
    (next) => (rows.value = [...next]),
);

const counts = computed(() => ({
    active: rows.value.filter((row) => row.status === 'active').length,
    editorial: rows.value.filter((row) => row.status === 'editorial').length,
    archived: rows.value.filter((row) => row.status === 'archived').length,
}));

const availablePresets = computed(() =>
    props.presets
        .filter((preset) => !rows.value.some((row) => row.code === preset.code))
        .map((preset) => ({
            value: preset.code,
            label: `${preset.name} · ${preset.native_name} (${preset.code})`,
        })),
);

const directionOptions = [
    { label: 'Left to right', value: 'ltr' },
    { label: 'Right to left', value: 'rtl' },
];

const fontOptions = computed(() =>
    props.fontStacks.map((font) => ({
        value: font,
        label: font.charAt(0).toUpperCase() + font.slice(1),
    })),
);

const dialogOpen = ref(false);
const editing = ref<LanguageRow | null>(null);
const presetCode = ref<string | null>(null);

const form = useForm({
    code: '',
    bcp47: '',
    name: '',
    native_name: '',
    direction: 'ltr' as 'ltr' | 'rtl',
    script: '' as string | null,
    font_stack: null as string | null,
    number_system: '' as string | null,
    fallback_code: null as string | null,
    status: 'editorial' as LanguageStatus,
});

const fallbackOptions = computed(() =>
    rows.value
        .filter((row) => row.code !== form.code && row.id !== editing.value?.id)
        .map((row) => ({
            value: row.code,
            label: `${row.name} (${row.code})`,
        })),
);

const codeLocked = computed(
    () => editing.value !== null && editing.value.usage_total > 0,
);

function openCreate(): void {
    editing.value = null;
    presetCode.value = null;
    form.reset();
    form.clearErrors();
    dialogOpen.value = true;
}

function openEdit(row: LanguageRow): void {
    editing.value = row;
    presetCode.value = null;
    form.clearErrors();
    form.code = row.code;
    form.bcp47 = row.bcp47;
    form.name = row.name;
    form.native_name = row.native_name;
    form.direction = row.direction;
    form.script = row.script;
    form.font_stack = row.font_stack;
    form.number_system = row.number_system;
    form.fallback_code = row.fallback_code;
    form.status = row.status;
    dialogOpen.value = true;
}

function applyPreset(code: string | null): void {
    const preset = props.presets.find((item) => item.code === code);

    if (!preset) {
        return;
    }

    form.code = preset.code;
    form.bcp47 = preset.bcp47;
    form.name = preset.name;
    form.native_name = preset.native_name;
    form.direction = preset.direction;
    form.script = preset.script;
    form.font_stack = preset.font_stack;
    form.number_system = preset.number_system;
}

function save(): void {
    const options = {
        preserveScroll: true,
        onSuccess: () => (dialogOpen.value = false),
    };

    if (editing.value) {
        form.put(languageRoutes.update(editing.value.id).url, options);
    } else {
        form.post(languageRoutes.store().url, options);
    }
}

function onReorder(event: DataTableRowReorderEvent): void {
    rows.value = event.value as LanguageRow[];
    router.post(
        languageRoutes.reorder().url,
        { ids: rows.value.map((row) => row.id) },
        { preserveScroll: true },
    );
}

function makeDefault(row: LanguageRow): void {
    confirm.require({
        header: `Make ${row.name} the default language`,
        message: `Unprefixed public URLs will serve ${row.name}, and the current default moves to its own /code prefix. Shared links to the old default keep working through redirects, but the public site must be rebuilt.`,
        icon: 'pi pi-exclamation-triangle',
        acceptProps: { label: 'Make default' },
        rejectProps: { label: 'Cancel', severity: 'secondary', text: true },
        accept: () =>
            router.post(
                languageRoutes.default(row.id).url,
                {},
                { preserveScroll: true },
            ),
    });
}

function archive(row: LanguageRow): void {
    confirm.require({
        header: `Archive ${row.name}`,
        message: `${row.name} will disappear from the public site, sitemaps and editor tabs. All ${row.usage_total} translated items are kept and come back if you reactivate it.`,
        icon: 'pi pi-info-circle',
        acceptProps: { label: 'Archive', severity: 'warn' },
        rejectProps: { label: 'Cancel', severity: 'secondary', text: true },
        accept: () =>
            router.put(
                languageRoutes.update(row.id).url,
                { ...languagePayload(row), status: 'archived' },
                { preserveScroll: true },
            ),
    });
}

function remove(row: LanguageRow): void {
    confirm.require({
        header: `Remove ${row.name}`,
        message: `Remove ${row.name} permanently? It has no content, so nothing else is deleted.`,
        icon: 'pi pi-exclamation-triangle',
        acceptProps: { label: 'Remove', severity: 'danger' },
        rejectProps: { label: 'Cancel', severity: 'secondary', text: true },
        accept: () =>
            router.delete(languageRoutes.destroy(row.id).url, {
                preserveScroll: true,
            }),
    });
}

function setStatus(row: LanguageRow, status: LanguageStatus): void {
    router.put(
        languageRoutes.update(row.id).url,
        { ...languagePayload(row), status },
        { preserveScroll: true },
    );
}

function languagePayload(row: LanguageRow): Record<string, unknown> {
    return {
        code: row.code,
        bcp47: row.bcp47,
        name: row.name,
        native_name: row.native_name,
        direction: row.direction,
        script: row.script,
        font_stack: row.font_stack,
        number_system: row.number_system,
        fallback_code: row.fallback_code,
        status: row.status,
    };
}

function rebuildSite(dismiss = false): void {
    router.post(
        languageRoutes.rebuild().url,
        { dismiss },
        { preserveScroll: true },
    );
}

function statusChip(status: LanguageStatus): string {
    return {
        active: 'status-chip status-chip--success',
        editorial: 'status-chip status-chip--info',
        archived: 'status-chip status-chip--neutral',
    }[status];
}

function statusLabel(status: LanguageStatus): string {
    return (
        props.statuses.find((item) => item.value === status)?.label ?? status
    );
}

function usageSummary(row: LanguageRow): string {
    return Object.entries(row.usage)
        .map(
            (entry) =>
                `${props.usageLabels[entry[0]] ?? entry[0]}: ${entry[1]}`,
        )
        .join(' · ');
}
</script>

<template>
    <Head title="Languages" />

    <div class="admin-page">
        <div class="admin-page__header">
            <Heading
                title="Languages"
                eyebrow="Administration"
                description="Content languages for the newsroom and the public site. Editorial-only languages appear in editor tabs but stay hidden from readers until you activate them."
            />
            <div class="flex flex-wrap items-center gap-2">
                <Link
                    v-if="can.translate"
                    :href="interfaceTextIndex()"
                    class="inline-flex h-8 items-center gap-1.5 rounded-md border border-border bg-card px-3 text-xs font-medium text-foreground transition hover:bg-muted"
                >
                    <Languages class="size-3.5" aria-hidden="true" />
                    Interface text
                </Link>
                <Button
                    v-if="can.create"
                    size="small"
                    label="Add language"
                    @click="openCreate"
                >
                    <template #icon>
                        <Plus class="size-4" aria-hidden="true" />
                    </template>
                </Button>
            </div>
        </div>

        <div
            v-if="rebuild.required"
            class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-warning/30 bg-warning-soft px-4 py-3 text-sm"
            role="status"
        >
            <div class="flex items-start gap-2.5">
                <RefreshCw
                    class="mt-0.5 size-4 shrink-0 text-warning"
                    aria-hidden="true"
                />
                <p>
                    <span class="font-semibold"
                        >The public language list changed.</span
                    >
                    The public site has to be rebuilt before new language
                    addresses, the language switcher and text direction change.
                    Stories in languages that were already live are not
                    affected.
                    <template v-if="rebuild.hookConfigured">
                        Use <strong>Rebuild public site</strong>; it takes a few
                        minutes.
                    </template>
                    <template v-else>
                        Ask whoever hosts your website to rebuild and redeploy
                        the public site (or to set up an automatic rebuild
                        link), then click <strong>Done, dismiss</strong>.
                    </template>
                </p>
            </div>
            <div class="flex items-center gap-2">
                <Button
                    v-if="rebuild.hookConfigured && can.update"
                    size="small"
                    label="Rebuild public site"
                    @click="rebuildSite()"
                />
                <Button
                    v-if="can.update"
                    size="small"
                    text
                    severity="secondary"
                    :label="
                        rebuild.hookConfigured ? 'Dismiss' : 'Done, dismiss'
                    "
                    @click="rebuildSite(true)"
                />
            </div>
        </div>

        <div class="grid gap-3 sm:grid-cols-3">
            <div class="admin-panel px-4 py-3">
                <p class="text-xs text-muted-foreground">Active (public)</p>
                <p class="font-serif text-2xl font-bold tabular-nums">
                    {{ counts.active }}
                </p>
            </div>
            <div class="admin-panel px-4 py-3">
                <p class="text-xs text-muted-foreground">Editorial only</p>
                <p class="font-serif text-2xl font-bold tabular-nums">
                    {{ counts.editorial }}
                </p>
            </div>
            <div class="admin-panel px-4 py-3">
                <p class="text-xs text-muted-foreground">Archived</p>
                <p class="font-serif text-2xl font-bold tabular-nums">
                    {{ counts.archived }}
                </p>
            </div>
        </div>

        <section class="admin-panel">
            <header class="admin-panel__head admin-panel__head--split">
                <div>
                    <h2>Language registry</h2>
                    <p>
                        Drag rows to set the order of editor tabs and the public
                        language switcher.
                    </p>
                </div>
            </header>
            <div class="list-table-shell">
                <DataTable
                    :value="rows"
                    data-key="id"
                    :reorderable-rows="can.update"
                    @row-reorder="onReorder"
                >
                    <Column
                        v-if="can.update"
                        row-reorder
                        header-style="width: 3rem"
                    >
                        <template #header
                            ><span class="sr-only">Reorder</span></template
                        >
                    </Column>

                    <Column header="Language">
                        <template #body="{ data }: { data: LanguageRow }">
                            <div class="flex items-center gap-3">
                                <span
                                    class="inline-flex h-8 min-w-10 items-center justify-center rounded-md border border-border bg-muted px-1.5 font-mono text-xs font-semibold uppercase"
                                    >{{ data.code }}</span
                                >
                                <div class="min-w-0">
                                    <div
                                        class="flex flex-wrap items-center gap-1.5 font-medium"
                                    >
                                        <span>{{ data.name }}</span>
                                        <span
                                            class="text-muted-foreground"
                                            :lang="data.bcp47"
                                            :dir="data.direction"
                                            >{{ data.native_name }}</span
                                        >
                                        <span
                                            v-if="data.is_default"
                                            class="status-chip status-chip--live"
                                        >
                                            <Star
                                                class="size-3"
                                                aria-hidden="true"
                                            />
                                            Default
                                        </span>
                                    </div>
                                    <div
                                        class="mt-0.5 text-xs text-muted-foreground"
                                    >
                                        {{ data.bcp47 }} ·
                                        {{
                                            data.direction === 'rtl'
                                                ? 'Right to left'
                                                : 'Left to right'
                                        }}
                                        <template v-if="data.script">
                                            · {{ data.script }}</template
                                        >
                                        <template v-if="data.fallback_code">
                                            · falls back to
                                            {{ data.fallback_code }}</template
                                        >
                                    </div>
                                </div>
                            </div>
                        </template>
                    </Column>

                    <Column header="Status" style="width: 10rem">
                        <template #body="{ data }: { data: LanguageRow }">
                            <span :class="statusChip(data.status)">{{
                                statusLabel(data.status)
                            }}</span>
                        </template>
                    </Column>

                    <Column header="Article coverage" style="width: 13rem">
                        <template #body="{ data }: { data: LanguageRow }">
                            <div class="flex items-center gap-2">
                                <div
                                    class="h-1.5 flex-1 overflow-hidden rounded-full bg-muted"
                                    role="progressbar"
                                    :aria-valuenow="data.article_coverage"
                                    aria-valuemin="0"
                                    aria-valuemax="100"
                                    :aria-label="`${data.name} article coverage`"
                                >
                                    <div
                                        class="h-full rounded-full bg-primary"
                                        :style="{
                                            width: `${data.article_coverage}%`,
                                        }"
                                    />
                                </div>
                                <span
                                    class="w-9 text-right text-xs tabular-nums"
                                    >{{ data.article_coverage }}%</span
                                >
                            </div>
                        </template>
                    </Column>

                    <Column header="Content" style="width: 8rem">
                        <template #body="{ data }: { data: LanguageRow }">
                            <span
                                class="text-sm tabular-nums"
                                :title="usageSummary(data) || 'No content yet'"
                                >{{
                                    data.usage_total.toLocaleString()
                                }}
                                items</span
                            >
                        </template>
                    </Column>

                    <Column header="Actions" style="width: 15rem">
                        <template #body="{ data }: { data: LanguageRow }">
                            <div class="flex flex-wrap justify-end gap-1">
                                <Button
                                    v-if="
                                        can.update &&
                                        !data.is_default &&
                                        data.status === 'active'
                                    "
                                    v-tooltip.top="'Make default'"
                                    text
                                    rounded
                                    size="small"
                                    severity="secondary"
                                    :aria-label="`Make ${data.name} the default language`"
                                    @click="makeDefault(data)"
                                >
                                    <template #icon
                                        ><Star
                                            class="size-4"
                                            aria-hidden="true"
                                    /></template>
                                </Button>
                                <Button
                                    v-if="
                                        can.update &&
                                        data.status === 'editorial'
                                    "
                                    size="small"
                                    text
                                    label="Activate"
                                    @click="setStatus(data, 'active')"
                                />
                                <Button
                                    v-if="
                                        can.update && data.status === 'archived'
                                    "
                                    size="small"
                                    text
                                    label="Restore"
                                    @click="setStatus(data, 'editorial')"
                                />
                                <Button
                                    v-if="can.update"
                                    v-tooltip.top="'Edit'"
                                    text
                                    rounded
                                    size="small"
                                    severity="secondary"
                                    :aria-label="`Edit ${data.name}`"
                                    @click="openEdit(data)"
                                >
                                    <template #icon
                                        ><Pencil
                                            class="size-4"
                                            aria-hidden="true"
                                    /></template>
                                </Button>
                                <Button
                                    v-if="
                                        can.update &&
                                        !data.is_default &&
                                        data.status !== 'archived' &&
                                        data.usage_total > 0
                                    "
                                    v-tooltip.top="'Archive (keeps content)'"
                                    text
                                    rounded
                                    size="small"
                                    severity="warn"
                                    :aria-label="`Archive ${data.name}`"
                                    @click="archive(data)"
                                >
                                    <template #icon
                                        ><Archive
                                            class="size-4"
                                            aria-hidden="true"
                                    /></template>
                                </Button>
                                <Button
                                    v-if="
                                        can.delete &&
                                        !data.is_default &&
                                        data.usage_total === 0
                                    "
                                    v-tooltip.top="'Remove'"
                                    text
                                    rounded
                                    size="small"
                                    severity="danger"
                                    :aria-label="`Remove ${data.name}`"
                                    @click="remove(data)"
                                >
                                    <template #icon
                                        ><Trash2
                                            class="size-4"
                                            aria-hidden="true"
                                    /></template>
                                </Button>
                            </div>
                        </template>
                    </Column>
                </DataTable>
            </div>
        </section>

        <Dialog
            v-model:visible="dialogOpen"
            modal
            :header="editing ? `Edit ${editing.name}` : 'Add language'"
            :style="{ width: '40rem' }"
            :breakpoints="{ '640px': '95vw' }"
        >
            <form class="space-y-4" @submit.prevent="save">
                <FormField
                    v-if="!editing"
                    label="Start from a preset"
                    input-id="language-preset"
                    hint="Fills in the code, names, direction, script, font and digits. You can adjust everything below."
                >
                    <Select
                        v-model="presetCode"
                        input-id="language-preset"
                        :options="availablePresets"
                        option-label="label"
                        option-value="value"
                        filter
                        show-clear
                        placeholder="Search languages…"
                        class="w-full"
                        @update:model-value="applyPreset"
                    />
                </FormField>

                <div class="grid gap-4 sm:grid-cols-2">
                    <FormField
                        label="Short code"
                        input-id="language-code"
                        :error="form.errors.code"
                        :hint="
                            codeLocked
                                ? 'Locked: content already uses this code.'
                                : 'Two or three lowercase letters. Appears in web addresses, e.g. /ar.'
                        "
                    >
                        <InputText
                            id="language-code"
                            v-model="form.code"
                            :disabled="codeLocked"
                            class="w-full font-mono"
                            maxlength="8"
                        />
                    </FormField>
                    <FormField
                        label="English name"
                        input-id="language-name"
                        :error="form.errors.name"
                    >
                        <InputText
                            id="language-name"
                            v-model="form.name"
                            class="w-full"
                            maxlength="64"
                        />
                    </FormField>
                    <FormField
                        label="Native name"
                        input-id="language-native"
                        :error="form.errors.native_name"
                        hint="Shown in the public language switcher."
                    >
                        <InputText
                            id="language-native"
                            v-model="form.native_name"
                            class="w-full"
                            maxlength="64"
                            :dir="form.direction"
                        />
                    </FormField>
                </div>

                <FormField
                    label="Text direction"
                    input-id="language-direction"
                    :error="form.errors.direction"
                >
                    <SelectButton
                        v-model="form.direction"
                        :options="directionOptions"
                        option-label="label"
                        option-value="value"
                        :allow-empty="false"
                        aria-labelledby="language-direction"
                    />
                </FormField>

                <details
                    class="rounded-lg border border-border px-3 py-2"
                    :open="
                        !!(
                            form.errors.bcp47 ||
                            form.errors.script ||
                            form.errors.font_stack ||
                            form.errors.number_system
                        )
                    "
                >
                    <summary class="cursor-pointer text-sm font-medium">
                        Advanced settings
                        <span class="font-normal text-muted-foreground"
                            >(filled in from the language list; rarely
                            changed)</span
                        >
                    </summary>
                    <div class="mt-3 grid gap-4 sm:grid-cols-2">
                        <FormField
                            label="Regional code"
                            input-id="language-bcp47"
                            :error="form.errors.bcp47"
                            hint="Tells search engines and browsers the language and region, e.g. ar-SA."
                        >
                            <InputText
                                id="language-bcp47"
                                v-model="form.bcp47"
                                class="w-full font-mono"
                                maxlength="16"
                            />
                        </FormField>
                        <FormField
                            label="Script"
                            input-id="language-script"
                            :error="form.errors.script"
                            hint="Writing system code, e.g. Arab for Arabic letters."
                        >
                            <InputText
                                id="language-script"
                                v-model="form.script"
                                class="w-full font-mono"
                                maxlength="4"
                            />
                        </FormField>
                        <FormField
                            label="Font"
                            input-id="language-font"
                            :error="form.errors.font_stack"
                        >
                            <Select
                                v-model="form.font_stack"
                                input-id="language-font"
                                :options="fontOptions"
                                option-label="label"
                                option-value="value"
                                show-clear
                                placeholder="Default"
                                class="w-full"
                            />
                        </FormField>
                        <FormField
                            label="Digits"
                            input-id="language-digits"
                            :error="form.errors.number_system"
                            hint="Which digits to show, e.g. beng for Bangla numerals, latn for 0–9."
                        >
                            <InputText
                                id="language-digits"
                                v-model="form.number_system"
                                class="w-full font-mono"
                                maxlength="8"
                            />
                        </FormField>
                    </div>
                </details>

                <div class="grid gap-4 sm:grid-cols-2">
                    <FormField
                        label="Fallback language"
                        input-id="language-fallback"
                        :error="form.errors.fallback_code"
                        hint="Used when a story has no version in this language. Defaults to the site default."
                    >
                        <Select
                            v-model="form.fallback_code"
                            input-id="language-fallback"
                            :options="fallbackOptions"
                            option-label="label"
                            option-value="value"
                            show-clear
                            placeholder="Site default"
                            class="w-full"
                        />
                    </FormField>
                    <FormField
                        label="Status"
                        input-id="language-status"
                        :error="form.errors.status"
                    >
                        <Select
                            v-model="form.status"
                            input-id="language-status"
                            :options="statuses"
                            option-label="label"
                            option-value="value"
                            :disabled="editing?.is_default"
                            class="w-full"
                        />
                    </FormField>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <Button
                        type="button"
                        label="Cancel"
                        severity="secondary"
                        text
                        @click="dialogOpen = false"
                    />
                    <Button
                        type="submit"
                        :label="editing ? 'Save language' : 'Add language'"
                        :loading="form.processing"
                    />
                </div>
            </form>
        </Dialog>
    </div>
</template>
