<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { ArrowLeft, Search } from '@lucide/vue';
import Button from 'primevue/button';
import InputText from 'primevue/inputtext';
import Select from 'primevue/select';
import ToggleSwitch from 'primevue/toggleswitch';
import { computed, reactive, ref, watch } from 'vue';
import Heading from '@/components/Heading.vue';
import { useUnsavedChanges } from '@/composables/useUnsavedChanges';
import { dashboard } from '@/routes';
import languageRoutes from '@/routes/languages';
import interfaceRoutes from '@/routes/languages/interface';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Languages', href: languageRoutes.index() },
            { title: 'Interface text', href: interfaceRoutes.index() },
        ],
    },
});

type Entry = {
    key: string;
    group: string;
    reference: string | null;
    builtin: string | null;
    value: string | null;
};

const props = defineProps<{
    locale: string;
    referenceLocale: string;
    entries: Entry[];
    progress: { translated: number; total: number };
}>();

const page = usePage();
const languages = computed(() => page.props.content.languages);
const current = computed(() =>
    languages.value.find((language) => language.code === props.locale),
);
const reference = computed(() =>
    languages.value.find((language) => language.code === props.referenceLocale),
);

const languageOptions = computed(() =>
    languages.value.map((language) => ({
        value: language.code,
        label: `${language.english_name} · ${language.name}`,
    })),
);

const values = reactive<Record<string, string>>({});
const saving = ref(false);

function resetValues(): void {
    for (const key of Object.keys(values)) {
        delete values[key];
    }

    for (const entry of props.entries) {
        values[entry.key] = entry.value ?? '';
    }
}

resetValues();
watch(() => props.entries, resetValues);

const search = ref('');
const group = ref<string | null>(null);
const missingOnly = ref(false);

// Where each group of text shows up on the public site.
const places: Record<string, string> = {
    ads: 'Advertisement labels',
    article: 'Story pages',
    author: 'Author pages',
    category: 'Category pages',
    consent: 'Cookie banner',
    contact: 'Contact page',
    error: 'Error and “not found” pages',
    footer: 'Footer',
    gallery: 'Photo galleries',
    home: 'Homepage',
    nav: 'Menu and header',
    pagination: 'Page numbers',
    search: 'Search',
    share: 'Share buttons',
    site: 'Whole site',
    social: 'Social links',
    tag: 'Topic (tag) pages',
    time: 'Dates and times',
};

function placeOf(group: string): string {
    return places[group] ?? group;
}

const groups = computed(() =>
    [...new Set(props.entries.map((entry) => entry.group))].map((name) => ({
        value: name,
        label: placeOf(name),
    })),
);

const dirtyKeys = computed(() =>
    props.entries
        .filter((entry) => (values[entry.key] ?? '') !== (entry.value ?? ''))
        .map((entry) => entry.key),
);

const visibleEntries = computed(() => {
    const term = search.value.trim().toLowerCase();

    return props.entries.filter((entry) => {
        if (group.value && entry.group !== group.value) {
            return false;
        }

        if (missingOnly.value && (values[entry.key] || entry.builtin)) {
            return false;
        }

        return (
            !term ||
            entry.key.toLowerCase().includes(term) ||
            (entry.reference ?? '').toLowerCase().includes(term) ||
            (values[entry.key] ?? '').toLowerCase().includes(term)
        );
    });
});

const percent = computed(() =>
    props.progress.total
        ? Math.round((props.progress.translated / props.progress.total) * 100)
        : 0,
);

const { confirmDiscard } = useUnsavedChanges(
    () => dirtyKeys.value.length > 0 && !saving.value,
);

function switchLocale(code: string): void {
    if (code === props.locale || !confirmDiscard()) {
        return;
    }

    router.get(
        interfaceRoutes.index().url,
        { locale: code },
        { preserveScroll: false },
    );
}

function save(): void {
    const payload: Record<string, string> = {};

    for (const key of dirtyKeys.value) {
        payload[key] = values[key] ?? '';
    }

    saving.value = true;
    router.put(
        interfaceRoutes.update().url,
        { locale: props.locale, values: payload },
        {
            preserveScroll: true,
            onFinish: () => (saving.value = false),
        },
    );
}
</script>

