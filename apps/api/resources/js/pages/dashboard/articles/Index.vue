<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import Button from 'primevue/button';
import Column from 'primevue/column';
import DataTable from 'primevue/datatable';
import IconField from 'primevue/iconfield';
import InputIcon from 'primevue/inputicon';
import InputText from 'primevue/inputtext';
import Select from 'primevue/select';
import Tag from 'primevue/tag';
import ToggleSwitch from 'primevue/toggleswitch';
import { useConfirm } from 'primevue/useconfirm';
import { computed, ref } from 'vue';
import Heading from '@/components/Heading.vue';
import { useTableQuery } from '@/composables/useTableQuery';
import { dashboard } from '@/routes';
import { bulk, create, destroy, edit, index, restore } from '@/routes/articles';
import type { ArticleStatus, Option, StatusOption } from '@/types/content';
import type { Paginated } from '@/types/pagination';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Articles', href: index() },
        ],
    },
});

type ArticleRow = {
    id: number;
    titles: Record<string, string | null>;
    title: string | null;
    status: ArticleStatus;
    category: string | null;
    author: string | null;
    thumb_url: string | null;
    is_featured: boolean;
    is_breaking: boolean;
    publish_at: string | null;
    published_at: string | null;
    updated_at: string | null;
    view_count: number;
    deleted: boolean;
    can: { update: boolean; delete: boolean };
};

type Filters = {
    search: string;
    status: ArticleStatus | null;
    category: number | null;
    author: number | null;
    flag: 'featured' | 'breaking' | null;
    mine: boolean;
    trashed: boolean;
};

const props = defineProps<{
    articles: Paginated<ArticleRow>;
    filters: Filters;
    statuses: StatusOption[];
    categories: Option[];
    authors: Option[];
    can: {
        create: boolean;
        publish: boolean;
        feature: boolean;
        delete: boolean;
    };
}>();

const page = usePage();
const localeNames = page.props.content.localeNames;
const confirm = useConfirm();
const filters = ref({ ...props.filters });
const { search, onPage, setFilter } = useTableQuery(() => index().url, {
    ...props.filters,
});
const selected = ref<ArticleRow[]>([]);
const bulkCategory = ref<number | null>(null);

const dateFormat = new Intl.DateTimeFormat(undefined, {
    dateStyle: 'medium',
    timeStyle: 'short',
});
const statusMap = computed(() =>
    Object.fromEntries(props.statuses.map((s) => [s.value, s])),
);
const flags = [
    { label: 'Featured', value: 'featured' },
    { label: 'Breaking', value: 'breaking' },
];

const bulkActions = computed(() => {
    const actions: {
        label: string;
        icon: string;
        action: string;
        severity?: string;
    }[] = [];

    if (props.can.publish) {
        actions.push({
            label: 'Publish',
            icon: 'pi pi-send',
            action: 'publish',
        });
        actions.push({
            label: 'Unpublish',
            icon: 'pi pi-eye-slash',
            action: 'unpublish',
        });
    }

    if (props.can.feature) {
        actions.push({
            label: 'Feature',
            icon: 'pi pi-star',
            action: 'feature',
        });
        actions.push({
            label: 'Unfeature',
            icon: 'pi pi-star-fill',
            action: 'unfeature',
        });
        actions.push({
            label: 'Mark breaking',
            icon: 'pi pi-bolt',
            action: 'breaking',
        });
        actions.push({
            label: 'Clear breaking',
            icon: 'pi pi-times-circle',
            action: 'unbreaking',
        });
    }

    if (props.can.delete) {
        actions.push({
            label: 'Delete',
            icon: 'pi pi-trash',
            action: 'delete',
            severity: 'danger',
        });
    }

    return actions;
});

function runBulk(action: string, extra: Record<string, unknown> = {}): void {
    const ids = selected.value.map((a) => a.id);
    const send = () =>
        router.post(
            bulk().url,
            { action, ids, ...extra },
            {
                preserveScroll: true,
                onSuccess: () => {
                    selected.value = [];
                    bulkCategory.value = null;
                },
            },
        );

    if (action !== 'delete') {
        send();

        return;
    }

    confirm.require({
        header: 'Delete articles',
        message: `Move ${ids.length} article(s) to trash?`,
        icon: 'pi pi-exclamation-triangle',
        acceptProps: { label: 'Delete', severity: 'danger' },
        rejectProps: { label: 'Cancel', severity: 'secondary', text: true },
        accept: send,
    });
}

