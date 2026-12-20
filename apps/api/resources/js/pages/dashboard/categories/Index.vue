<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import Button from 'primevue/button';
import Column from 'primevue/column';
import DataTable from 'primevue/datatable';
import Dialog from 'primevue/dialog';
import Select from 'primevue/select';
import Tag from 'primevue/tag';
import ToggleSwitch from 'primevue/toggleswitch';
import { useConfirm } from 'primevue/useconfirm';
import { computed, ref } from 'vue';
import Heading from '@/components/Heading.vue';
import { useToast } from '@/composables/useToast';
import { hasPermission } from '@/lib/authorization';
import { dashboard } from '@/routes';
import { create, destroy, edit, index, restore } from '@/routes/categories';
import EmptyState from '@/components/content/EmptyState.vue';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Categories', href: index() },
        ],
    },
});

type CategoryRow = {
    id: number;
    depth: number;
    names: Record<string, string | null>;
    slugs: Record<string, string | null>;
    is_active: boolean;
    show_in_menu: boolean;
    color: string | null;
    sort_order: number;
    articles_count: number;
};

const props = defineProps<{
    categories: CategoryRow[];
    filters: { trashed: boolean };
}>();

const page = usePage();
const locales = page.props.content.locales;
const localeNames = page.props.content.localeNames;
const confirm = useConfirm();
const toast = useToast();
const trashed = ref(props.filters.trashed);

function label(row: CategoryRow): string {
    return Object.values(row.names).find(Boolean) ?? `#${row.id}`;
}

function toggleTrashed(value: boolean): void {
    router.get(index().url, value ? { trashed: 1 } : {}, {
        preserveState: true,
        replace: true,
    });
}

function hasChildren(row: CategoryRow): boolean {
    const position = props.categories.indexOf(row);

    return (props.categories[position + 1]?.depth ?? 0) > row.depth;
}

// A category with stories is deleted only after choosing where they go.
const moving = ref<CategoryRow | null>(null);
const moveTo = ref<number | null>(null);
const movingBusy = ref(false);
const moveOptions = computed(() =>
    props.categories
        .filter((row) => row.id !== moving.value?.id)
        .map((row) => ({
            value: row.id,
            label: `${'— '.repeat(row.depth)}${label(row)}`,
        })),
);

function remove(row: CategoryRow): void {
    if (hasChildren(row)) {
        toast.add({
            severity: 'warn',
            summary: `“${label(row)}” has subcategories`,
            detail: 'Move or delete its subcategories first, then delete it.',
        });

        return;
    }

    if (row.articles_count > 0) {
        moving.value = row;
        moveTo.value = null;

        return;
    }

    confirm.require({
        header: 'Delete category',
        message: `Move “${label(row)}” to trash? It disappears from the site menu; you can restore it from Show trash.`,
        icon: 'pi pi-exclamation-triangle',
        acceptProps: { label: 'Delete', severity: 'danger' },
        rejectProps: { label: 'Cancel', severity: 'secondary', text: true },
        accept: () =>
            router.delete(destroy(row.id).url, { preserveScroll: true }),
    });
}

function moveAndDelete(): void {
    if (!moving.value || !moveTo.value) {
        return;
    }

    movingBusy.value = true;
    router.delete(
        destroy(moving.value.id, { query: { move_to: moveTo.value } }).url,
        {
            preserveScroll: true,
            onSuccess: () => (moving.value = null),
            onFinish: () => (movingBusy.value = false),
        },
    );
}
</script>

