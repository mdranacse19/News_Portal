<script setup lang="ts">
import type { ArticleCard } from '~/types/api';

/**
 * Red breaking-news bar. Several stories rotate every few seconds (paused on
 * hover / focus and for reduced motion).
 */
const props = defineProps<{
    articles: ArticleCard[];
}>();

const index = ref(0);
const paused = ref(false);
let timer: ReturnType<typeof setInterval> | undefined;

const current = computed(() => props.articles[index.value % Math.max(1, props.articles.length)]);

onMounted(() => {
    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    if (props.articles.length > 1 && !reduced) {
        timer = setInterval(() => {
            if (!paused.value) {
                index.value = (index.value + 1) % props.articles.length;
            }
        }, 6000);
    }
});

onBeforeUnmount(() => clearInterval(timer));
</script>

<template>
    <section
        v-if="current"
        class="bg-brand text-white"
        :aria-label="$t('home.breaking')"
        data-test="breaking"
        @mouseenter="paused = true"
        @mouseleave="paused = false"
        @focusin="paused = true"
        @focusout="paused = false"
    >
        <div class="container-news flex items-center gap-3 py-2.5">
            <span class="shrink-0 bg-white px-2 py-0.5 text-xs font-bold tracking-wide text-brand uppercase">
                {{ $t('home.breaking') }}
            </span>
            <Transition
                mode="out-in"
                enter-active-class="transition duration-300 ease-out"
                enter-from-class="translate-y-2 opacity-0"
                leave-active-class="transition duration-200 ease-in"
                leave-to-class="-translate-y-2 opacity-0"
            >
                <NuxtLink
                    :key="current.id"
                    :to="current.url"
                    class="truncate font-semibold hover:underline"
                    aria-live="polite"
                >
                    {{ current.title }}
                </NuxtLink>
            </Transition>
        </div>
    </section>
</template>
