<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { onBeforeUnmount, onMounted, ref, watchEffect } from 'vue';
import AdminPageSkeleton from '@/components/loader/AdminPageSkeleton.vue';
import LoaderSpinner from '@/components/loader/LoaderSpinner.vue';
import { useLoader } from '@/composables/useLoader';

/**
 * Shows loading for Inertia visits, following Appearance Studio → Loading:
 *  - opening another page: a page skeleton (or a spinner);
 *  - sorting, filtering or paging the same page: the content dims, with a spinner in spinner mode;
 *  - saving, deleting and other writes: a small "Working…" badge (spinner modes only).
 * Visits that finish within a moment show nothing, so quick clicks never flash.
 */
const { areaSkeleton, actionSpinner, topBar } = useLoader();

type Kind = 'page' | 'refresh' | 'action';

const kind = ref<Kind | null>(null);
const DELAY = { page: 160, refresh: 200, action: 400 } as const;
let timer: ReturnType<typeof setTimeout> | undefined;
const stops: Array<() => void> = [];

function stop(): void {
    clearTimeout(timer);
    kind.value = null;
}

onMounted(() => {
    stops.push(
        router.on('start', (event) => {
            const visit = event.detail.visit;

            if (visit.prefetch) {
                return;
            }

            const next: Kind =
                visit.method !== 'get'
                    ? 'action'
                    : visit.url.pathname === window.location.pathname
                      ? 'refresh'
                      : 'page';

            clearTimeout(timer);
            timer = setTimeout(() => (kind.value = next), DELAY[next]);
        }),
        router.on('finish', stop),
    );
});

onBeforeUnmount(() => {
    stop();
    stops.forEach((off) => off());
});

// CSS hides the Inertia progress bar when it is switched off, and the spinner
// inside buttons in "Skeleton only" mode (the button keeps its label).
watchEffect(() => {
    document.documentElement.dataset.loaderBar = topBar.value ? 'on' : 'off';
    document.documentElement.dataset.loaderActions = actionSpinner.value
        ? 'on'
        : 'off';
});
</script>

<template>
    <Transition
        enter-active-class="transition-opacity duration-150"
        leave-active-class="transition-opacity duration-100"
        enter-from-class="opacity-0"
        leave-to-class="opacity-0"
    >
        <div
            v-if="kind === 'page'"
            class="absolute inset-0 z-30 bg-background"
            aria-busy="true"
        >
            <AdminPageSkeleton v-if="areaSkeleton" />
            <div v-else class="sticky top-1/3 flex justify-center pt-24">
                <LoaderSpinner size="lg" class="text-primary" />
            </div>
        </div>
        <div
            v-else-if="kind === 'refresh'"
            class="absolute inset-0 z-30 bg-background/60"
            :class="{ 'animate-pulse': areaSkeleton }"
            aria-busy="true"
        >
            <div
                v-if="!areaSkeleton"
                class="sticky top-1/3 flex justify-center pt-24"
            >
                <LoaderSpinner size="md" class="text-primary" />
            </div>
        </div>
    </Transition>

    <Transition
        enter-active-class="transition duration-150"
        leave-active-class="transition duration-150"
        enter-from-class="translate-y-2 opacity-0"
        leave-to-class="translate-y-2 opacity-0"
    >
        <div
            v-if="kind === 'action' && actionSpinner"
            class="fixed right-4 bottom-4 z-50 inline-flex items-center gap-2 rounded-full border border-border bg-card px-3.5 py-2 text-xs font-medium text-foreground shadow-lg"
            role="status"
        >
            <LoaderSpinner size="xs" class="text-primary" label="" />
            Working…
        </div>
    </Transition>
</template>
