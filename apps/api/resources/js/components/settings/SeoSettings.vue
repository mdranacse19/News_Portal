<script setup lang="ts">
import { useFormGuard } from '@/composables/useUnsavedChanges';
import { Link, useForm, usePage } from '@inertiajs/vue3';
import InputText from 'primevue/inputtext';
import Textarea from 'primevue/textarea';
import { computed } from 'vue';
import FormField from '@/components/content/FormField.vue';
import MediaField from '@/components/media/MediaField.vue';
import SettingsPanel from '@/components/settings/SettingsPanel.vue';
import { clone } from '@/lib/utils';
import { index as appearance } from '@/routes/appearance';
import { update } from '@/routes/site-settings';
import type { SeoLocaleValues } from '@/types/settings';

const props = defineProps<{
    initial: Record<string, SeoLocaleValues>;
    editable: boolean;
}>();

const page = usePage();
const locales = computed(() => page.props.content.locales);
const localeNames = computed(() => page.props.content.localeNames);

const form = useForm(clone(props.initial));

function error(key: string): string | undefined {
    return (form.errors as Record<string, string | undefined>)[key];
}

function submit(): void {
    form.transform((data) =>
        Object.fromEntries(
            Object.entries(data).map(
                ([locale, { og_image: _image, ...row }]) => [locale, row],
            ),
        ),
    ).put(update('seo').url, { preserveScroll: true });
}

useFormGuard(form);
</script>

<template>
    <SettingsPanel
        title="Search and sharing"
        description="What Google and social media show when a page has no title, description or picture of its own."
        icon="pi pi-search"
        :editable="editable"
        :processing="form.processing"
        @submit="submit"
    >
        <section
            v-for="locale in locales"
            :key="locale"
            class="space-y-4 rounded-lg border border-border p-4"
            :lang="locale"
        >
            <h3 class="text-sm font-semibold">
                {{ localeNames[locale] ?? locale }}
            </h3>
            <div class="grid gap-4 md:grid-cols-3">
                <p class="text-sm text-muted-foreground md:col-span-2">
                    The site name shown in search results and page titles comes
                    from
                    <Link
                        :href="appearance()"
                        class="font-medium text-primary underline-offset-4 hover:underline"
                        >Appearance Studio → Brand and colours</Link
                    >, so it only needs to be typed once.
                </p>
                <FormField
                    label="Title separator"
                    :input-id="`title_separator-${locale}`"
                    :error="error(`${locale}.title_separator`)"
                    hint="Spaced automatically, e.g. Story | Site"
                >
                    <InputText
                        :id="`title_separator-${locale}`"
                        v-model="form[locale].title_separator"
                        class="w-full"
                    />
                </FormField>
            </div>
            <FormField
                label="Homepage title"
                :input-id="`default_title-${locale}`"
                :error="error(`${locale}.default_title`)"
            >
                <InputText
                    :id="`default_title-${locale}`"
                    v-model="form[locale].default_title"
                    class="w-full"
                />
            </FormField>
            <FormField
                label="Default description"
                :input-id="`default_description-${locale}`"
                :error="error(`${locale}.default_description`)"
                :hint="`${(form[locale].default_description ?? '').length}/160 recommended`"
            >
                <Textarea
                    :id="`default_description-${locale}`"
                    v-model="form[locale].default_description"
                    rows="2"
                    class="w-full"
                />
            </FormField>
            <div class="grid gap-4 md:grid-cols-2">
                <FormField
                    label="Default share image"
                    :error="error(`${locale}.og_image_id`)"
                    hint="1200 × 630 works best."
                >
                    <MediaField
                        v-model="form[locale].og_image_id"
                        v-model:media="form[locale].og_image"
                        label="Choose image"
                    />
                </FormField>
                <FormField
                    label="X (Twitter) handle"
                    :input-id="`twitter_handle-${locale}`"
                    :error="error(`${locale}.twitter_handle`)"
                >
                    <InputText
                        :id="`twitter_handle-${locale}`"
                        v-model="form[locale].twitter_handle"
                        class="w-full"
                        placeholder="@"
                    />
                </FormField>
            </div>
        </section>
    </SettingsPanel>
</template>
