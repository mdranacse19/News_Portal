<script setup lang="ts">
import { formatDateTime } from '@/lib/datetime';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { ExternalLink, Flame, Plus, Radio, Siren } from '@lucide/vue';
import Button from 'primevue/button';
import Column from 'primevue/column';
import DataTable from 'primevue/datatable';
import type { DataTableRowReorderEvent } from 'primevue/datatable';
import Dialog from 'primevue/dialog';
import InputNumber from 'primevue/inputnumber';
import InputText from 'primevue/inputtext';
import Select from 'primevue/select';
import SelectButton from 'primevue/selectbutton';
import Tag from 'primevue/tag';
import ToggleSwitch from 'primevue/toggleswitch';
import { useConfirm } from 'primevue/useconfirm';
import { computed, ref, watch } from 'vue';
import FormField from '@/components/content/FormField.vue';
import Heading from '@/components/Heading.vue';
import { dashboard } from '@/routes';
import { edit as editArticle } from '@/routes/articles';
import breakingRoutes from '@/routes/breaking-news';
import type { Option, PreviewText } from '@/types/content';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Breaking Desk', href: breakingRoutes.index() },
        ],
    },
});

type BreakingRow = {
    id: number;
    article_id: number | null;
    article_title: string | null;
    article_published: boolean;
    headlines: Record<string, { headline: string | null }>;
    display_title: string;
    severity: 'urgent' | 'breaking' | 'developing' | 'live' | string;
    external_url: string | null;
    open_in_new_tab: boolean;
    is_active: boolean;
    is_live: boolean;
    is_expired: boolean;
    starts_at: string | null;
    expires_at: string | null;
    updated_at: string | null;
};

type ArticleOption = {
    value: number;
    label: string;
    titles: Record<string, string | null>;
};

type TickerSettings = {
    enabled: boolean;
    placement: 'all_pages' | 'home_only';
    interval_ms: number;
    dismissible: boolean;
};

const props = defineProps<{
    items: BreakingRow[];
    articles: ArticleOption[];
    severities: Option<string>[];
    tickerSettings: TickerSettings;
    previewText: PreviewText;
    can: {
        create: boolean;
        update: boolean;
        delete: boolean;
    };
}>();

const page = usePage();
const confirm = useConfirm();
const locales = computed(() => page.props.content.locales);
const localeNames = computed(() => page.props.content.localeNames);

const rows = ref<BreakingRow[]>([...props.items]);
watch(
    () => props.items,
    (next) => (rows.value = [...next]),
);

const previewLang = ref<string>(page.props.content.defaultLocale);
const previewIndex = ref(0);

const liveRows = computed(() => rows.value.filter((item) => item.is_live));
const currentPreview = computed(() => {
    if (!liveRows.value.length) {
        return null;
    }

    return liveRows.value[previewIndex.value % liveRows.value.length] ?? null;
});

function previewHeadline(row: BreakingRow): string {
    return (
        row.headlines[previewLang.value]?.headline ||
        row.display_title ||
        'Breaking update'
    );
}

const settingsForm = useForm({
    enabled: props.tickerSettings.enabled,
    placement: props.tickerSettings.placement,
    interval_seconds: Math.round(props.tickerSettings.interval_ms / 1000),
    dismissible: props.tickerSettings.dismissible,
});

function saveTickerSettings(): void {
    settingsForm
        .transform((data) => ({
            enabled: data.enabled,
            placement: data.placement,
            interval_ms: Math.max(
                3000,
                Math.min(20000, data.interval_seconds * 1000),
            ),
            dismissible: data.dismissible,
        }))
        .put(breakingRoutes.settings().url, { preserveScroll: true });
}

const dialogOpen = ref(false);
const editing = ref<BreakingRow | null>(null);
const sourceMode = ref<'standalone' | 'article'>('standalone');

const sourceModes = [
    { label: 'Standalone Flash Alert', value: 'standalone' },
    { label: 'Link Published Story', value: 'article' },
];

