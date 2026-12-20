<script setup lang="ts">
import type { GalleryItem } from '~/types/api';

/**
 * Full-screen photo viewer (native <dialog>). Arrow keys and swipe move between
 * photos; Escape closes and focus returns to the thumbnail.
 */
const props = defineProps<{
    items: GalleryItem[];
}>();

const index = defineModel<number | null>('index', { default: null });
const dialog = ref<HTMLDialogElement | null>(null);
const format = useFormat();

const current = computed(() => (index.value === null ? null : props.items[index.value]));

watch(index, (value) => {
    if (!dialog.value) {
        return;
    }

    if (value !== null && !dialog.value.open) {
        dialog.value.showModal();
    } else if (value === null && dialog.value.open) {
        dialog.value.close();
    }
});

function move(step: number) {
    if (index.value === null || !props.items.length) {
        return;
    }

    index.value = (index.value + step + props.items.length) % props.items.length;
}

/** 1 for left-to-right pages, -1 for right-to-left, so arrows and swipes follow reading order. */
function forward(): 1 | -1 {
    return document.documentElement.dir === 'rtl' ? -1 : 1;
}

function onKey(event: KeyboardEvent) {
    if (event.key === 'ArrowRight') {
        move(forward());
    } else if (event.key === 'ArrowLeft') {
        move(-forward());
    }
}

let touchX: number | null = null;

function onTouchStart(event: TouchEvent) {
    touchX = event.touches[0]?.clientX ?? null;
}

function onTouchEnd(event: TouchEvent) {
    const end = event.changedTouches[0]?.clientX;

    if (touchX !== null && end !== undefined && Math.abs(end - touchX) > 50) {
        move(end < touchX ? forward() : -forward());
    }

    touchX = null;
}
</script>

<template>
    <dialog
        ref="dialog"
        class="m-0 h-dvh max-h-none w-screen max-w-none bg-black/95 p-0 text-white backdrop:bg-black/80"
        :aria-label="current?.caption ?? $t('gallery.title')"
        data-test="lightbox"
        @close="index = null"
        @keydown="onKey"
        @touchstart.passive="onTouchStart"
        @touchend.passive="onTouchEnd"
    >
        <div v-if="current" class="flex h-full flex-col">
            <div class="flex items-center justify-between px-4 py-3 text-sm">
                <span>
                    {{ $t('gallery.position', { current: format.number((index ?? 0) + 1), total: format.number(items.length) }) }}
                </span>
                <button
                    type="button"
                    class="flex h-10 w-10 items-center justify-center rounded-full hover:bg-white/10"
                    :aria-label="$t('gallery.close')"
                    @click="index = null"
                >
                    <AppIcon name="close" :size="24" />
                </button>
            </div>

            <div class="relative flex flex-1 items-center justify-center px-2 md:px-16">
                <img
                    v-if="current.image"
                    :key="current.id"
                    :src="current.image.hero"
                    :alt="current.image.alt ?? current.caption ?? ''"
                    class="fade-in max-h-full max-w-full object-contain"
                >
                <button
                    v-if="items.length > 1"
                    type="button"
                    class="absolute start-2 flex h-12 w-12 items-center justify-center rounded-full bg-black/50 hover:bg-white/20 md:start-4"
                    :aria-label="$t('gallery.previous')"
                    @click="move(-1)"
                >
                    <AppIcon name="chevronLeft" class="rtl:-scale-x-100" :size="28" />
                </button>
                <button
                    v-if="items.length > 1"
                    type="button"
                    class="absolute end-2 flex h-12 w-12 items-center justify-center rounded-full bg-black/50 hover:bg-white/20 md:end-4"
                    :aria-label="$t('gallery.next')"
                    @click="move(1)"
                >
                    <AppIcon name="chevronRight" class="rtl:-scale-x-100" :size="28" />
                </button>
            </div>

            <p v-if="current.caption || current.image?.credit" class="mx-auto max-w-3xl px-4 py-4 text-center text-sm text-white/85">
                {{ current.caption }}
                <span v-if="current.image?.credit" class="text-white/60">
                    — {{ $t('article.imageCredit', { credit: current.image.credit }) }}
                </span>
            </p>
        </div>
    </dialog>
</template>
