<script setup lang="ts">
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import Button from 'primevue/button';
import Column from 'primevue/column';
import DataTable from 'primevue/datatable';
import Dialog from 'primevue/dialog';
import IconField from 'primevue/iconfield';
import InputIcon from 'primevue/inputicon';
import InputText from 'primevue/inputtext';
import { useConfirm } from 'primevue/useconfirm';
import { ref, watch } from 'vue';
import FormField from '@/components/content/FormField.vue';
import Heading from '@/components/Heading.vue';
import { emptyTranslations } from '@/composables/useTranslationsForm';
import { useTableQuery } from '@/composables/useTableQuery';
import { hasPermission } from '@/lib/authorization';
import { dashboard } from '@/routes';
import { destroy, index, restore, store, update } from '@/routes/tags';
import type { Translations } from '@/types/content';
import type { Paginated } from '@/types/pagination';
import { clone } from '@/lib/utils';
import EmptyState from '@/components/content/EmptyState.vue';
import TrashToggle from '@/components/content/TrashToggle.vue';
import SlugChangeNote from '@/components/content/SlugChangeNote.vue';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Tags', href: index() },
        ],
    },
});

type TagRow = {
    id: number;
    translations: Translations<'name' | 'slug'>;
    articles_count: number;
};

const props = defineProps<{
    tags: Paginated<TagRow>;
    filters: { search: string | null; trashed: boolean };
}>();

const page = usePage();
const locales = page.props.content.locales;
const localeNames = page.props.content.localeNames;
const confirm = useConfirm();
const { search, onPage, setFilter } = useTableQuery(() => index().url, {
    search: props.filters.search,
    trashed: props.filters.trashed,
});
const trashed = ref(props.filters.trashed);
watch(trashed, (value) => setFilter('trashed', value));

const dialogOpen = ref(false);
const editing = ref<TagRow | null>(null);
const form = useForm({
    translations: emptyTranslations(['name', 'slug'] as const),
});

function open(tag: TagRow | null): void {
    editing.value = tag;
    form.clearErrors();
    form.translations = tag
        ? clone(tag.translations)
        : emptyTranslations(['name', 'slug'] as const);
    dialogOpen.value = true;
}

function save(): void {
    const route = editing.value ? update(editing.value.id) : store();

    form.submit(route.method, route.url, {
        preserveScroll: true,
        onSuccess: () => (dialogOpen.value = false),
    });
}

function remove(tag: TagRow): void {
    const name = Object.values(tag.translations).find((t) => t.name)?.name;

    confirm.require({
        header: 'Move tag to trash',
        message: `Move “${name}” to trash? It is hidden from ${tag.articles_count} story(ies) until you restore it from Show trash.`,
        icon: 'pi pi-exclamation-triangle',
        acceptProps: { label: 'Move to trash', severity: 'danger' },
        rejectProps: { label: 'Cancel', severity: 'secondary', text: true },
        accept: () =>
            router.delete(destroy(tag.id).url, { preserveScroll: true }),
    });
}

function error(key: string): string | undefined {
    return (form.errors as Record<string, string | undefined>)[key];
}
</script>