function remove(row: ArticleRow): void {
    confirm.require({
        header: 'Delete article',
        message: `Move “${row.title}” to trash?`,
        icon: 'pi pi-exclamation-triangle',
        acceptProps: { label: 'Delete', severity: 'danger' },
        rejectProps: { label: 'Cancel', severity: 'secondary', text: true },
        accept: () =>
            router.delete(destroy(row.id).url, { preserveScroll: true }),
    });
}

function when(row: ArticleRow): string {
    if (row.status === 'scheduled' && row.publish_at) {
        return `Goes live ${dateFormat.format(new Date(row.publish_at))}`;
    }

    if (row.published_at) {
        return dateFormat.format(new Date(row.published_at));
    }

    return row.updated_at
        ? `Edited ${dateFormat.format(new Date(row.updated_at))}`
        : '';
}
</script>

<template>
    <Head title="Articles" />

    <div class="flex flex-1 flex-col gap-4 p-4 md:p-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <Heading
                title="Articles"
                description="Every story in the newsroom, newest edits first."
            />
            <Link v-if="can.create" :href="create()">
                <Button label="New article" icon="pi pi-plus" size="small" />
            </Link>
        </div>

        <section class="admin-panel">
            <div class="list-table-shell">
                <DataTable
                    v-model:selection="selected"
                    :value="articles.data"
                    lazy
                    paginator
                    :rows="articles.per_page"
                    :total-records="articles.total"
                    :first="(articles.current_page - 1) * articles.per_page"
                    data-key="id"
                    @page="onPage"
                >
                    <template #header>
                        <div class="space-y-3">
                            <div class="flex flex-wrap items-center gap-2">
                                <IconField>
                                    <InputIcon class="pi pi-search" />
                                    <InputText
                                        v-model="search"
                                        placeholder="Search headlines"
                                        size="small"
                                    />
                                </IconField>
                                <Select
                                    v-model="filters.status"
                                    :options="statuses"
                                    option-label="label"
                                    option-value="value"
                                    placeholder="Any status"
                                    show-clear
                                    size="small"
                                    @update:model-value="
                                        setFilter('status', $event)
                                    "
                                />
                                <Select
                                    v-model="filters.category"
                                    :options="categories"
                                    option-label="label"
                                    option-value="value"
                                    placeholder="Any category"
                                    show-clear
                                    filter
                                    size="small"
                                    @update:model-value="
                                        setFilter('category', $event)
                                    "
                                />
                                <Select
                                    v-model="filters.author"
                                    :options="authors"
                                    option-label="label"
                                    option-value="value"
                                    placeholder="Any author"
                                    show-clear
                                    filter
                                    size="small"
                                    @update:model-value="
                                        setFilter('author', $event)
                                    "
                                />
                                <Select
                                    v-model="filters.flag"
                                    :options="flags"
                                    option-label="label"
                                    option-value="value"
                                    placeholder="Any flag"
                                    show-clear
                                    size="small"
                                    @update:model-value="
                                        setFilter('flag', $event)
                                    "
                                />
                                <label
                                    class="ml-auto flex items-center gap-2 text-sm"
                                >
                                    <ToggleSwitch
                                        v-model="filters.mine"
                                        @update:model-value="
                                            setFilter('mine', $event)
                                        "
                                    />
                                    Mine
                                </label>
                                <label class="flex items-center gap-2 text-sm">
                                    <ToggleSwitch
                                        v-model="filters.trashed"
                                        @update:model-value="
                                            setFilter('trashed', $event)
                                        "
                                    />
                                    Trash
                                </label>
                            </div>
                            <div
                                v-if="selected.length && !filters.trashed"
                                class="flex flex-wrap items-center gap-2 rounded-md bg-muted px-3 py-2"
                                data-test="bulk-bar"
                            >
                                <span class="text-sm font-medium"
                                    >{{ selected.length }} selected</span
                                >
                                <Button
                                    v-for="item in bulkActions"
                                    :key="item.action"
                                    :label="item.label"
                                    :icon="item.icon"
                                    :severity="item.severity ?? 'secondary'"
                                    size="small"
                                    outlined
                                    @click="runBulk(item.action)"
                                />
                                <Select
                                    v-model="bulkCategory"
                                    :options="categories"
                                    option-label="label"
                                    option-value="value"
                                    placeholder="Move to category…"
                                    filter
                                    size="small"
                                    @update:model-value="
                                        (id: number | null) =>
                                            id &&
                                            runBulk('category', {
                                                category_id: id,
                                            })
                                    "
                                />
                            </div>
                        </div>
                    </template>
                    <template #empty>No articles found.</template>

                    <Column
                        selection-mode="multiple"
                        header-style="width: 3rem"
                    />
                    <Column header="Headline">
                        <template #body="{ data }">
                            <div class="flex items-center gap-3">
                                <img
                                    v-if="data.thumb_url"
                                    :src="data.thumb_url"
                                    alt=""
                                    class="h-10 w-16 shrink-0 rounded object-cover"
                                    loading="lazy"
                                />
                                <div
                                    v-else
                                    class="h-10 w-16 shrink-0 rounded bg-muted"
                                />
                                <div class="min-w-0">
                                    <component
                                        :is="
                                            data.can.update && !data.deleted
                                                ? Link
                                                : 'span'
                                        "
                                        :href="
                                            data.can.update && !data.deleted
                                                ? edit(data.id).url
                                                : undefined
                                        "
                                        class="line-clamp-2 font-medium hover:text-[#b80000]"
                                    >
                                        {{ data.title ?? 'Untitled' }}
                                    </component>
                                    <div
                                        class="mt-0.5 flex flex-wrap items-center gap-1"
                                    >
                                        <span
                                            v-for="(
                                                title, locale
                                            ) in data.titles"
                                            :key="locale"
                                            class="rounded px-1 text-[10px] uppercase"
                                            :class="
                                                title
                                                    ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300'
                                                    : 'bg-muted text-muted-foreground line-through'
                                            "
                                            :title="
                                                title
                                                    ? `${localeNames[locale]}: ${title}`
                                                    : `No ${localeNames[locale]} version`
                                            "
                                            >{{ locale }}</span
                                        >
                                        <Tag
                                            v-if="data.is_breaking"
                                            value="Breaking"
                                            severity="danger"
                                            class="!px-1.5 !py-0 !text-[10px]"
                                        />
                                        <Tag
                                            v-if="data.is_featured"
                                            value="Featured"
                                            severity="info"
                                            class="!px-1.5 !py-0 !text-[10px]"
                                        />
                                    </div>
                                </div>
                            </div>
                        </template>
                    </Column>
                    <Column header="Category">
                        <template #body="{ data }">
                            <div>{{ data.category ?? '—' }}</div>
                            <div class="text-xs text-muted-foreground">
                                {{ data.author ?? '' }}
                            </div>
                        </template>
                    </Column>
                    <Column header="Status" class="w-48">
                        <template #body="{ data }">
                            <Tag
                                :value="
                                    statusMap[data.status]?.label ?? data.status
                                "
                                :severity="statusMap[data.status]?.severity"
                            />
                            <div class="mt-1 text-xs text-muted-foreground">
                                {{ when(data) }}
                            </div>
                        </template>
                    </Column>
                    <Column header="Views" class="w-20">
                        <template #body="{ data }">{{
                            data.view_count.toLocaleString()
                        }}</template>
                    </Column>
                    <Column class="w-24">
                        <template #header
                            ><span class="sr-only">Actions</span></template
                        >
                        <template #body="{ data }">
                            <div class="flex justify-end gap-1">
                                <Button
                                    v-if="data.deleted && data.can.delete"
                                    icon="pi pi-replay"
                                    size="small"
                                    text
                                    rounded
                                    aria-label="Restore"
                                    @click="
                                        router.post(
                                            restore(data.id).url,
                                            {},
                                            { preserveScroll: true },
                                        )
                                    "
                                />
                                <template v-else-if="!data.deleted">
                                    <Link
                                        v-if="data.can.update"
                                        :href="edit(data.id)"
                                    >
                                        <Button
                                            icon="pi pi-pencil"
                                            size="small"
                                            text
                                            rounded
                                            aria-label="Edit"
                                        />
                                    </Link>
                                    <Button
                                        v-if="data.can.delete"
                                        icon="pi pi-trash"
                                        size="small"
                                        severity="danger"
                                        text
                                        rounded
                                        aria-label="Delete"
                                        @click="remove(data)"
                                    />
                                </template>
                            </div>
                        </template>
                    </Column>
                </DataTable>
            </div>
        </section>
    </div>
</template>
