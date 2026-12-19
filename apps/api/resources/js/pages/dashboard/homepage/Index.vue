<script setup lang="ts">
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import Button from 'primevue/button';
import Column from 'primevue/column';
import DataTable from 'primevue/datatable';
import type { DataTableRowReorderEvent } from 'primevue/datatable';
import Dialog from 'primevue/dialog';
import InputNumber from 'primevue/inputnumber';
import InputText from 'primevue/inputtext';
import Message from 'primevue/message';
import Select from 'primevue/select';
import SelectButton from 'primevue/selectbutton';
import Tag from 'primevue/tag';
import ToggleSwitch from 'primevue/toggleswitch';
import { useConfirm } from 'primevue/useconfirm';
import { computed, ref, watch } from 'vue';
import FormField from '@/components/content/FormField.vue';
import Heading from '@/components/Heading.vue';
import { hasPermission } from '@/lib/authorization';
import { dashboard } from '@/routes';
import { index } from '@/routes/homepage';
import sections from '@/routes/homepage/sections';
import type { Option } from '@/types/content';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Homepage', href: index() },
        ],
    },
});

type Section = {
    id: number;
    type: string;
    type_label: string;
    title: Record<string, string | null>;
    category_id: number | null;
    category: string | null;
    limit: number;
    layout: string;
    is_active: boolean;
};

const props = defineProps<{
    sections: Section[];
    types: Option<string>[];
    layouts: Option<string>[];
    categories: Option[];
}>();

const page = usePage();
const confirm = useConfirm();
const locales = computed(() => page.props.content.locales);
const localeNames = computed(() => page.props.content.localeNames);
const canEdit = computed(() => hasPermission('homepage_section_update'));

const rows = ref<Section[]>([...props.sections]);
watch(
    () => props.sections,
    (value) => (rows.value = [...value]),
);

const dialogOpen = ref(false);
const editing = ref<Section | null>(null);

function blank() {
    return {
        type: 'category',
        category_id: null as number | null,
        title: Object.fromEntries(
            locales.value.map((l) => [l, null as string | null]),
        ),
        limit: 6,
        layout: 'grid',
        is_active: true,
    };
}

const form = useForm(blank());

function openCreate(): void {
    editing.value = null;
    form.defaults(blank());
    form.reset();
    form.clearErrors();
    dialogOpen.value = true;
}

function openEdit(section: Section): void {
    editing.value = section;
    form.defaults({
        type: section.type,
        category_id: section.category_id,
        title: { ...section.title },
        limit: section.limit,
        layout: section.layout,
        is_active: section.is_active,
    });
    form.reset();
    form.clearErrors();
    dialogOpen.value = true;
}

function save(): void {
    const options = {
        preserveScroll: true,
        onSuccess: () => (dialogOpen.value = false),
    };

    if (editing.value) {
        form.put(sections.update(editing.value.id).url, options);
    } else {
        form.post(sections.store().url, options);
    }
}

function toggle(section: Section, isActive: boolean): void {
    router.put(
        sections.update(section.id).url,
        {
            type: section.type,
            category_id: section.category_id,
            title: section.title,
            limit: section.limit,
            layout: section.layout,
            is_active: isActive,
        },
        { preserveScroll: true },
    );
}

function onReorder(event: DataTableRowReorderEvent): void {
    rows.value = event.value as Section[];
    router.post(
        sections.reorder().url,
        { ids: rows.value.map((s) => s.id) },
        { preserveScroll: true },
    );
}

function remove(section: Section): void {
    confirm.require({
        header: 'Remove section',
        message: `Remove "${heading(section)}" from the homepage?`,
        icon: 'pi pi-exclamation-triangle',
        acceptProps: { label: 'Remove', severity: 'danger' },
        rejectProps: { label: 'Cancel', severity: 'secondary', text: true },
        accept: () =>
            router.delete(sections.destroy(section.id).url, {
                preserveScroll: true,
            }),
    });
}

function heading(section: Section): string {
    return (
        Object.values(section.title).find(Boolean) ??
        section.category ??
        section.type_label
    );
}

function error(key: string): string | undefined {
    return (form.errors as Record<string, string | undefined>)[key];
}
</script>

