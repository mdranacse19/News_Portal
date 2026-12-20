<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { Bell } from '@lucide/vue';
import Popover from 'primevue/popover';
import { computed, ref } from 'vue';
import { formatDateTime } from '@/lib/datetime';
import { errorMessage, getJson } from '@/lib/http';
import {
    index as notificationsIndex,
    open as openNotification,
    readAll,
} from '@/routes/notifications';

type Item = {
    id: string;
    message: string;
    note: string | null;
    url: string;
    read: boolean;
    created_at: string | null;
};

const page = usePage();
const panel = ref<InstanceType<typeof Popover> | null>(null);
const items = ref<Item[]>([]);
const loading = ref(false);
const error = ref<string | null>(null);

const unread = computed(() => page.props.navCounts?.notifications ?? 0);

async function toggle(event: Event): Promise<void> {
    panel.value?.toggle(event);
    loading.value = true;
    error.value = null;

    try {
        const result = await getJson<{ items: Item[] }>(
            notificationsIndex().url,
        );
        items.value = result.items;
    } catch (e) {
        error.value = errorMessage(e);
    } finally {
        loading.value = false;
    }
}

function open(item: Item): void {
    panel.value?.hide();
    router.post(openNotification(item.id).url);
}

function markAllRead(): void {
    router.post(
        readAll().url,
        {},
        {
            preserveScroll: true,
            onSuccess: () => {
                items.value = items.value.map((i) => ({ ...i, read: true }));
            },
        },
    );
}
</script>

<template>
    <button
        type="button"
        class="relative inline-flex size-8 items-center justify-center rounded-lg border border-border bg-card text-muted-foreground transition hover:bg-muted hover:text-foreground"
        :aria-label="
            unread > 0 ? `${unread} unread notifications` : 'Notifications'
        "
        aria-haspopup="true"
        @click="toggle"
    >
        <Bell class="size-4" />
        <span
            v-if="unread > 0"
            class="absolute -top-1 -right-1 min-w-4 rounded-full bg-destructive px-1 text-center text-[10px] leading-4 font-semibold text-white tabular-nums"
            >{{ unread > 99 ? '99+' : unread }}</span
        >
    </button>

    <Popover ref="panel" class="w-96 max-w-[95vw]">
        <div class="-m-1 space-y-2">
            <div class="flex items-center justify-between px-1">
                <h2 class="text-sm font-semibold">Notifications</h2>
                <button
                    v-if="unread > 0"
                    type="button"
                    class="text-xs text-primary hover:underline"
                    @click="markAllRead"
                >
                    Mark all as read
                </button>
            </div>

            <p
                v-if="loading"
                class="px-1 py-6 text-center text-sm text-muted-foreground"
            >
                Loading…
            </p>
            <p
                v-else-if="error"
                class="px-1 py-6 text-center text-sm text-destructive"
            >
                {{ error }}
            </p>
            <p
                v-else-if="!items.length"
                class="px-1 py-6 text-center text-sm text-muted-foreground"
            >
                Nothing yet. You are told here when a story you work on is
                submitted, sent back, approved or published.
            </p>
            <ul
                v-else
                class="max-h-96 divide-y divide-border overflow-y-auto rounded-lg border border-border"
            >
                <li v-for="item in items" :key="item.id">
                    <button
                        type="button"
                        class="flex w-full gap-2.5 px-3 py-2.5 text-left text-sm transition hover:bg-muted"
                        @click="open(item)"
                    >
                        <span
                            class="mt-1.5 size-2 shrink-0 rounded-full"
                            :class="item.read ? 'bg-transparent' : 'bg-primary'"
                            aria-hidden="true"
                        />
                        <span class="min-w-0 flex-1">
                            <span
                                class="block"
                                :class="{ 'font-semibold': !item.read }"
                                >{{ item.message }}</span
                            >
                            <span
                                v-if="item.note"
                                class="mt-0.5 line-clamp-2 block text-xs text-muted-foreground"
                                >“{{ item.note }}”</span
                            >
                            <span
                                v-if="item.created_at"
                                class="mt-0.5 block text-[11px] text-muted-foreground"
                                >{{ formatDateTime(item.created_at) }}</span
                            >
                        </span>
                    </button>
                </li>
            </ul>
        </div>
    </Popover>
</template>