<template>
    <Head title="Tags" />

    <div class="admin-page">
        <div class="admin-page__header">
            <Heading
                title="Tags"
                description="Topics that link related stories, e.g. নির্বাচন / Election."
            />
            <Button
                v-if="hasPermission('tag_create')"
                label="New tag"
                icon="pi pi-plus"
                size="small"
                @click="open(null)"
            />
        </div>

        <section class="admin-panel">
            <div class="list-table-shell">
                <DataTable
                    :value="tags.data"
                    lazy
                    paginator
                    :rows="tags.per_page"
                    :total-records="tags.total"
                    :first="(tags.current_page - 1) * tags.per_page"
                    data-key="id"
                    @page="onPage"
                >
                    <template #header>
                        <div
                            class="flex flex-wrap items-center justify-between gap-3"
                        >
                            <IconField>
                                <InputIcon class="pi pi-search" />
                                <InputText
                                    v-model="search"
                                    placeholder="Search tags"
                                    size="small"
                                />
                            </IconField>
                            <TrashToggle v-model="trashed" />
                        </div>
                    </template>
                    <template #empty>
                        <EmptyState
                            v-if="filters.trashed"
                            icon="pi-trash"
                            title="Trash is empty"
                            text="Deleted tags wait here until you restore them."
                        />
                        <EmptyState
                            v-else
                            icon="pi-tags"
                            title="No tags match"
                            text="Tags group stories about the same topic (for example “Budget 2027”). They are usually added while writing a story."
                        />
                    </template>

                    <Column
                        v-for="locale in locales"
                        :key="locale"
                        :header="localeNames[locale] ?? locale"
                    >
                        <template #body="{ data }">
                            <div :lang="locale" class="font-medium">
                                {{ data.translations[locale]?.name ?? '—' }}
                            </div>
                            <div
                                v-if="data.translations[locale]?.slug"
                                class="text-xs text-muted-foreground"
                            >
                                /{{ data.translations[locale].slug }}
                            </div>
                        </template>
                    </Column>
                    <Column
                        field="articles_count"
                        header="Articles"
                        class="w-24"
                    />
                    <Column class="w-28">
                        <template #header
                            ><span class="sr-only">Actions</span></template
                        >
                        <template #body="{ data }">
                            <div
                                v-if="filters.trashed"
                                class="flex justify-end gap-1"
                            >
                                <Button
                                    v-if="hasPermission('tag_delete')"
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
                            </div>
                            <div v-else class="flex justify-end gap-1">
                                <Button
                                    v-if="hasPermission('tag_update')"
                                    icon="pi pi-pencil"
                                    size="small"
                                    text
                                    rounded
                                    aria-label="Edit"
                                    @click="open(data)"
                                />
                                <Button
                                    v-if="hasPermission('tag_delete')"
                                    icon="pi pi-trash"
                                    size="small"
                                    severity="danger"
                                    text
                                    rounded
                                    aria-label="Delete"
                                    @click="remove(data)"
                                />
                            </div>
                        </template>
                    </Column>
                </DataTable>
            </div>
        </section>

        <Dialog
            v-model:visible="dialogOpen"
            :header="editing ? 'Edit tag' : 'New tag'"
            modal
            :style="{ width: '32rem' }"
        >
            <form class="space-y-4" @submit.prevent="save">
                <div
                    v-for="locale in locales"
                    :key="locale"
                    class="grid gap-3 sm:grid-cols-2"
                >
                    <FormField
                        :label="`Name (${localeNames[locale] ?? locale})`"
                        :input-id="`tag-name-${locale}`"
                        :error="error(`translations.${locale}.name`)"
                    >
                        <InputText
                            :id="`tag-name-${locale}`"
                            v-model="form.translations[locale].name"
                            class="w-full"
                            :lang="locale"
                        />
                    </FormField>
                    <FormField
                        label="Web address (slug)"
                        help="The last part of the page address, e.g. heavy-rain-in-dhaka. Leave empty to make it from the title. If you change it later, old links forward to the new address."
                        :input-id="`tag-slug-${locale}`"
                        :error="error(`translations.${locale}.slug`)"
                    >
                        <InputText
                            :id="`tag-slug-${locale}`"
                            v-model="form.translations[locale].slug"
                            class="w-full"
                            placeholder="automatic"
                            :lang="locale"
                        />
                        <SlugChangeNote
                            :original="editing?.translations[locale]?.slug"
                            :current="form.translations[locale].slug"
                        />
                    </FormField>
                </div>
                <div class="flex justify-end gap-2">
                    <Button
                        type="button"
                        label="Cancel"
                        severity="secondary"
                        text
                        @click="dialogOpen = false"
                    />
                    <Button
                        type="submit"
                        label="Save"
                        icon="pi pi-check"
                        :loading="form.processing"
                    />
                </div>
            </form>
        </Dialog>
    </div>
</template>
