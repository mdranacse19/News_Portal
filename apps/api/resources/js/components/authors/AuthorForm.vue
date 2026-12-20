<script setup lang="ts">
import { useFormGuard } from '@/composables/useUnsavedChanges';
import { Link, useForm } from '@inertiajs/vue3';
import Button from 'primevue/button';
import InputText from 'primevue/inputtext';
import Select from 'primevue/select';
import Textarea from 'primevue/textarea';
import ToggleSwitch from 'primevue/toggleswitch';
import FormField from '@/components/content/FormField.vue';
import LocaleTabs from '@/components/content/LocaleTabs.vue';
import MediaField from '@/components/media/MediaField.vue';
import { useContentLanguages } from '@/composables/useContentLanguages';
import { index as authorsIndex } from '@/routes/authors';
import type { MediaItem, Option, Translations } from '@/types/content';
import { clone } from '@/lib/utils';
import SlugChangeNote from '@/components/content/SlugChangeNote.vue';

export type AuthorFields = 'name' | 'slug' | 'designation' | 'bio';

export type AuthorFormValues = {
    user_id: number | null;
    photo_media_id: number | null;
    email: string | null;
    is_active: boolean;
    social: Record<string, string | null>;
    translations: Translations<AuthorFields>;
};

const props = defineProps<{
    action: { url: string; method: 'post' | 'put' };
    users: Option[];
    networks: string[];
    initial: AuthorFormValues;
    photo?: MediaItem | null;
    submitLabel: string;
}>();

// Kept in script: a literal URL in a template attribute breaks vue-tsc's code generation.
const urlPlaceholder = 'https://';
const { names: localeNames } = useContentLanguages();

const networkLabels: Record<string, string> = {
    facebook: 'Facebook',
    x: 'X (Twitter)',
    youtube: 'YouTube',
    linkedin: 'LinkedIn',
    website: 'Website',
};

const form = useForm<AuthorFormValues & { photo: MediaItem | null }>({
    ...clone(props.initial),
    social: Object.fromEntries(
        props.networks.map((n) => [n, props.initial.social[n] ?? null]),
    ),
    photo: props.photo ?? null,
});

function submit(): void {
    form.transform(({ photo: _photo, ...data }) => data).submit(
        props.action.method,
        props.action.url,
        { preserveScroll: true },
    );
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
                    ><i class="pi pi-id-card"
                /></span>
                <div>
                    <h2>Byline and biography</h2>
                    <p>Shown under articles and on the author page.</p>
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
                                label="Designation"
                                :input-id="`designation-${locale}`"
                                :error="
                                    error(`translations.${locale}.designation`)
                                "
                            >
                                <InputText
                                    :id="`designation-${locale}`"
                                    v-model="
                                        form.translations[locale].designation
                                    "
                                    class="w-full"
                                    :placeholder="`Designation in ${localeNames[locale] ?? locale}`"
                                    :lang="locale"
                                />
                            </FormField>
                            <FormField
                                class="md:col-span-2"
                                label="Biography"
                                :input-id="`bio-${locale}`"
                                :error="error(`translations.${locale}.bio`)"
                            >
                                <Textarea
                                    :id="`bio-${locale}`"
                                    v-model="form.translations[locale].bio"
                                    rows="4"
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
                        ><i class="pi pi-user"
                    /></span>
                    <div>
                        <h2>Profile</h2>
                        <p>Photo, contact and staff account.</p>
                    </div>
                </header>
                <div class="admin-panel__body space-y-4">
                    <FormField
                        label="Photo"
                        :error="form.errors.photo_media_id"
                    >
                        <MediaField
                            v-model="form.photo_media_id"
                            v-model:media="form.photo"
                            label="Choose photo"
                        />
                    </FormField>
                    <FormField
                        label="Email"
                        input-id="email"
                        :error="form.errors.email"
                    >
                        <InputText
                            id="email"
                            v-model="form.email"
                            type="email"
                            class="w-full"
                        />
                    </FormField>
                    <FormField
                        label="Staff account"
                        input-id="user_id"
                        :error="form.errors.user_id"
                        hint="Their new articles use this byline by default."
                    >
                        <Select
                            v-model="form.user_id"
                            input-id="user_id"
                            :options="users"
                            option-label="label"
                            option-value="value"
                            placeholder="Not linked"
                            show-clear
                            filter
                            class="w-full"
                        />
                    </FormField>
                    <label class="flex items-center gap-3 text-sm">
                        <ToggleSwitch v-model="form.is_active" />
                        Active — can be chosen as a byline
                    </label>
                </div>
            </section>

            <section class="admin-panel">
                <header class="admin-panel__head">
                    <span class="admin-panel__badge"
                        ><i class="pi pi-share-alt"
                    /></span>
                    <div>
                        <h2>Social profiles</h2>
                        <p>Full links, e.g. https://x.com/name</p>
                    </div>
                </header>
                <div class="admin-panel__body space-y-3">
                    <FormField
                        v-for="network in networks"
                        :key="network"
                        :label="networkLabels[network] ?? network"
                        :input-id="`social-${network}`"
                        :error="error(`social.${network}`)"
                    >
                        <InputText
                            :id="`social-${network}`"
                            v-model="form.social[network]"
                            type="url"
                            class="w-full"
                            :placeholder="urlPlaceholder"
                        />
                    </FormField>
                </div>
                <footer class="admin-panel__footer">
                    <Link :href="authorsIndex()">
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
        </div>
    </form>
</template>
