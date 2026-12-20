<script setup lang="ts">
import { useFormGuard } from '@/composables/useUnsavedChanges';
import { Link, useForm } from '@inertiajs/vue3';
import Button from 'primevue/button';
import InputNumber from 'primevue/inputnumber';
import InputText from 'primevue/inputtext';
import Textarea from 'primevue/textarea';
import ToggleSwitch from 'primevue/toggleswitch';
import FormField from '@/components/content/FormField.vue';
import LocaleTabs from '@/components/content/LocaleTabs.vue';
import RichEditor from '@/components/content/RichEditor.vue';
import { index as pagesIndex } from '@/routes/pages';
import type { Translations } from '@/types/content';
import { clone } from '@/lib/utils';
import SlugChangeNote from '@/components/content/SlugChangeNote.vue';

export type PageFields = 'title' | 'slug' | 'body' | 'seo_description';

export type PageFormValues = {
    is_active: boolean;
    show_in_footer: boolean;
    sort_order: number;
    translations: Translations<PageFields>;
};

const props = defineProps<{
    action: { url: string; method: 'post' | 'put' };
    initial: PageFormValues;
    submitLabel: string;
}>();

const form = useForm<PageFormValues>(clone(props.initial));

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
                <span class="admin-panel__badge"><i class="pi pi-file" /></span>
                <div>
                    <h2>Page text</h2>
                    <p>
                        Write each language you publish in. A language without a
                        title is left out.
                    </p>
                </div>
            </header>
            <div class="admin-panel__body">
                <LocaleTabs
                    :errors="form.errors"
                    :filled="(locale) => !!form.translations[locale]?.title"
                >
                    <template #default="{ locale }">
                        <div class="grid gap-4 md:grid-cols-2">
                            <FormField
                                label="Title"
                                :input-id="`title-${locale}`"
                                :error="error(`translations.${locale}.title`)"
                            >
                                <InputText
                                    :id="`title-${locale}`"
                                    v-model="form.translations[locale].title"
                                    class="w-full"
                                    :lang="locale"
                                    :invalid="
                                        !!error(`translations.${locale}.title`)
                                    "
                                />
                            </FormField>
                            <FormField
                                label="Web address (slug)"
                                help="The last part of the page address, e.g. privacy gives /page/privacy. Leave empty to make it from the title. If you change it later, old links forward to the new address."
                                :input-id="`slug-${locale}`"
                                :error="error(`translations.${locale}.slug`)"
                            >
                                <InputText
                                    :id="`slug-${locale}`"
                                    v-model="form.translations[locale].slug"
                                    class="w-full"
                                    placeholder="automatic"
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
                                label="Text"
                                :input-id="`body-${locale}`"
                                :error="error(`translations.${locale}.body`)"
                            >
                                <RichEditor
                                    :id="`body-${locale}`"
                                    v-model="form.translations[locale].body"
                                    :invalid="
                                        !!error(`translations.${locale}.body`)
                                    "
                                />
                            </FormField>
                            <FormField
                                class="md:col-span-2"
                                label="Search summary"
                                help="The short text under the link in Google. Leave empty to use the start of the page."
                                :input-id="`seo-${locale}`"
                                :error="
                                    error(
                                        `translations.${locale}.seo_description`,
                                    )
                                "
                            >
                                <Textarea
                                    :id="`seo-${locale}`"
                                    v-model="
                                        form.translations[locale]
                                            .seo_description
                                    "
                                    rows="2"
                                    class="w-full"
                                    :lang="locale"
                                />
                            </FormField>
                        </div>
                    </template>
                </LocaleTabs>
            </div>
        </section>

        <div class="space-y-4">
            <section class="admin-panel">
                <header class="admin-panel__head">
                    <span class="admin-panel__badge"
                        ><i class="pi pi-eye"
                    /></span>
                    <div>
                        <h2>Visibility</h2>
                        <p>
                            Whether readers can open it, and where it is linked.
                        </p>
                    </div>
                </header>
                <div class="admin-panel__body space-y-4">
                    <label class="flex items-center gap-3 text-sm">
                        <ToggleSwitch v-model="form.is_active" />
                        Published (readers can open it)
                    </label>
                    <label class="flex items-center gap-3 text-sm">
                        <ToggleSwitch v-model="form.show_in_footer" />
                        Link it in the footer
                    </label>
                    <FormField
                        label="Footer order (lower first)"
                        input-id="sort_order"
                        :error="form.errors.sort_order"
                    >
                        <InputNumber
                            v-model="form.sort_order"
                            input-id="sort_order"
                            :min="0"
                            :max="9999"
                            fluid
                        />
                    </FormField>
                </div>
            </section>

            <div class="flex items-center gap-3">
                <Button
                    type="submit"
                    :label="submitLabel"
                    icon="pi pi-check"
                    :loading="form.processing"
                />
                <Link :href="pagesIndex()">
                    <Button
                        type="button"
                        label="Back"
                        severity="secondary"
                        text
                    />
                </Link>
            </div>
        </div>
    </form>
</template>
