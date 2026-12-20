<script setup lang="ts">
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import Button from 'primevue/button';
import Dialog from 'primevue/dialog';
import IconField from 'primevue/iconfield';
import InputIcon from 'primevue/inputicon';
import InputText from 'primevue/inputtext';
import Message from 'primevue/message';
import Paginator from 'primevue/paginator';
import type { PageState } from 'primevue/paginator';
import SelectButton from 'primevue/selectbutton';
import { useConfirm } from 'primevue/useconfirm';
import { useToast } from '@/composables/useToast';
import { ref, watch } from 'vue';
import TrashToggle from '@/components/content/TrashToggle.vue';
import { formatDateTime } from '@/lib/datetime';
import FormField from '@/components/content/FormField.vue';
import Heading from '@/components/Heading.vue';
import { useTableQuery } from '@/composables/useTableQuery';
import { hasPermission } from '@/lib/authorization';
import { errorMessage, formatBytes, getJson, postJson } from '@/lib/http';
import { dashboard } from '@/routes';
import {
    destroy,
    forceDestroy,
    index,
    restore,
    store,
    update,
    usage,
} from '@/routes/media';
import type { MediaItem } from '@/types/content';
import type { Paginated } from '@/types/pagination';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Media Library', href: index() },
        ],
    },
});

type LibraryItem = MediaItem & { deleted_at?: string | null };

const props = defineProps<{
    media: Paginated<LibraryItem>;
    filters: {
        search: string | null;
        type: MediaItem['type'] | null;
        trashed: boolean;
    };
    limits: { image_kb: number; video_kb: number; accept: string };
    trashDays: number;
}>();

const page = usePage();
const locales = page.props.content.locales;
const localeNames = page.props.content.localeNames;
const confirm = useConfirm();
const toast = useToast();
const type = ref<string>(props.filters.type ?? 'all');
const { search, visit, setFilter } = useTableQuery(() => index().url, {
    search: props.filters.search,
    type: props.filters.type,
    trashed: props.filters.trashed,
});
const trashed = ref(props.filters.trashed);
watch(trashed, (value) => setFilter('trashed', value));

const types = [
    { label: 'All', value: 'all' },
    { label: 'Images', value: 'image' },
    { label: 'Videos', value: 'video' },
    { label: 'Documents', value: 'document' },
];

const fileInput = ref<HTMLInputElement | null>(null);
const uploading = ref<{ done: number; total: number } | null>(null);
const uploadErrors = ref<string[]>([]);

async function upload(event: Event): Promise<void> {
    const input = event.target as HTMLInputElement;
    const files = Array.from(input.files ?? []);

    if (!files.length) {
        return;
    }

    uploadErrors.value = [];
    uploading.value = { done: 0, total: files.length };

    for (const file of files) {
        try {
            const body = new FormData();
            body.append('file', file);
            await postJson(store.url(), body);
        } catch (e) {
            uploadErrors.value.push(`${file.name}: ${errorMessage(e)}`);
        }

        uploading.value.done++;
    }

    const saved = files.length - uploadErrors.value.length;

    if (saved) {
        toast.add({
            severity: 'success',
            summary: `${saved} file(s) uploaded.`,
            life: 3000,
        });
    }

    uploading.value = null;
    input.value = '';
    router.reload({ only: ['media'] });
}

const selected = ref<LibraryItem | null>(null);
const form = useForm({
    alt: {} as Record<string, string | null>,
    caption: {} as Record<string, string | null>,
    credit: null as string | null,
});

// Editors edit any file; uploaders edit the details of their own.
function canEdit(item: LibraryItem | null): boolean {
    if (item?.deleted_at) {
        return false;
    }

    return hasPermission('media_update') || !!item?.can_update;
}

function open(item: MediaItem): void {
    selected.value = item;
    form.clearErrors();
    form.alt = Object.fromEntries(
        locales.map((l) => [l, item.alt?.[l] ?? null]),
    );
    form.caption = Object.fromEntries(
        locales.map((l) => [l, item.caption?.[l] ?? null]),
    );
    form.credit = item.credit;
}

function save(): void {
    if (!selected.value) {
        return;
    }

    form.put(update(selected.value.id).url, {
        preserveScroll: true,
        onSuccess: () => (selected.value = null),
    });
}

type Usage = { stories: number; galleries: number; other: number };

function usageText(used: Usage | null): string {
    if (!used) {
        return 'We could not check where it is used.';
    }

    const parts = [
        used.stories ? `${used.stories} story(ies)` : '',
        used.galleries ? `${used.galleries} gallery(ies)` : '',
        used.other
            ? `${used.other} other place(s) such as an author photo, banner or ad`
            : '',
    ].filter(Boolean);

    return parts.length
        ? `It is used in ${parts.join(', ')}. Those will show without it while it is in trash.`
        : 'It is not used anywhere yet.';
}