<template>
    <Head title="Homepage" />

    <div class="flex flex-1 flex-col gap-4 p-4 md:p-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <Heading
                title="Homepage sections"
                description="Rows shown below the lead story, in this order. Drag to reorder."
            />
            <Button
                v-if="canEdit"
                label="Add section"
                icon="pi pi-plus"
                size="small"
                @click="openCreate"
            />
        </div>

        <Message severity="info" size="small" variant="simple">
            The lead story, breaking strip and latest/most-read lists are
            automatic and always shown first.
        </Message>

        <section class="admin-panel">
            <div class="list-table-shell">
                <DataTable
                    :value="rows"
                    data-key="id"
                    :reorderable-rows="canEdit"
                    @row-reorder="onReorder"
                >
                    <template #empty>
                        No sections yet — the homepage shows only the automatic
                        blocks.
                    </template>
                    <Column
                        v-if="canEdit"
                        row-reorder
                        header-style="width: 3rem"
                    >
                        <template #header
                            ><span class="sr-only">Reorder</span></template
                        >
                    </Column>
                    <Column header="Section">
                        <template #body="{ data }">
                            <div class="font-medium">{{ heading(data) }}</div>
                            <div class="text-xs text-muted-foreground">
                                {{ data.type_label }}
                                <template v-if="data.category">
                                    · {{ data.category }}</template
                                >
                            </div>
                        </template>
                    </Column>
                    <Column header="Shows" class="w-32">
                        <template #body="{ data }">
                            <span class="text-xs"
                                >{{ data.limit }} · {{ data.layout }}</span
                            >
                        </template>
                    </Column>
                    <Column header="Visible" class="w-28">
                        <template #body="{ data }">
                            <ToggleSwitch
                                v-if="canEdit"
                                :model-value="data.is_active"
                                :aria-label="`Show ${heading(data)}`"
                                @update:model-value="toggle(data, $event)"
                            />
                            <Tag
                                v-else
                                :value="data.is_active ? 'Visible' : 'Hidden'"
                                :severity="
                                    data.is_active ? 'success' : 'secondary'
                                "
                            />
                        </template>
                    </Column>
                    <Column v-if="canEdit" class="w-28">
                        <template #header
                            ><span class="sr-only">Actions</span></template
                        >
                        <template #body="{ data }">
                            <div class="flex justify-end gap-1">
                                <Button
                                    icon="pi pi-pencil"
                                    size="small"
                                    text
                                    rounded
                                    :aria-label="`Edit ${heading(data)}`"
                                    @click="openEdit(data)"
                                />
                                <Button
                                    icon="pi pi-trash"
                                    size="small"
                                    severity="danger"
                                    text
                                    rounded
                                    :aria-label="`Remove ${heading(data)}`"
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
            :header="editing ? 'Edit section' : 'Add section'"
            modal
            :style="{ width: '34rem' }"
            :breakpoints="{ '640px': '95vw' }"
        >
            <form id="section-form" class="space-y-4" @submit.prevent="save">
                <FormField
                    label="Type"
                    input-id="type"
                    :error="form.errors.type"
                >
                    <Select
                        v-model="form.type"
                        input-id="type"
                        :options="types"
                        option-label="label"
                        option-value="value"
                        class="w-full"
                    />
                </FormField>
                <FormField
                    v-if="form.type === 'category'"
                    label="Category"
                    input-id="category_id"
                    :error="form.errors.category_id"
                >
                    <Select
                        v-model="form.category_id"
                        input-id="category_id"
                        :options="categories"
                        option-label="label"
                        option-value="value"
                        placeholder="Choose category"
                        filter
                        class="w-full"
                        :invalid="!!form.errors.category_id"
                    />
                </FormField>
                <FormField
                    v-for="locale in locales"
                    :key="locale"
                    :label="`Heading (${localeNames[locale] ?? locale})`"
                    :input-id="`title-${locale}`"
                    :error="error(`title.${locale}`)"
                    hint="Optional — defaults to the category or type name."
                >
                    <InputText
                        :id="`title-${locale}`"
                        v-model="form.title[locale]"
                        class="w-full"
                        :lang="locale"
                    />
                </FormField>
                <div class="grid grid-cols-2 gap-4">
                    <FormField
                        label="Items"
                        input-id="limit"
                        :error="form.errors.limit"
                    >
                        <InputNumber
                            v-model="form.limit"
                            input-id="limit"
                            :min="1"
                            :max="20"
                            show-buttons
                            fluid
                        />
                    </FormField>
                    <FormField label="Layout" :error="form.errors.layout">
                        <SelectButton
                            v-model="form.layout"
                            :options="layouts"
                            option-label="label"
                            option-value="value"
                            :allow-empty="false"
                        />
                    </FormField>
                </div>
                <label class="flex items-center gap-3 text-sm">
                    <ToggleSwitch v-model="form.is_active" />
                    Visible on the homepage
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
                    form="section-form"
                    :label="editing ? 'Save' : 'Add'"
                    icon="pi pi-check"
                    :loading="form.processing"
                />
            </template>
        </Dialog>
    </div>
</template>
