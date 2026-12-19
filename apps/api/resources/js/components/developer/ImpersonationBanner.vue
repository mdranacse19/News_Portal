<script setup lang="ts">
import { useI18n } from '@/composables/useI18n';
import { leave } from '@/routes/impersonation';
import type { Impersonation, User } from '@/types';
import { router, usePage } from '@inertiajs/vue3';
import { ArrowLeftRight, LogOut } from '@lucide/vue';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

const { t } = useI18n();
const page = usePage();

const impersonation = computed(
    () =>
        (page.props.auth as any)?.impersonation as
            | Impersonation
            | null
            | undefined,
);
const user = computed(() => (page.props.auth as any)?.user as User | undefined);

const now = ref(Date.now());
let timer: ReturnType<typeof setInterval> | undefined;
const leaving = ref(false);

const remaining = computed(() => {
    if (!impersonation.value) {
        return '';
    }

    const ms = Math.max(
        0,
        new Date(impersonation.value.expiresAt).getTime() - now.value,
    );
    const minutes = Math.floor(ms / 60000);
    const seconds = Math.floor((ms % 60000) / 1000);

    return `${minutes}:${String(seconds).padStart(2, '0')}`;
});

const returnToDeveloper = () => {
    if (leaving.value) {
        return;
    }

    leaving.value = true;
    router.post(leave().url, {}, { onFinish: () => (leaving.value = false) });
};

onMounted(() => {
    timer = setInterval(() => {
        now.value = Date.now();

        // Expired: the server ends the switch on the next request.
        if (
            impersonation.value &&
            new Date(impersonation.value.expiresAt).getTime() <= now.value
        ) {
            clearInterval(timer);
            router.reload();
        }
    }, 1000);
});

onBeforeUnmount(() => clearInterval(timer));
</script>

<template>
    <div
        v-if="impersonation"
        class="sticky top-0 z-40 flex flex-wrap items-center gap-x-4 gap-y-2 border-b border-amber-300 bg-amber-100 px-4 py-2 text-sm text-amber-900 dark:border-amber-700 dark:bg-amber-950 dark:text-amber-100"
        role="status"
    >
        <ArrowLeftRight class="size-4 shrink-0" />
        <span class="min-w-0">
            {{ t('Signed in as') }}
            <strong>{{ user?.name }}</strong>
            <span class="opacity-75">({{ user?.email }})</span>
            · {{ t('switched by') }}
            <strong>{{ impersonation.impersonator.name }}</strong>
        </span>
        <span
            class="rounded bg-amber-200 px-2 py-0.5 font-mono text-xs tabular-nums dark:bg-amber-900"
            :title="t('Time left')"
        >
            {{ remaining }}
        </span>
        <button
            type="button"
            class="ml-auto inline-flex items-center gap-1.5 rounded-md bg-amber-600 px-3 py-1 text-xs font-semibold text-white hover:bg-amber-700 disabled:opacity-60"
            :disabled="leaving"
            @click="returnToDeveloper"
        >
            <LogOut class="size-3.5" />
            {{ t('Return to developer') }}
        </button>
    </div>
</template>
