<script setup lang="ts">
import Button from 'primevue/button';
import { ref } from 'vue';
import MediaPicker from '@/components/media/MediaPicker.vue';
import type { MediaItem } from '@/types/content';

/**
 * A single media reference (featured image, author photo, uploaded video).
 * `v-model` holds the media id; `media` the preview data.
 */
withDefaults(
    defineProps<{
        type?: MediaItem['type'];
        label?: string;
    }>(),
    { type: 'image', label: 'Choose image' },
);

const modelValue = defineModel<number | null>({ default: null });
const media = defineModel<MediaItem | null>('media', { default: null });
const open = ref(false);

function select(item: MediaItem): void {
    media.value = item;
    modelValue.value = item.id;
}

function clear(): void {
    media.value = null;
    modelValue.value = null;
}
</script>

<template>
    <div class="space-y-2">
        <div
            v-if="media"
            class="overflow-hidden rounded-lg border border-border bg-muted"
        >
            <img
                v-if="media.type === 'image'"
                :src="media.thumb_url ?? media.url"
                :alt="media.original_name"
                class="aspect-video w-full object-cover"
            />
            <video
                v-else-if="media.type === 'video'"
                :src="media.url"
                class="aspect-video w-full"
                controls
                preload="metadata"
            />
            <div class="truncate px-2 py-1 text-xs text-muted-foreground">
                {{ media.original_name }}
            </div>
        </div>
        <div class="flex gap-2">
            <Button
                type="button"
                :label="media ? 'Change' : label"
                icon="pi pi-images"
                size="small"
                severity="secondary"
                @click="open = true"
            />
            <Button
                v-if="media"
                type="button"
                label="Remove"
                icon="pi pi-times"
                size="small"
                severity="danger"
                text
                @click="clear"
            />
        </div>
        <MediaPicker v-model:visible="open" :type="type" @select="select" />
    </div>
</template>