async function remove(item: LibraryItem): Promise<void> {
    const used = await getJson<Usage>(usage.url(item.id)).catch(() => null);

    confirm.require({
        header: 'Move file to trash',
        message: `Move ${item.original_name} to trash? ${usageText(used)} You can restore it for ${props.trashDays} days; after that it is deleted for good.`,
        icon: 'pi pi-exclamation-triangle',
        acceptProps: { label: 'Move to trash', severity: 'danger' },
        rejectProps: { label: 'Cancel', severity: 'secondary', text: true },
        accept: () =>
            router.delete(destroy(item.id).url, {
                preserveScroll: true,
                onSuccess: () => (selected.value = null),
            }),
    });
}

function restoreItem(item: LibraryItem): void {
    router.post(
        restore.url(item.id),
        {},
        {
            preserveScroll: true,
            onSuccess: () => (selected.value = null),
        },
    );
}

function deleteForever(item: LibraryItem): void {
    confirm.require({
        header: 'Delete for good',
        message: `Delete ${item.original_name} for good? This cannot be undone.`,
        icon: 'pi pi-exclamation-triangle',
        acceptProps: { label: 'Delete for good', severity: 'danger' },
        rejectProps: { label: 'Cancel', severity: 'secondary', text: true },
        accept: () =>
            router.delete(forceDestroy.url(item.id), {
                preserveScroll: true,
                onSuccess: () => (selected.value = null),
            }),
    });
}

async function copyUrl(item: MediaItem): Promise<void> {
    await navigator.clipboard.writeText(item.url);
    toast.add({ severity: 'info', summary: 'Link copied.', life: 2000 });
}

function onPage(event: PageState): void {
    visit({ page: event.page + 1 });
}
</script>

