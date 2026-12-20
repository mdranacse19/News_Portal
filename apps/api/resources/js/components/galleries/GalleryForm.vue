<script setup lang="ts">
import { useFormGuard } from '@/composables/useUnsavedChanges';
import {
    fromPickerDate,
    newsroomTimeZoneLabel,
    toPickerDate,
} from '@/lib/datetime';
import { Link, useForm, usePage } from '@inertiajs/vue3';
import Button from 'primevue/button';
import DatePicker from 'primevue/datepicker';
import InputText from 'primevue/inputtext';
import Message from 'primevue/message';
import SelectButton from 'primevue/selectbutton';
import Textarea from 'primevue/textarea';
import ToggleSwitch from 'primevue/toggleswitch';
import { computed, ref } from 'vue';
import FormField from '@/components/content/FormField.vue';
import LocaleTabs from '@/components/content/LocaleTabs.vue';
import MediaField from '@/components/media/MediaField.vue';
import MediaPicker from '@/components/media/MediaPicker.vue';
import { clone } from '@/lib/utils';
import { index as galleriesIndex } from '@/routes/galleries';
import type { MediaItem, Translations } from '@/types/content';
import SlugChangeNote from '@/components/content/SlugChangeNote.vue';

export type GalleryType = 'photo' | 'video';

export type GalleryItemValues = {
    media_file_id: number | null;
    media: MediaItem | null;
    video_url: string | null;
    caption: Record<string, string | null>;
};

export type GalleryFormValues = {
    type: GalleryType;
    cover_media_id: number | null;
    cover: MediaItem | null;
    status: 'draft' | 'published';
    published_at: string | null;
    is_featured: boolean;
    translations: Translations<'title' | 'slug' | 'description'>;
    items: GalleryItemValues[];
};

const props = defineProps<{
    action: { url: string; method: 'post' | 'put' };
    initial: GalleryFormValues;
    submitLabel: string;
}>();

const page = usePage();
const locales = computed(() => page.props.content.locales);
const localeNames = computed(() => page.props.content.localeNames);
const videoPlaceholder = 'https://www.youtube.com/watch?v=…';

const statuses = [
    { value: 'draft', label: 'Draft' },
    { value: 'published', label: 'Published' },
];

const initial = clone(props.initial);
const form = useForm({
    ...initial,
    published_at: toPickerDate(initial.published_at),
});

const isPhoto = computed(() => form.type === 'photo');
const pickerOpen = ref(false);
const uploadChooser = ref<number | null>(null);

function emptyCaption(): Record<string, string | null> {
    return Object.fromEntries(locales.value.map((l) => [l, null]));
}

function addPhoto(media: MediaItem): void {
    form.items.push({
        media_file_id: media.id,
        media,
        video_url: null,
        caption: emptyCaption(),
    });
}

function addVideo(): void {
    form.items.push({
        media_file_id: null,
        media: null,
        video_url: null,
        caption: emptyCaption(),
    });
}

function move(index: number, offset: -1 | 1): void {
    const target = index + offset;

    if (target < 0 || target >= form.items.length) {
        return;
    }

    const [item] = form.items.splice(index, 1);
    form.items.splice(target, 0, item);
}

function removeItem(index: number): void {
    form.items.splice(index, 1);
}

function error(key: string): string | undefined {
    return (form.errors as Record<string, string | undefined>)[key];
}

function itemError(index: number): string | undefined {
    return error(`items.${index}`) ?? error(`items.${index}.video_url`);
}

function submit(): void {
    form.transform(({ cover: _cover, published_at, items, type, ...data }) => ({
        ...data,
        ...(props.action.method === 'post' ? { type } : {}),
        published_at: fromPickerDate(published_at),
        items: items.map(({ media: _media, ...item }) => item),
    })).submit(props.action.method, props.action.url, { preserveScroll: true });
}

useFormGuard(form);
</script>

