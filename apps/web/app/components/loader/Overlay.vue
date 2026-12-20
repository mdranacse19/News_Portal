<script setup lang="ts">
import type { SkeletonKind } from '~/types/api';

/**
 * Covers the page area while the next page loads (pages wait for their data
 * before they replace the old one). Follows the admin's loading style: a page
 * skeleton, a spinner, or the old page dimmed when only the query changes
 * (search, paging). Loads that finish quickly show nothing.
 */
const { isLoading } = useLoadingIndicator();
const { areaSkeleton } = useLoader();
const router = useRouter();

const target = ref<{ kind: SkeletonKind; inPlace: boolean }>({ kind: 'text', inPlace: false });
const visible = ref(false);
let timer: ReturnType<typeof setTimeout> | undefined;

function kindOf(to: { path: string; meta: { pageType?: string } }): SkeletonKind {
    switch (to.meta.pageType) {
        case 'home':
            return 'home';
        case 'article':
            return 'article';
        case 'category':
        case 'gallery':
            return 'list';
        default:
            return to.path.includes('/search') ? 'list' : 'text';
    }
}

const stop = router.beforeEach((to, from) => {
    target.value = { kind: kindOf(to), inPlace: to.path === from.path };
});

onBeforeUnmount(() => {
    stop();
    clearTimeout(timer);
});

watch(isLoading, (loading) => {
    clearTimeout(timer);

    if (!loading) {
        visible.value = false;

        return;
    }

    timer = setTimeout(() => (visible.value = true), target.value.inPlace ? 220 : 180);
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
            v-if="visible"
            class="absolute inset-0 z-20"
            :class="[target.inPlace ? 'bg-paper/70' : 'bg-paper', { 'animate-pulse': target.inPlace && areaSkeleton }]"
            aria-busy="true"
        >
            <LoaderPageSkeleton v-if="areaSkeleton && !target.inPlace" :kind="target.kind" />
            <div v-else-if="!areaSkeleton" class="sticky top-1/3 flex justify-center pt-24 text-brand">
                <LoaderSpinner size="lg" />
            </div>
        </div>
    </Transition>
</template>
