<script setup lang="ts">
import type { ArticleCard } from '~/types/api';

/**
 * Red breaking-news bar. Several stories rotate every few seconds (paused on
 * hover / focus and for reduced motion), with manual step and optional dismiss.
 */
const props = withDefaults(
    defineProps<{
        articles: ArticleCard[];
        intervalMs?: number;
        dismissible?: boolean;
    }>(),
    {
        intervalMs: 6000,
        dismissible: true,
    },
);

const { t } = useI18n();
const index = ref(0);
const paused = ref(false);
const dismissed = ref(false);
let timer: ReturnType<typeof setInterval> | undefined;

const signature = computed(() => props.articles.map((a) => `${a.alert_id ?? a.id}`).join(','));
const current = computed(() => props.articles[index.value % Math.max(1, props.articles.length)]);
const isExternal = computed(() => !!current.value && /^https?:\/\//.test(current.value.url));

const badgeLabel = computed(() => {
    const severity = current.value?.severity;

    if (severity === 'urgent') {
        return t('home.urgent');
    }

    if (severity === 'live') {
        return t('home.live');
    }

    if (severity === 'developing') {
        return t('home.developing');
    }

    return t('home.breaking');
});

function startTimer() {
    clearInterval(timer);

    if (!import.meta.client) {
        return;
    }

    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    if (props.articles.length > 1 && !reduced) {
        timer = setInterval(
            () => {
                if (!paused.value) {
                    index.value = (index.value + 1) % props.articles.length;
                }
            },
            Math.max(3000, props.intervalMs),
        );
    }
}

function prev() {
    index.value = (index.value - 1 + props.articles.length) % props.articles.length;
}

function next() {
    index.value = (index.value + 1) % props.articles.length;
}

function dismiss() {
    dismissed.value = true;

    if (import.meta.client) {
        try {
            sessionStorage.setItem('np_breaking_dismissed', signature.value);
        } catch {
            // Storage may be disabled in private mode.
        }
    }
}

onMounted(() => {
    try {
        if (props.dismissible && sessionStorage.getItem('np_breaking_dismissed') === signature.value) {
            dismissed.value = true;
        }
    } catch {
        // Ignore storage errors.
    }

    startTimer();
});

watch(
    () => [props.articles.length, props.intervalMs, signature.value],
    () => {
        index.value = 0;

        if (import.meta.client) {
            try {
                dismissed.value = props.dismissible && sessionStorage.getItem('np_breaking_dismissed') === signature.value;
            } catch {
                dismissed.value = false;
            }
        }

        startTimer();
    },
);

onBeforeUnmount(() => clearInterval(timer));
</script>

<template>
    <section
        v-if="current && !dismissed"
        class="bg-brand text-white"
        :aria-label="$t('home.breaking')"
        data-test="breaking"
        @mouseenter="paused = true"
        @mouseleave="paused = false"
        @focusin="paused = true"
        @focusout="paused = false"
    >
        <div class="container-news flex items-center justify-between gap-3 py-2.5">
            <div class="flex min-w-0 flex-1 items-center gap-3">
                <span class="shrink-0 bg-white px-2 py-0.5 text-xs font-bold tracking-wide text-brand uppercase">
                    {{ badgeLabel }}
                </span>
                <Transition
                    mode="out-in"
                    enter-active-class="transition duration-300 ease-out"
                    enter-from-class="translate-y-2 opacity-0"
                    leave-active-class="transition duration-200 ease-in"
                    leave-to-class="-translate-y-2 opacity-0"
                >
                    <a
                        v-if="isExternal"
                        :key="`ext-${current.id}`"
                        :href="current.url"
                        :target="current.open_in_new_tab ? '_blank' : undefined"
                        :rel="current.open_in_new_tab ? 'noopener noreferrer' : undefined"
                        class="truncate font-semibold hover:underline"
                        aria-live="polite"
                    >
                        {{ current.title }}
                    </a>
                    <NuxtLink
                        v-else
                        :key="current.id"
                        :to="current.url"
                        class="truncate font-semibold hover:underline"
                        aria-live="polite"
                    >
                        {{ current.title }}
                    </NuxtLink>
                </Transition>
            </div>

            <div v-if="articles.length > 1 || dismissible" class="flex shrink-0 items-center gap-1">
                <template v-if="articles.length > 1">
                    <span class="me-1 hidden text-xs tabular-nums opacity-85 sm:inline">
                        {{ (index % articles.length) + 1 }} / {{ articles.length }}
                    </span>
                    <button
                        type="button"
                        class="flex h-6 w-6 items-center justify-center rounded border border-white/30 hover:bg-white/15"
                        :aria-label="$t('home.previousAlert')"
                        @click="prev"
                    >
                        <AppIcon name="chevronLeft" class="rtl:-scale-x-100" :size="14" />
                    </button>
                    <button
                        type="button"
                        class="flex h-6 w-6 items-center justify-center rounded border border-white/30 hover:bg-white/15"
                        :aria-label="$t('home.nextAlert')"
                        @click="next"
                    >
                        <AppIcon name="chevronRight" class="rtl:-scale-x-100" :size="14" />
                    </button>
                </template>
                <button
                    v-if="dismissible"
                    type="button"
                    class="flex h-6 w-6 items-center justify-center rounded hover:bg-white/15"
                    :aria-label="$t('home.dismissBreaking')"
                    @click="dismiss"
                >
                    <AppIcon name="close" :size="14" />
                </button>
            </div>
        </div>
    </section>
</template>