<template>
    <Head title="Media Library" />

    <div class="admin-page">
        <div class="admin-page__header">
            <Heading
                title="Media Library"
                :description="`Photos (auto-converted to WebP), videos and documents. Images up to ${Math.round(limits.image_kb / 1024)} MB, videos up to ${Math.round(limits.video_kb / 1024)} MB.`"
            />
            <template v-if="hasPermission('media_upload')">
                <input
                    ref="fileInput"
                    type="file"
                    multiple
                    class="hidden"
                    :accept="limits.accept"
                    data-test="media-upload"
                    @change="upload"
                />
                <Button
                    :label="
                        uploading
                            ? `Uploading ${uploading.done}/${uploading.total}`
                            : 'Upload files'
                    "
                    icon="pi pi-upload"
                    size="small"
                    :loading="!!uploading"
                    @click="fileInput?.click()"
                />
            </template>
        </div>

        <Message
            v-for="message in uploadErrors"
            :key="message"
            severity="error"
            size="small"
            closable
        >
            {{ message }}
        </Message>

        <section class="admin-panel">
            <div
                class="flex flex-wrap items-center justify-between gap-3 border-b border-border p-3"
            >
                <IconField>
                    <InputIcon class="pi pi-search" />
                    <InputText
                        v-model="search"
                        placeholder="Search by file name"
                        size="small"
                    />
                </IconField>
                <TrashToggle v-model="trashed" />
                <SelectButton
                    v-model="type"
                    :options="types"
                    option-label="label"
                    option-value="value"
                    :allow-empty="false"
                    size="small"
                    @update:model-value="
                        setFilter('type', $event === 'all' ? null : $event)
                    "
                />
            </div>

            <div
                v-if="!media.data.length"
                class="p-10 text-center text-sm text-muted-foreground"
            >
                {{
                    filters.trashed
                        ? `Trash is empty. Deleted files wait here for ${trashDays} days.`
                        : 'No files found.'
                }}
            </div>
            <ul
                v-else
                class="grid grid-cols-2 gap-3 p-3 sm:grid-cols-3 md:grid-cols-4 xl:grid-cols-6"
            >
                <li v-for="item in media.data" :key="item.id">
                    <button
                        type="button"
                        class="group block w-full overflow-hidden rounded-lg border border-border text-left hover:border-primary focus:ring-2 focus:ring-ring focus:outline-none"
                        @click="open(item)"
                    >
                        <img
                            v-if="item.type === 'image'"
                            :src="item.thumb_url ?? item.url"
                            :alt="item.alt?.en ?? item.original_name"
                            class="aspect-video w-full object-cover"
                            loading="lazy"
                        />
                        <div
                            v-else
                            class="flex aspect-video w-full items-center justify-center bg-muted"
                        >
                            <i
                                :class="
                                    item.type === 'video'
                                        ? 'pi pi-video'
                                        : 'pi pi-file-pdf'
                                "
                                class="text-3xl text-muted-foreground"
                            />
                        </div>
                        <div class="px-2 py-1.5">
                            <div class="truncate text-xs font-medium">
                                {{ item.original_name }}
                            </div>
                            <div class="text-[11px] text-muted-foreground">
                                {{ formatBytes(item.size) }}
                                <template v-if="item.width">
                                    · {{ item.width }}×{{
                                        item.height
                                    }}</template
                                >
                            </div>
                            <div
                                v-if="item.deleted_at"
                                class="text-[11px] text-destructive"
                            >
                                Deleted {{ formatDateTime(item.deleted_at) }}
                            </div>
                        </div>
                    </button>
                </li>
            </ul>

            <Paginator
                v-if="media.total > media.per_page"
                class="border-t border-border"
                :rows="media.per_page"
                :total-records="media.total"
                :first="(media.current_page - 1) * media.per_page"
                @page="onPage"
            />
        </section>

        <Dialog
            :visible="!!selected"
            :header="selected?.original_name"
            modal
            :style="{ width: '48rem' }"
            :breakpoints="{ '960px': '95vw' }"
            @update:visible="(v: boolean) => !v && (selected = null)"
        >
            <div v-if="selected" class="grid gap-4 md:grid-cols-2">
                <div class="space-y-2">
                    <img
                        v-if="selected.type === 'image'"
                        :src="selected.url"
                        :alt="selected.original_name"
                        class="w-full rounded-lg border border-border"
                    />
                    <video
                        v-else-if="selected.type === 'video'"
                        :src="selected.url"
                        controls
                        class="w-full rounded-lg"
                    />
                    <a
                        v-else
                        :href="selected.url"
                        target="_blank"
                        rel="noopener"
                        class="text-sm underline"
                        >Open document</a
                    >
                    <dl
                        class="grid grid-cols-2 gap-1 text-xs text-muted-foreground"
                    >
                        <dt>Type</dt>
                        <dd>{{ selected.mime_type }}</dd>
                        <dt>Size</dt>
                        <dd>{{ formatBytes(selected.size) }}</dd>
                        <template v-if="selected.width">
                            <dt>Dimensions</dt>
                            <dd>
                                {{ selected.width }} × {{ selected.height }}
                            </dd>
                        </template>
                    </dl>
                    <Button
                        label="Copy link"
                        icon="pi pi-copy"
                        size="small"
                        severity="secondary"
                        text
                        @click="copyUrl(selected)"
                    />
                </div>

                <form class="space-y-3" @submit.prevent="save">
                    <template v-for="locale in locales" :key="locale">
                        <FormField
                            :label="`Alt text (${localeNames[locale] ?? locale})`"
                            help="Describes the picture for blind readers and search engines, e.g. “Flooded street in Sylhet”."
                            :input-id="`alt-${locale}`"
                            :error="
                                (form.errors as Record<string, string>)[
                                    `alt.${locale}`
                                ]
                            "
                            hint="Describe the image for screen readers."
                        >
                            <InputText
                                :id="`alt-${locale}`"
                                v-model="form.alt[locale]"
                                class="w-full"
                                :lang="locale"
                                :disabled="!canEdit(selected)"
                            />
                        </FormField>
                        <FormField
                            :label="`Caption (${localeNames[locale] ?? locale})`"
                            :input-id="`caption-${locale}`"
                        >
                            <InputText
                                :id="`caption-${locale}`"
                                v-model="form.caption[locale]"
                                class="w-full"
                                :lang="locale"
                                :disabled="!canEdit(selected)"
                            />
                        </FormField>
                    </template>
                    <FormField
                        label="Credit"
                        input-id="credit"
                        :error="form.errors.credit"
                    >
                        <InputText
                            id="credit"
                            v-model="form.credit"
                            class="w-full"
                            placeholder="Photo: AFP"
                            :disabled="!canEdit(selected)"
                        />
                    </FormField>
                    <div
                        v-if="selected.deleted_at"
                        class="flex justify-between gap-2 pt-2"
                    >
                        <template v-if="hasPermission('media_delete')">
                            <Button
                                type="button"
                                label="Delete for good"
                                icon="pi pi-times"
                                severity="danger"
                                text
                                @click="deleteForever(selected)"
                            />
                            <Button
                                type="button"
                                label="Restore"
                                icon="pi pi-replay"
                                @click="restoreItem(selected)"
                            />
                        </template>
                    </div>
                    <div v-else class="flex justify-between gap-2 pt-2">
                        <Button
                            v-if="hasPermission('media_delete')"
                            type="button"
                            label="Delete"
                            icon="pi pi-trash"
                            severity="danger"
                            text
                            @click="remove(selected)"
                        />
                        <span v-else />
                        <Button
                            v-if="canEdit(selected)"
                            type="submit"
                            label="Save details"
                            icon="pi pi-check"
                            :loading="form.processing"
                        />
                    </div>
                </form>
            </div>
        </Dialog>
    </div>
</template>
