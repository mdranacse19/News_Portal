<script setup lang="ts">
import { useFormGuard } from '@/composables/useUnsavedChanges';
import { Link, useForm } from '@inertiajs/vue3';
import Button from 'primevue/button';
import InputNumber from 'primevue/inputnumber';
import InputText from 'primevue/inputtext';
import Select from 'primevue/select';
import Textarea from 'primevue/textarea';
import ToggleSwitch from 'primevue/toggleswitch';
import FormField from '@/components/content/FormField.vue';
import LocaleTabs from '@/components/content/LocaleTabs.vue';
import { index as categoriesIndex } from '@/routes/categories';
import type { Option, Translations } from '@/types/content';
import { clone } from '@/lib/utils';
import SlugChangeNote from '@/components/content/SlugChangeNote.vue';

export type CategoryFields =
    | 'name'
    | 'slug'
    | 'description'
    | 'seo_title'
    | 'seo_description';

export type CategoryFormValues = {
    parent_id: number | null;
    sort_order: number;
    is_active: boolean;
    show_in_menu: boolean;
    color: string | null;
    translations: Translations<CategoryFields>;
};

const props = defineProps<{
    action: { url: string; method: 'post' | 'put' };
    parents: Option[];
    initial: CategoryFormValues;
    submitLabel: string;
}>();

const form = useForm<CategoryFormValues>(clone(props.initial));

function submit(): void {
    form.submit(props.action.method, props.action.url, {
        preserveScroll: true,
    });
}

function error(key: string): string | undefined {
    return (form.errors as Record<string, string | undefined>)[key];
}

useFormGuard(form);
</script>

<template>
    <form class="grid gap-4 lg:grid-cols-3" @submit.prevent="submit">
        <section class="admin-panel lg:col-span-2">
            <header class="admin-panel__head">
                <span class="admin-panel__badge"
                    ><i class="pi pi-language"
                /></span>
                <div>
                    <h2>Name and SEO</h2>
                    <p>
                        Fill at least one language. The slug is created from the
                        name if left empty.
                    </p>
                </div>
            </header>
            <div class="admin-panel__body">
                <LocaleTabs
                    :errors="form.errors"
                    :filled="(locale) => !!form.translations[locale]?.name"
                >
                    <template #default="{ locale }">
                        <div class="grid gap-4 md:grid-cols-2">
                            <FormField
                                label="Name"
                                :input-id="`name-${locale}`"
                                :error="error(`translations.${locale}.name`)"
                            >
                                <InputText
                                    :id="`name-${locale}`"
                                    v-model="form.translations[locale].name"
                                    class="w-full"
                                    :lang="locale"
                                    :invalid="
                                        !!error(`translations.${locale}.name`)
                                    "
                                />
                            </FormField>
                            <FormField
                                label="Web address (slug)"
                                help="The last part of the page address, e.g. heavy-rain-in-dhaka. Leave empty to make it from the title. If you change it later, old links forward to the new address."
                                :input-id="`slug-${locale}`"
                                :error="error(`translations.${locale}.slug`)"
                                hint="Used in the URL, e.g. /bn/category/রাজনীতি"
                            >
                                <InputText
                                    :id="`slug-${locale}`"
                                    v-model="form.translations[locale].slug"
                                    class="w-full"
                                    :lang="locale"
                                />
                                <SlugChangeNote
                                    :original="
                                        props.initial.translations[locale]?.slug
                                    "
                                    :current="form.translations[locale].slug"
                                />
                            </FormField>
                            <FormField
                                class="md:col-span-2"
                                label="Description"
                                :input-id="`description-${locale}`"
                                :error="
                                    error(`translations.${locale}.description`)
                                "
                            >
                                <Textarea
                                    :id="`description-${locale}`"
                                    v-model="
                                        form.translations[locale].description
                                    "
                                    rows="3"
                                    class="w-full"
                                    :lang="locale"
                                />
                            </FormField>
                            <FormField
                                label="SEO title"
                                help="The title Google shows for this category page. Leave empty to use the category name."
                                :input-id="`seo-title-${locale}`"
                                :error="
                                    error(`translations.${locale}.seo_title`)
                                "
                                hint="Up to 70 characters."
                            >
                                <InputText
                                    :id="`seo-title-${locale}`"
                                    v-model="
                                        form.translations[locale].seo_title
                                    "
                                    class="w-full"
                                    maxlength="70"
                                    :lang="locale"
                                />
                            </FormField>
                            <FormField
                                label="SEO description"
                                help="The short summary under the link in Google. Leave empty to use the category description."
                                :input-id="`seo-description-${locale}`"
                                :error="
                                    error(
                                        `translations.${locale}.seo_description`,
                                    )
                                "
                                hint="Up to 170 characters."
                            >
                                <InputText
                                    :id="`seo-description-${locale}`"
                                    v-model="
                                        form.translations[locale]
                                            .seo_description
                                    "
                                    class="w-full"
                                    maxlength="170"
                                    :lang="locale"
                                />
                            </FormField>
                        </div>
                    </template>
                </LocaleTabs>
            </div>
        </section>

        <section class="admin-panel self-start">
            <header class="admin-panel__head">
                <span class="admin-panel__badge"
                    ><i class="pi pi-sliders-h"
                /></span>
                <div>
                    <h2>Placement</h2>
                    <p>Where it appears on the site.</p>
                </div>
            </header>
            <div class="admin-panel__body space-y-4">
                <FormField
                    label="Parent category"
                    input-id="parent_id"
                    :error="form.errors.parent_id"
                >
                    <Select
                        v-model="form.parent_id"
                        input-id="parent_id"
                        :options="parents"
                        option-label="label"
                        option-value="value"
                        placeholder="None (top level)"
                        show-clear
                        filter
                        class="w-full"
                        :invalid="!!form.errors.parent_id"
                    />
                </FormField>
                <FormField
                    label="Menu order"
                    input-id="sort_order"
                    :error="form.errors.sort_order"
                >
                    <InputNumber
                        v-model="form.sort_order"
                        input-id="sort_order"
                        :min="0"
                        show-buttons
                        fluid
                    />
                </FormField>
                <FormField
                    label="Accent colour"
                    input-id="color"
                    :error="form.errors.color"
                >
                    <div class="flex items-center gap-2">
                        <input
                            id="color"
                            type="color"
                            class="h-9 w-12 cursor-pointer rounded border border-border bg-transparent"
                            :value="form.color ?? '#b80000'"
                            @input="
                                form.color = (
                                    $event.target as HTMLInputElement
                                ).value
                            "
                        />
                        <InputText
                            v-model="form.color"
                            class="w-32"
                            placeholder="#b80000"
                        />
                        <Button
                            v-if="form.color"
                            type="button"
                            icon="pi pi-times"
                            size="small"
                            text
                            rounded
                            aria-label="Clear colour"
                            @click="form.color = null"
                        />
                    </div>
                </FormField>
                <label class="flex items-center gap-3 text-sm">
                    <ToggleSwitch v-model="form.is_active" />
                    Active — inactive categories are hidden from the site.
                </label>
                <label class="flex items-center gap-3 text-sm">
                    <ToggleSwitch v-model="form.show_in_menu" />
                    Show in the main menu
                </label>
            </div>
            <footer class="admin-panel__footer">
                <Link :href="categoriesIndex()">
                    <Button
                        type="button"
                        label="Cancel"
                        severity="secondary"
                        text
                    />
                </Link>
                <Button
                    type="submit"
                    :label="submitLabel"
                    icon="pi pi-check"
                    :loading="form.processing"
                />
            </footer>
        </section>
    </form>
</template>
