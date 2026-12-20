<script setup lang="ts">
import type { ImagePayload } from '~/types/api';

/**
 * Responsive news image from the WebP variants (thumb 320w, card 640w,
 * hero 1600w). Below-the-fold images lazy-load and fade in; `priority` is for
 * the largest image on the page (LCP).
 */
const props = withDefaults(
    defineProps<{
        image: ImagePayload | null;
        sizes?: string;
        priority?: boolean;
        ratio?: string;
        alt?: string;
    }>(),
    {
        sizes: '(min-width: 1024px) 33vw, 100vw',
        priority: false,
        ratio: '16 / 9',
        alt: undefined,
    },
);

const element = ref<HTMLImageElement | null>(null);
const pending = ref(false);
const { areaSkeleton } = useLoader();
// Until the picture has arrived the frame shimmers (or shows a spinner).
const loaded = ref(false);

const srcset = computed(() => {
    const image = props.image;

    if (!image) {
        return undefined;
    }

    const candidates = new Map<string, string>([
        [image.thumb, `${image.thumb} 320w`],
        [image.card, `${image.card} 640w`],
        [image.hero, `${image.hero} 1600w`],
    ]);

    return candidates.size > 1 ? [...candidates.values()].join(', ') : undefined;
});

onMounted(() => {
    // Server-rendered images that are still downloading fade in once ready.
    if (!props.priority && element.value && !element.value.complete) {
        pending.value = true;
    }

    loaded.value = !props.image || !element.value || element.value.complete;
});

function onLoad(): void {
    pending.value = false;
    loaded.value = true;
}
</script>

<template>
    <div
        class="relative overflow-hidden bg-wash"
        :class="{ 'ld-skeleton': image && !loaded && areaSkeleton }"
        :style="{ aspectRatio: ratio }"
    >
        <span v-if="image && !loaded && !areaSkeleton && !priority" class="absolute inset-0 flex items-center justify-center text-muted">
            <LoaderSpinner size="sm" />
        </span>
        <img
            v-if="image"
            ref="element"
            :src="image.card"
            :srcset="srcset"
            :sizes="sizes"
            :alt="alt ?? image.alt ?? ''"
            :width="image.width ?? undefined"
            :height="image.height ?? undefined"
            :loading="priority ? 'eager' : 'lazy'"
            :fetchpriority="priority ? 'high' : 'auto'"
            decoding="async"
            class="absolute inset-0 h-full w-full object-cover"
            :class="{ 'opacity-0': pending, 'fade-in': !pending && !priority }"
            @load="onLoad"
        >
    </div>
</template>
