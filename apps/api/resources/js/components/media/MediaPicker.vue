<script setup lang="ts">
import { refDebounced } from '@vueuse/core';
import Button from 'primevue/button';
import Dialog from 'primevue/dialog';
import IconField from 'primevue/iconfield';
import InputIcon from 'primevue/inputicon';
import InputText from 'primevue/inputtext';
import Message from 'primevue/message';
import Paginator from 'primevue/paginator';
import type { PageState } from 'primevue/paginator';
import { ref, watch } from 'vue';
import { errorMessage, getJson, postJson } from '@/lib/http';
import { hasPermission } from '@/lib/authorization';
import { browse, store } from '@/routes/media';
import type { MediaItem } from '@/types/content';
import type { Paginated } from '@/types/pagination';

const props = withDefaults(
    defineProps<{
        type?: MediaItem['type'] | null;
        title?: string;
        /** Keep the dialog open so several files can be picked in a row. */
        stayOpen?: boolean;
    }>(),
    { type: 'image', title: 'Choose media', stayOpen: false },
);

const visible = defineModel<boolean>('visible', { default: false });
const emit = defineEmits<{ select: [media: MediaItem] }>();

const items = ref<MediaItem[]>([]);
const total = ref(0);
const perPage = ref(18);
const page = ref(1);
const loading = ref(false);
const uploading = ref(false);
const error = ref<string | null>(null);
const search = ref('');
const debounced = refDebounced(search, 300);
const fileInput = ref<HTMLInputElement | null>(null);
const picked = ref(new Set<number>());

const accept: Record<MediaItem['type'], string> = {
    image: 'image/jpeg,image/png,image/webp,image/gif',
    video: 'video/mp4,video/webm',
    document: 'application/pdf',
};

async function load(): Promise<void> {
    loading.value = true;
    error.value = null;

    try {
        const query: Record<string, string | number> = { page: page.value };

        if (props.type) {
            query.type = props.type;
        }

        if (debounced.value) {
            query.search = debounced.value;
        }

        const result = await getJson<Paginated<MediaItem>>(
            browse.url({ query }),
        );
        items.value = result.data;
        total.value = result.total;
        perPage.value = result.per_page;
    } catch (e) {
        error.value = errorMessage(e);
    } finally {
        loading.value = false;
    }
}

async function upload(event: Event): Promise<void> {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0];

    if (!file) {
        return;
    }

    uploading.value = true;
    error.value = null;

    try {
        const body = new FormData();
        body.append('file', file);
        const result = await postJson<{ data: MediaItem }>(store.url(), body);
        choose(result.data);
    } catch (e) {
        error.value = errorMessage(e);
    } finally {
        uploading.value = false;
        input.value = '';
    }
}

function choose(media: MediaItem): void {
    emit('select', media);

    if (props.stayOpen) {
        picked.value.add(media.id);
    } else {
        visible.value = false;
    }
}

function onPage(event: PageState): void {
    page.value = event.page + 1;
    load();
}

watch(debounced, () => {
    page.value = 1;
    load();
});

watch(visible, (open) => {
    if (open) {
        picked.value = new Set();
        load();
    }
});
</script>

<template>
    <Dialog
        v-model:visible="visible"
        :header="title"
        modal
        :style="{ width: '56rem' }"
        :breakpoints="{ '960px': '95vw' }"
    >
        <div class="flex flex-wrap items-center justify-between gap-3 pb-3">
            <IconField>
                <InputIcon class="pi pi-search" />
                <InputText
                    v-model="search"
                    placeholder="Search by file name"
                    size="small"
                />
            </IconField>
            <template v-if="hasPermission('media_upload')">
                <input
                    ref="fileInput"
                    type="file"
                    class="hidden"
                    :accept="type ? accept[type] : undefined"
                    data-test="picker-upload"
                    @change="upload"
                />
                <Button
                    label="Upload new"
                    icon="pi pi-upload"
                    size="small"
                    :loading="uploading"
                    @click="fileInput?.click()"
                />
            </template>
        </div>

        <Message v-if="error" severity="error" size="small" class="mb-3">{{
            error
        }}</Message>

        <div
            v-if="loading && !items.length"
            class="py-10 text-center text-sm text-muted-foreground"
        >
            Loading…
        </div>
        <div
            v-else-if="!items.length"
            class="py-10 text-center text-sm text-muted-foreground"
        >
            Nothing here yet. Upload a file to get started.
        </div>
        <ul
            v-else
            class="grid grid-cols-3 gap-3 sm:grid-cols-4 md:grid-cols-6"
            :class="{ 'opacity-60': loading }"
        >
            <li v-for="media in items" :key="media.id" class="relative">
                <span
                    v-if="picked.has(media.id)"
                    class="absolute top-1 right-1 z-10 flex size-5 items-center justify-center rounded-full bg-[#b80000] text-white"
                    aria-label="Added"
                    ><i class="pi pi-check text-[10px]"
                /></span>
                <button
                    type="button"
                    class="group block w-full overflow-hidden rounded-lg border border-border text-left focus:ring-2 focus:ring-[#b80000] focus:outline-none"
                    :title="media.original_name"
                    @click="choose(media)"
                >
                    <img
                        v-if="media.type === 'image'"
                        :src="media.thumb_url ?? media.url"
                        :alt="media.alt?.en ?? media.original_name"
                        class="aspect-video w-full object-cover transition group-hover:scale-105"
                        loading="lazy"
                    />
                    <div
                        v-else
                        class="flex aspect-video w-full items-center justify-center bg-muted"
                    >
                        <i
                            :class="
                                media.type === 'video'
                                    ? 'pi pi-video'
                                    : 'pi pi-file-pdf'
                            "
                            class="text-2xl text-muted-foreground"
                        />
                    </div>
                    <span class="block truncate px-2 py-1 text-[11px]">{{
                        media.original_name
                    }}</span>
                </button>
            </li>
        </ul>

        <Paginator
            v-if="total > perPage"
            class="mt-3"
            :rows="perPage"
            :total-records="total"
            :first="(page - 1) * perPage"
            @page="onPage"
        />

        <template v-if="stayOpen" #footer>
            <span class="mr-auto text-sm text-muted-foreground"
                >{{ picked.size }} added</span
            >
            <Button label="Done" size="small" @click="visible = false" />
        </template>
    </Dialog>
</template>