const baseTtlChoices = [
    { label: '2 hours from now', value: 2 },
    { label: '6 hours from now', value: 6 },
    { label: '12 hours from now', value: 12 },
    { label: '24 hours from now', value: 24 },
    { label: 'Until turned off', value: 0 },
];

function hasFutureExpiry(row: BreakingRow | null): boolean {
    return !!row?.expires_at && new Date(row.expires_at).getTime() > Date.now();
}

// Editing keeps the current expiry unless the editor picks a new one.
const ttlChoices = computed(() =>
    hasFutureExpiry(editing.value)
        ? [
              {
                  label: `Keep current (until ${formatDateTime(editing.value!.expires_at!)})`,
                  value: -1,
              },
              ...baseTtlChoices,
          ]
        : baseTtlChoices,
);

const placementOptions = [
    { label: 'Every public page', value: 'all_pages' },
    { label: 'Homepage only', value: 'home_only' },
];

function emptyForm() {
    return {
        article_id: null as number | null,
        severity: 'breaking',
        external_url: '' as string | null,
        open_in_new_tab: false,
        is_active: true,
        ttl_hours: 6,
        headlines: Object.fromEntries(
            locales.value.map((loc) => [
                loc,
                { headline: '' as string | null },
            ]),
        ),
    };
}

const form = useForm(emptyForm());

const selectableArticles = computed<ArticleOption[]>(() => {
    if (
        editing.value?.article_id &&
        !props.articles.some((a) => a.value === editing.value?.article_id)
    ) {
        return [
            {
                value: editing.value.article_id,
                label:
                    editing.value.article_title ??
                    `Article #${editing.value.article_id}`,
                titles: {},
            },
            ...props.articles,
        ];
    }

    return props.articles;
});

function openCreate(mode: 'standalone' | 'article' = 'standalone'): void {
    editing.value = null;
    sourceMode.value = mode;
    form.defaults(emptyForm());
    form.reset();
    form.clearErrors();
    dialogOpen.value = true;
}

function openEdit(row: BreakingRow): void {
    editing.value = row;
    sourceMode.value = row.article_id ? 'article' : 'standalone';
    form.defaults({
        article_id: row.article_id,
        severity: row.severity,
        external_url: row.external_url ?? '',
        open_in_new_tab: row.open_in_new_tab,
        is_active: row.is_active,
        ttl_hours: hasFutureExpiry(row) ? -1 : row.expires_at ? 6 : 0,
        headlines: Object.fromEntries(
            locales.value.map((loc) => [
                loc,
                { headline: row.headlines[loc]?.headline ?? '' },
            ]),
        ),
    });
    form.reset();
    form.clearErrors();
    dialogOpen.value = true;
}

function onSelectArticle(articleId: number | null): void {
    form.article_id = articleId;
    const found = selectableArticles.value.find((a) => a.value === articleId);

    if (!found) {
        return;
    }

    for (const loc of locales.value) {
        if (!form.headlines[loc]?.headline && found.titles[loc]) {
            form.headlines[loc] = { headline: found.titles[loc] };
        }
    }
}

function submitAlert(): void {
    if (sourceMode.value === 'standalone') {
        form.article_id = null;
    }

    const options = {
        preserveScroll: true,
        onSuccess: () => {
            dialogOpen.value = false;
        },
    };

    if (editing.value) {
        form.put(breakingRoutes.update(editing.value.id).url, options);
    } else {
        form.post(breakingRoutes.store().url, options);
    }
}

function toggleRow(row: BreakingRow): void {
    router.post(
        breakingRoutes.toggle(row.id).url,
        {},
        { preserveScroll: true },
    );
}

function onReorder(event: DataTableRowReorderEvent): void {
    rows.value = event.value as BreakingRow[];
    router.post(
        breakingRoutes.reorder().url,
        { ids: rows.value.map((r) => r.id) },
        { preserveScroll: true },
    );
}