<template>
    <Head title="Categories" />

    <div class="admin-page">
        <div class="admin-page__header">
            <Heading
                title="Categories"
                description="Sections of the site, in menu order. Subcategories are indented."
            />
            <Link v-if="hasPermission('category_create')" :href="create()">
                <Button label="New category" icon="pi pi-plus" size="small" />
            </Link>
        </div>

        <section class="admin-panel">
            <div class="list-table-shell">
                <DataTable :value="categories" data-key="id">
                    <template #header>
                        <div class="flex justify-end">
                            <label class="flex items-center gap-2 text-sm">
                                <ToggleSwitch
                                    v-model="trashed"
                                    @update:model-value="toggleTrashed"
                                />
                                Show trash
                            </label>
                        </div>
                    </template>
                    <template #empty>
                        <EmptyState
                            icon="pi-folder"
                            title="No categories yet"
                            text="Categories are the sections of your site, like National or Sport. Every story belongs to one."
                        />
                    </template>

                    <Column
                        v-for="locale in locales"
                        :key="locale"
                        :header="localeNames[locale] ?? locale"
                    >
                        <template #body="{ data }">
                            <div
                                :style="{
                                    paddingLeft: `${data.depth * 1.25}rem`,
                                }"
                                class="flex items-center gap-2"
                            >
                                <span
                                    v-if="data.depth"
                                    class="text-muted-foreground"
                                    >↳</span
                                >
                                <span
                                    v-if="data.color && locale === locales[0]"
                                    class="size-2.5 shrink-0 rounded-full"
                                    :style="{ background: data.color }"
                                />
                                <div>
                                    <div :lang="locale" class="font-medium">
                                        {{ data.names[locale] ?? '—' }}
                                    </div>
                                    <div
                                        v-if="data.slugs[locale]"
                                        class="text-xs text-muted-foreground"
                                    >
                                        /{{ data.slugs[locale] }}
                                    </div>
                                </div>
                            </div>
                        </template>
                    </Column>
                    <Column
                        field="articles_count"
                        header="Articles"
                        class="w-24"
                    />
                    <Column header="Status" class="w-40">
                        <template #body="{ data }">
                            <div class="flex flex-wrap gap-1">
                                <Tag
                                    :value="
                                        data.is_active ? 'Active' : 'Hidden'
                                    "
                                    :severity="
                                        data.is_active ? 'success' : 'warn'
                                    "
                                />
                                <Tag
                                    v-if="data.show_in_menu"
                                    value="Menu"
                                    severity="secondary"
                                />
                            </div>
                        </template>
                    </Column>
                    <Column class="w-28">
                        <template #header
                            ><span class="sr-only">Actions</span></template
                        >
                        <template #body="{ data }">
                            <div class="flex justify-end gap-1">
                                <template v-if="filters.trashed">
                                    <Button
                                        v-if="hasPermission('category_delete')"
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
                                </template>
                                <template v-else>
                                    <Link
                                        v-if="hasPermission('category_update')"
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
                                        v-if="hasPermission('category_delete')"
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

        <Dialog
            :visible="moving !== null"
            modal
            header="Delete category"
            class="w-full max-w-md"
            @update:visible="(open: boolean) => !open && (moving = null)"
        >
            <div v-if="moving" class="space-y-3 text-sm">
                <p>
                    “{{ label(moving) }}” has
                    {{
                        moving.articles_count === 1
                            ? '1 story'
                            : `${moving.articles_count} stories`
                    }}. Choose a category to move
                    {{ moving.articles_count === 1 ? 'it' : 'them' }} to, then
                    the category goes to trash.
                </p>
                <label for="move-to" class="block font-medium"
                    >Move stories to</label
                >
                <Select
                    v-model="moveTo"
                    input-id="move-to"
                    :options="moveOptions"
                    option-label="label"
                    option-value="value"
                    placeholder="Choose a category"
                    filter
                    class="w-full"
                />
            </div>
            <template #footer>
                <Button
                    label="Cancel"
                    severity="secondary"
                    text
                    @click="moving = null"
                />
                <Button
                    label="Move stories and delete"
                    severity="danger"
                    :disabled="!moveTo"
                    :loading="movingBusy"
                    @click="moveAndDelete"
                />
            </template>
        </Dialog>
    </div>
</template>