<template>
    <form class="grid gap-4 lg:grid-cols-3" @submit.prevent="submit">
        <div class="space-y-4 lg:col-span-2">
            <section class="admin-panel">
                <header class="admin-panel__head">
                    <span class="admin-panel__badge"
                        ><i :class="isPhoto ? 'pi pi-images' : 'pi pi-video'"
                    /></span>
                    <div>
                        <h2>
                            {{ isPhoto ? 'Photo gallery' : 'Video gallery' }}
                        </h2>
                        <p>Title and introduction in each language.</p>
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
                                    :error="
                                        error(`translations.${locale}.title`)
                                    "
                                >
                                    <InputText
                                        :id="`title-${locale}`"
                                        v-model="
                                            form.translations[locale].title
                                        "
                                        class="w-full"
                                        :lang="locale"
                                        :invalid="
                                            !!error(
                                                `translations.${locale}.title`,
                                            )
                                        "
                                    />
                                </FormField>
                                <FormField
                                    label="Web address (slug)"
                                    help="The last part of the page address, e.g. heavy-rain-in-dhaka. Leave empty to make it from the title. If you change it later, old links forward to the new address."
                                    :input-id="`slug-${locale}`"
                                    :error="
                                        error(`translations.${locale}.slug`)
                                    "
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
                                            props.initial.translations[locale]
                                                ?.slug
                                        "
                                        :current="
                                            form.translations[locale].slug
                                        "
                                    />
                                </FormField>
                                <FormField
                                    class="md:col-span-2"
                                    label="Description"
                                    :input-id="`description-${locale}`"
                                    :error="
                                        error(
                                            `translations.${locale}.description`,
                                        )
                                    "
                                >
                                    <Textarea
                                        :id="`description-${locale}`"
                                        v-model="
                                            form.translations[locale]
                                                .description
                                        "
                                        rows="3"
                                        class="w-full"
                                        :lang="locale"
                                    />
                                </FormField>
                            </div>
                        </template>
                    </LocaleTabs>
                </div>
            </section>

            <section class="admin-panel">
                <header class="admin-panel__head">
                    <span class="admin-panel__badge"
                        ><i class="pi pi-list"
                    /></span>
                    <div>
                        <h2>{{ isPhoto ? 'Photos' : 'Videos' }}</h2>
                        <p>
                            {{ form.items.length }} item(s), shown in this
                            order.
                        </p>
                    </div>
                    <Button
                        v-if="isPhoto"
                        class="ml-auto"
                        label="Add photos"
                        icon="pi pi-plus"
                        size="small"
                        @click="pickerOpen = true"
                    />
                    <Button
                        v-else
                        class="ml-auto"
                        label="Add video"
                        icon="pi pi-plus"
                        size="small"
                        @click="addVideo"
                    />
                </header>
                <div class="admin-panel__body space-y-3">
                    <Message
                        v-if="error('items')"
                        severity="error"
                        size="small"
                        >{{ error('items') }}</Message
                    >
                    <p
                        v-if="!form.items.length"
                        class="py-6 text-center text-sm text-muted-foreground"
                    >
                        No {{ isPhoto ? 'photos' : 'videos' }} yet.
                    </p>
                    <article
                        v-for="(item, index) in form.items"
                        :key="index"
                        class="flex gap-3 rounded-lg border border-border p-3"
                        :class="{ 'border-destructive': itemError(index) }"
                        data-test="gallery-item"
                    >
                        <div class="w-28 shrink-0 space-y-2">
                            <img
                                v-if="item.media?.type === 'image'"
                                :src="item.media.thumb_url ?? item.media.url"
                                :alt="item.media.original_name"
                                class="aspect-video w-full rounded object-cover"
                            />
                            <div
                                v-else
                                class="flex aspect-video w-full items-center justify-center rounded bg-muted text-muted-foreground"
                            >
                                <i class="pi pi-video text-xl" />
                            </div>
                            <span class="block text-xs text-muted-foreground"
                                >#{{ index + 1 }}</span
                            >
                        </div>
                        <div class="min-w-0 flex-1 space-y-2">
                            <template v-if="!isPhoto">
                                <InputText
                                    v-model="item.video_url"
                                    type="url"
                                    size="small"
                                    class="w-full"
                                    :placeholder="videoPlaceholder"
                                    :aria-label="`Video ${index + 1} link`"
                                    :disabled="!!item.media_file_id"
                                />
                                <div v-if="!item.video_url" class="text-xs">
                                    <button
                                        v-if="
                                            uploadChooser !== index &&
                                            !item.media_file_id
                                        "
                                        type="button"
                                        class="text-primary underline"
                                        @click="uploadChooser = index"
                                    >
                                        …or use an uploaded video
                                    </button>
                                    <MediaField
                                        v-else
                                        v-model="item.media_file_id"
                                        v-model:media="item.media"
                                        type="video"
                                        label="Choose video"
                                    />
                                </div>
                            </template>
                            <InputText
                                v-for="locale in locales"
                                :key="locale"
                                v-model="item.caption[locale]"
                                size="small"
                                class="w-full"
                                :lang="locale"
                                :placeholder="`Caption (${localeNames[locale] ?? locale})`"
                                :aria-label="`Item ${index + 1} caption, ${localeNames[locale] ?? locale}`"
                            />
                            <small
                                v-if="itemError(index)"
                                class="block text-xs text-destructive"
                                >{{ itemError(index) }}</small
                            >
                        </div>
                        <div class="flex flex-col gap-1">
                            <Button
                                icon="pi pi-arrow-up"
                                size="small"
                                text
                                rounded
                                aria-label="Move up"
                                :disabled="index === 0"
                                @click="move(index, -1)"
                            />
                            <Button
                                icon="pi pi-arrow-down"
                                size="small"
                                text
                                rounded
                                aria-label="Move down"
                                :disabled="index === form.items.length - 1"
                                @click="move(index, 1)"
                            />
                            <Button
                                icon="pi pi-trash"
                                size="small"
                                severity="danger"
                                text
                                rounded
                                aria-label="Remove"
                                @click="removeItem(index)"
                            />
                        </div>
                    </article>
                </div>
            </section>
        </div>

        <section class="admin-panel self-start">
            <header class="admin-panel__head">
                <span class="admin-panel__badge"><i class="pi pi-send" /></span>
                <div>
                    <h2>Publishing</h2>
                    <p>Status, cover and featuring.</p>
                </div>
            </header>
            <div class="admin-panel__body space-y-4">
                <FormField label="Status" :error="form.errors.status">
                    <SelectButton
                        v-model="form.status"
                        :options="statuses"
                        option-label="label"
                        option-value="value"
                        :allow-empty="false"
                    />
                </FormField>
                <FormField
                    label="Publish date"
                    input-id="published_at"
                    :error="form.errors.published_at"
                    :hint="`${newsroomTimeZoneLabel()}. Defaults to now when published.`"
                >
                    <DatePicker
                        v-model="form.published_at"
                        input-id="published_at"
                        show-time
                        hour-format="24"
                        show-icon
                        show-button-bar
                        fluid
                    />
                </FormField>
                <FormField
                    label="Cover image"
                    :error="form.errors.cover_media_id"
                    :hint="
                        isPhoto
                            ? 'Leave empty to use the first photo.'
                            : 'Shown on gallery cards and when shared.'
                    "
                >
                    <MediaField
                        v-model="form.cover_media_id"
                        v-model:media="form.cover"
                        label="Choose cover"
                    />
                </FormField>
                <label class="flex items-center gap-3 text-sm">
                    <ToggleSwitch v-model="form.is_featured" />
                    Featured on the homepage
                </label>
            </div>
            <footer class="admin-panel__footer">
                <Link :href="galleriesIndex({ query: { type: form.type } })">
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

        <MediaPicker
            v-model:visible="pickerOpen"
            type="image"
            title="Add photos"
            stay-open
            @select="addPhoto"
        />
    </form>
</template>