function removeRow(row: BreakingRow): void {
    confirm.require({
        header: 'Remove breaking alert',
        message: `Remove "${row.display_title}" from the breaking news ticker?`,
        icon: 'pi pi-exclamation-triangle',
        acceptProps: { label: 'Remove', severity: 'danger' },
        rejectProps: { label: 'Cancel', severity: 'secondary', text: true },
        accept: () =>
            router.delete(breakingRoutes.destroy(row.id).url, {
                preserveScroll: true,
            }),
    });
}

function severityBadge(
    severity: string,
): 'danger' | 'warn' | 'info' | 'secondary' {
    switch (severity) {
        case 'urgent':
            return 'danger';
        case 'live':
            return 'warn';
        case 'developing':
            return 'info';
        default:
            return 'danger';
    }
}

function expiryLabel(row: BreakingRow): string {
    if (!row.expires_at) {
        return 'Manual off';
    }

    const diff = new Date(row.expires_at).getTime() - Date.now();

    if (diff <= 0) {
        return 'Expired';
    }

    const mins = Math.round(diff / 60000);

    if (mins < 60) {
        return `${mins}m remaining`;
    }

    const hrs = Math.floor(mins / 60);
    const rem = mins % 60;

    return rem > 0 ? `${hrs}h ${rem}m remaining` : `${hrs}h remaining`;
}

function error(key: string): string | undefined {
    return (form.errors as Record<string, string | undefined>)[key];
}
</script>