<template>
    <Head title="Interface text" />

    <div class="admin-page">
        <div class="admin-page__header">
            <Heading
                title="Interface text"
                eyebrow="Languages"
                description="Translate the public site's menus, labels and buttons. Leave a field empty to use the built-in text; changes show on the site within a few minutes."
            />
            <Link
                :href="languageRoutes.index()"
                class="inline-flex h-8 items-center gap-1.5 rounded-md border border-border bg-card px-3 text-xs font-medium text-foreground transition hover:bg-muted"
            >
                <ArrowLeft class="size-3.5" aria-hidden="true" />
                All languages
            </Link>
        </div>

        <section class="admin-panel">
            <div
                class="flex flex-wrap items-end gap-4 border-b border-border px-5 py-4"
            >
                <div class="w-64 space-y-1.5">
                    <label for="interface-locale" class="text-sm font-medium"
                        >Language</label
                    >
                    <Select
                        :model-value="locale"
                        input-id="interface-locale"
                        :options="languageOptions"
                        option-label="label"
                        option-value="value"
                        class="w-full"
                        @update:model-value="switchLocale"
                    />
                </div>
                <div class="w-48 space-y-1.5">
                    <label for="interface-group" class="text-sm font-medium"
                        >Section</label
                    >
                    <Select
                        v-model="group"
                        input-id="interface-group"
                        :options="groups"
                        option-label="label"
                        option-value="value"
                        show-clear
                        placeholder="All sections"
                        class="w-full"
                    />
                </div>
                <div class="min-w-56 flex-1 space-y-1.5">
                    <label for="interface-search" class="text-sm font-medium"
                        >Search</label
                    >
                    <span class="relative block">
                        <Search
                            class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                            aria-hidden="true"
                        />
                        <InputText
                            id="interface-search"
                            v-model="search"
                            placeholder="Key or text…"
                            class="w-full pl-9"
                        />
                    </span>
                </div>
                <label class="flex h-9 items-center gap-2 text-sm">
                    <ToggleSwitch v-model="missingOnly" />
                    Missing only
                </label>
            </div>

            <div class="flex items-center gap-3 px-5 py-3 text-xs">
                <div
                    class="h-1.5 max-w-xs flex-1 overflow-hidden rounded-full bg-muted"
                    role="progressbar"
                    :aria-valuenow="percent"
                    aria-valuemin="0"
                    aria-valuemax="100"
                    aria-label="Translation progress"
                >
                    <div
                        class="h-full rounded-full bg-primary"
                        :style="{ width: `${percent}%` }"
                    />
                </div>
                <span class="text-muted-foreground tabular-nums"
                    >{{ progress.translated }} of {{ progress.total }} strings
                    translated ({{ percent }}%)</span
                >
            </div>

            <div class="divide-y divide-border border-t border-border">
                <div
                    v-for="entry in visibleEntries"
                    :key="entry.key"
                    class="grid gap-3 px-5 py-3 md:grid-cols-[minmax(0,14rem)_minmax(0,1fr)_minmax(0,1fr)] md:items-start"
                >
                    <div class="min-w-0">
                        <span class="block text-sm font-medium">{{
                            placeOf(entry.group)
                        }}</span>
                        <code
                            class="block truncate text-[11px] text-muted-foreground"
                            :title="entry.key"
                            >{{ entry.key }}</code
                        >
                        <span
                            v-if="
                                (values[entry.key] ?? '') !==
                                (entry.value ?? '')
                            "
                            class="status-chip status-chip--warning mt-1"
                            >Unsaved</span
                        >
                        <span
                            v-else-if="entry.value"
                            class="status-chip status-chip--info mt-1"
                            >Customized</span
                        >
                        <span
                            v-if="
                                entry.key === 'site.name' ||
                                entry.key === 'site.tagline'
                            "
                            class="mt-1 block text-[11px] text-muted-foreground"
                            >Only used when Appearance Studio has none.</span
                        >
                    </div>
                    <p
                        class="text-sm text-muted-foreground"
                        :lang="reference?.language"
                        :dir="reference?.dir"
                    >
                        {{ entry.reference ?? '—' }}
                    </p>
                    <InputText
                        v-model="values[entry.key]"
                        :aria-label="`${placeOf(entry.group)}: ${entry.reference ?? entry.key} in ${current?.english_name ?? locale}`"
                        :placeholder="entry.builtin ?? 'Not translated'"
                        :lang="current?.language"
                        :dir="current?.dir"
                        class="w-full"
                    />
                </div>
                <p
                    v-if="!visibleEntries.length"
                    class="px-5 py-10 text-center text-sm text-muted-foreground"
                >
                    No strings match these filters.
                </p>
            </div>

            <div
                class="sticky bottom-0 flex items-center justify-between gap-3 border-t border-border bg-card/95 px-5 py-3 backdrop-blur-sm"
            >
                <span class="text-xs text-muted-foreground">
                    {{
                        dirtyKeys.length
                            ? `${dirtyKeys.length} unsaved change${dirtyKeys.length === 1 ? '' : 's'}`
                            : 'All changes saved'
                    }}
                </span>
                <div class="flex gap-2">
                    <Button
                        label="Discard"
                        size="small"
                        severity="secondary"
                        text
                        :disabled="!dirtyKeys.length"
                        @click="resetValues"
                    />
                    <Button
                        label="Save changes"
                        size="small"
                        :loading="saving"
                        :disabled="!dirtyKeys.length"
                        @click="save"
                    />
                </div>
            </div>
        </section>
    </div>
</template>
