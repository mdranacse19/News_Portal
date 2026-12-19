<script setup lang="ts">
import type { ImagePayload, VideoPayload } from '~/types/api';

/**
 * Story video. Embedded players load only after the reader presses play
 * (keeps third-party scripts off the critical path); uploads use <video>.
 */
const props = defineProps<{
    video: VideoPayload;
    title: string;
    poster?: ImagePayload | null;
}>();

const playing = ref(!props.poster);

const embedSrc = computed(() => {
    const src = props.video.embed_url;

    if (!src) {
        return null;
    }

    if (!props.poster) {
        return src;
    }

    return src + (src.includes('?') ? '&' : '?') + 'autoplay=1';
});
</script>

<template>
    <div class="relative aspect-video w-full overflow-hidden bg-black" data-test="video">
        <video
            v-if="video.provider === 'upload' && video.url"
            :src="video.url"
            :poster="poster?.hero"
            controls
            preload="metadata"
            playsinline
            class="h-full w-full"
        />

        <template v-else-if="embedSrc">
            <iframe
                v-if="playing"
                :src="embedSrc"
                :title="title"
                class="h-full w-full border-0"
                loading="lazy"
                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                referrerpolicy="strict-origin-when-cross-origin"
                allowfullscreen
            />
            <button
                v-else
                type="button"
                class="group absolute inset-0 h-full w-full"
                :aria-label="`${$t('article.playVideo')}: ${title}`"
                data-test="video-play"
                @click="playing = true"
            >
                <NewsImage :image="poster ?? null" sizes="(min-width: 768px) 768px, 100vw" priority class="h-full" />
                <span
                    class="absolute top-1/2 left-1/2 flex h-16 w-16 -translate-x-1/2 -translate-y-1/2 items-center justify-center rounded-full bg-brand text-white shadow-lg transition-transform group-hover:scale-110"
                >
                    <AppIcon name="play" :size="28" />
                </span>
            </button>
        </template>

        <a
            v-else-if="video.url"
            :href="video.url"
            target="_blank"
            rel="noopener noreferrer"
            class="flex h-full items-center justify-center text-white underline"
        >
            {{ $t('article.playVideo') }}
        </a>
    </div>
</template>