<template>
    <Head title="Breaking Desk" />

    <div class="admin-page">
        <div class="admin-page__header">
            <Heading
                title="Breaking Desk"
                description="Publish urgent flash headlines or promote live articles to the public breaking-news bar with automatic expiration."
            />
            <div v-if="can.create" class="flex flex-wrap items-center gap-2">
                <Button
                    label="Link article"
                    icon="pi pi-link"
                    severity="secondary"
                    outlined
                    size="small"
                    @click="openCreate('article')"
                />
                <Button
                    label="Publish flash alert"
                    icon="pi pi-bolt"
                    size="small"
                    @click="openCreate('standalone')"
                />
            </div>
        </div>

        <details
            class="admin-panel group px-4 py-3 text-sm [&_summary::-webkit-details-marker]:hidden"
        >
            <summary
                class="flex cursor-pointer list-none items-center gap-2 font-medium"
            >
                <i class="pi pi-question-circle text-info" aria-hidden="true" />
                How does a story get into the breaking ticker?
                <i
                    class="pi pi-chevron-down ml-auto text-xs transition group-open:rotate-180"
                    aria-hidden="true"
                />
            </summary>
            <div class="mt-3 grid gap-3 text-muted-foreground md:grid-cols-3">
                <div>
                    <p class="font-medium text-foreground">
                        1. “Breaking news” switch on a story
                    </p>
                    <p>
                        In the story editor. Once the story is live it appears
                        here automatically for 12 hours.
                    </p>
                </div>
                <div>
                    <p class="font-medium text-foreground">
                        2. Articles list → “Mark breaking”
                    </p>
                    <p>The same switch for several stories at once.</p>
                </div>
                <div>
                    <p class="font-medium text-foreground">3. This desk</p>
                    <p>
                        “Link article” promotes any live story; “Publish flash
                        alert” posts a short headline without a story. Here you
                        also change how long an item stays, its order, or switch
                        it off early.
                    </p>
                </div>
            </div>
            <p class="mt-3 text-xs text-muted-foreground">
                Everything ends up in one list below. Turning an item off here
                does not unpublish its story.
            </p>
        </details>

        <section class="admin-panel">
            <header class="admin-panel__head admin-panel__head--split">
                <div class="flex items-center gap-2.5">
                    <span class="admin-panel__badge">
                        <Radio class="size-4" />
                    </span>
                    <div>
                        <h2>Live storefront ticker preview</h2>
                        <p>
                            {{ liveRows.length }} active
                            {{ liveRows.length === 1 ? 'item' : 'items' }}
                            currently eligible for readers.
                        </p>
                    </div>
                </div>
                <div
                    class="inline-flex rounded-lg border border-border bg-muted/60 p-0.5 text-xs"
                >
                    <button
                        v-for="loc in locales"
                        :key="loc"
                        type="button"
                        class="rounded-md px-2.5 py-1 font-medium transition"
                        :class="
                            previewLang === loc
                                ? 'bg-card text-foreground shadow-2xs'
                                : 'text-muted-foreground hover:text-foreground'
                        "
                        @click="previewLang = loc"
                    >
                        {{ localeNames[loc] ?? loc }}
                    </button>
                </div>
            </header>

            <div class="admin-panel__body space-y-4">
                <div
                    v-if="currentPreview && settingsForm.enabled"
                    class="flex items-center justify-between gap-3 rounded-lg bg-primary px-4 py-2.5 text-white shadow-2xs"
                >
                    <div class="flex min-w-0 items-center gap-3">
                        <span
                            class="shrink-0 rounded-xs bg-white px-2 py-0.5 text-[11px] font-bold tracking-wide text-primary uppercase"
                        >
                            {{
                                previewText[previewLang]?.breaking ?? 'Breaking'
                            }}
                        </span>
                        <span class="truncate text-sm font-semibold">
                            {{ previewHeadline(currentPreview) }}
                        </span>
                    </div>
                    <div
                        v-if="liveRows.length > 1"
                        class="flex shrink-0 items-center gap-1.5 text-xs"
                    >
                        <span class="tabular-nums opacity-85"
                            >{{ (previewIndex % liveRows.length) + 1 }} /
                            {{ liveRows.length }}</span
                        >
                        <button
                            type="button"
                            class="rounded border border-white/30 px-2 py-0.5 hover:bg-white/10"
                            @click="previewIndex++"
                        >
                            Next
                        </button>
                    </div>
                </div>
                <div
                    v-else
                    class="rounded-lg border border-dashed border-border bg-muted/30 px-4 py-3 text-xs text-muted-foreground"
                >
                    <template v-if="!settingsForm.enabled">
                        The global breaking ticker is paused below — readers see
                        no breaking bar even when alerts exist.
                    </template>
                    <template v-else>
                        No active breaking alerts right now — the red strip
                        automatically hides on the public site until you publish
                        an alert.
                    </template>
                </div>

                <form
                    v-if="can.update"
                    class="grid items-end gap-4 border-t border-border/80 pt-4 sm:grid-cols-2 lg:grid-cols-5"
                    @submit.prevent="saveTickerSettings"
                >
                    <label
                        class="flex h-10 items-center gap-2.5 text-xs font-medium"
                    >
                        <ToggleSwitch v-model="settingsForm.enabled" />
                        <span>Enable public ticker</span>
                    </label>
                    <FormField label="Ticker visibility" input-id="placement">
                        <Select
                            v-model="settingsForm.placement"
                            input-id="placement"
                            :options="placementOptions"
                            option-label="label"
                            option-value="value"
                            size="small"
                            class="w-full"
                        />
                    </FormField>
                    <FormField
                        label="Rotation speed (sec)"
                        input-id="interval_seconds"
                    >
                        <InputNumber
                            v-model="settingsForm.interval_seconds"
                            input-id="interval_seconds"
                            :min="3"
                            :max="20"
                            show-buttons
                            size="small"
                            fluid
                        />
                    </FormField>
                    <label
                        class="flex h-10 items-center gap-2.5 text-xs font-medium"
                    >
                        <ToggleSwitch v-model="settingsForm.dismissible" />
                        <span>Allow reader dismiss</span>
                    </label>
                    <div class="flex justify-end">
                        <Button
                            type="submit"
                            label="Save bar settings"
                            icon="pi pi-check"
                            size="small"
                            severity="secondary"
                            outlined
                            :loading="settingsForm.processing"
                        />
                    </div>
                </form>
            </div>
        </section>

        <section class="admin-panel">
            <header class="admin-panel__head">
                <span class="admin-panel__badge">
                    <Siren class="size-4" />
                </span>
                <div>
                    <h2>Breaking alerts queue</h2>
                    <p>
                        Drag rows to set ticker order. Expired alerts stop
                        showing automatically.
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
                    <template #empty>
                        <div class="py-8 text-center">
                            <Flame
                                class="mx-auto mb-2 size-7 text-muted-foreground/60"
                            />
                            <p class="text-sm font-medium">
                                No breaking news alerts in the queue
                            </p>
                            <p class="mt-0.5 text-xs text-muted-foreground">
                                Publish a standalone flash headline or link an
                                existing published article above.
                            </p>
                        </div>
                    </template>

                    <Column
                        v-if="can.update"
                        row-reorder
                        header-style="width: 3rem"
                    >
                        <template #header
                            ><span class="sr-only">Reorder</span></template
                        >
                    </Column>

                    <Column header="Headline & Source">
                        <template #body="{ data }: { data: BreakingRow }">
                            <div class="space-y-1">
                                <div class="font-medium">
                                    {{ data.display_title }}
                                </div>
                                <div
                                    class="flex flex-wrap items-center gap-2 text-xs text-muted-foreground"
                                >
                                    <span
                                        v-if="data.article_id"
                                        class="inline-flex items-center gap-1"
                                    >
                                        <span>Linked story:</span>
                                        <Link
                                            :href="editArticle(data.article_id)"
                                            class="font-medium text-primary hover:underline"
                                        >
                                            #{{ data.article_id }}
                                        </Link>
                                    </span>
                                    <span
                                        v-else
                                        class="rounded bg-muted px-1.5 py-0.5 text-[11px] font-medium"
                                    >
                                        Standalone Flash
                                    </span>
                                    <a
                                        v-if="data.external_url"
                                        :href="data.external_url"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="inline-flex items-center gap-1 hover:underline"
                                    >
                                        <span>{{ data.external_url }}</span>
                                        <ExternalLink class="size-3" />
                                    </a>
                                </div>
                            </div>
                        </template>
                    </Column>

                    <Column header="Priority" class="w-32">
                        <template #body="{ data }: { data: BreakingRow }">
                            <Tag
                                :value="data.severity.toUpperCase()"
                                :severity="severityBadge(data.severity)"
                            />
                        </template>
                    </Column>

                    <Column header="Window" class="w-40">
                        <template #body="{ data }: { data: BreakingRow }">
                            <span
                                class="text-xs font-medium"
                                :class="
                                    data.is_expired
                                        ? 'text-destructive'
                                        : 'text-muted-foreground'
                                "
                            >
                                {{ expiryLabel(data) }}
                            </span>
                        </template>
                    </Column>

                    <Column header="Live" class="w-28">
                        <template #body="{ data }: { data: BreakingRow }">
                            <ToggleSwitch
                                v-if="can.update"
                                :model-value="data.is_live"
                                :aria-label="`Toggle ${data.display_title}`"
                                @update:model-value="toggleRow(data)"
                            />
                            <Tag
                                v-else
                                :value="data.is_live ? 'Live' : 'Off'"
                                :severity="
                                    data.is_live ? 'success' : 'secondary'
                                "
                            />
                        </template>
                    </Column>

                    <Column v-if="can.update || can.delete" class="w-28">
                        <template #header
                            ><span class="sr-only">Actions</span></template
                        >
                        <template #body="{ data }: { data: BreakingRow }">
                            <div class="flex justify-end gap-1">
                                <Button
                                    v-if="can.update"
                                    icon="pi pi-pencil"
                                    size="small"
                                    text
                                    rounded
                                    :aria-label="`Edit ${data.display_title}`"
                                    @click="openEdit(data)"
                                />
                                <Button
                                    v-if="can.delete"
                                    icon="pi pi-trash"
                                    size="small"
                                    severity="danger"
                                    text
                                    rounded
                                    :aria-label="`Delete ${data.display_title}`"
                                    @click="removeRow(data)"
                                />
                            </div>
                        </template>
                    </Column>
                </DataTable>
            </div>
        </section>

        <Dialog
            v-model:visible="dialogOpen"
            :header="
                editing ? 'Edit breaking alert' : 'Publish breaking news alert'
            "
            modal
            :style="{ width: '38rem' }"
            :breakpoints="{ '640px': '95vw' }"
        >
            <form
                id="breaking-form"
                class="space-y-4"
                @submit.prevent="submitAlert"
            >
                <SelectButton
                    v-model="sourceMode"
                    :options="sourceModes"
                    option-label="label"
                    option-value="value"
                    :allow-empty="false"
                    class="w-full"
                />

                <FormField
                    v-if="sourceMode === 'article'"
                    label="Published article"
                    input-id="article_id"
                    :error="form.errors.article_id"
                    hint="Headlines default to the article title unless customized below."
                >
                    <Select
                        :model-value="form.article_id"
                        input-id="article_id"
                        :options="selectableArticles"
                        option-label="label"
                        option-value="value"
                        placeholder="Search published stories…"
                        filter
                        class="w-full"
                        @update:model-value="onSelectArticle"
                    />
                </FormField>

                <template v-for="loc in locales" :key="loc">
                    <FormField
                        :label="`Ticker headline (${localeNames[loc] ?? loc})`"
                        :input-id="`headline-${loc}`"
                        :error="error(`headlines.${loc}.headline`)"
                        :hint="
                            sourceMode === 'article'
                                ? 'Optional shorter headline override for the ticker.'
                                : 'Keep concise (under 140 characters works best).'
                        "
                    >
                        <InputText
                            :id="`headline-${loc}`"
                            v-model="form.headlines[loc].headline"
                            class="w-full"
                            :lang="loc"
                        />
                    </FormField>
                </template>

                <div
                    v-if="sourceMode === 'standalone'"
                    class="grid gap-4 sm:grid-cols-[1fr_auto]"
                >
                    <FormField
                        label="Destination URL (optional)"
                        input-id="external_url"
                        :error="form.errors.external_url"
                        hint="Internal path (/category/news) or full secure URL."
                    >
                        <InputText
                            id="external_url"
                            v-model="form.external_url"
                            placeholder="/category/bangladesh or external URL"
                            class="w-full"
                        />
                    </FormField>
                    <label
                        class="flex items-center gap-2 pt-6 text-xs font-medium"
                    >
                        <ToggleSwitch v-model="form.open_in_new_tab" />
                        <span>New tab</span>
                    </label>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <FormField
                        label="Priority badge"
                        input-id="severity"
                        :error="form.errors.severity"
                    >
                        <Select
                            v-model="form.severity"
                            input-id="severity"
                            :options="severities"
                            option-label="label"
                            option-value="value"
                            class="w-full"
                        />
                    </FormField>
                    <FormField
                        label="Auto-expiration"
                        input-id="ttl_hours"
                        :error="form.errors.ttl_hours"
                    >
                        <Select
                            v-model="form.ttl_hours"
                            input-id="ttl_hours"
                            :options="ttlChoices"
                            option-label="label"
                            option-value="value"
                            class="w-full"
                        />
                    </FormField>
                </div>

                <label class="flex items-center gap-3 text-sm">
                    <ToggleSwitch v-model="form.is_active" />
                    <span>Make live immediately on the public ticker</span>
                </label>
            </form>

            <template #footer>
                <Button
                    label="Cancel"
                    severity="secondary"
                    text
                    @click="dialogOpen = false"
                />
                <Button
                    type="submit"
                    form="breaking-form"
                    :label="editing ? 'Save alert' : 'Publish alert'"
                    icon="pi pi-bolt"
                    :loading="form.processing"
                />
            </template>
        </Dialog>
    </div>
</template>
