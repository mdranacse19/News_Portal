<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ChevronDown } from '@lucide/vue';
import { computed, ref } from 'vue';
import {
    SidebarGroup,
    SidebarGroupLabel,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    useSidebar,
} from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import type { NavItem } from '@/types';

const props = withDefaults(
    defineProps<{
        items: NavItem[];
        label?: string;
        pinned?: boolean;
    }>(),
    { label: 'Platform', pinned: false },
);

const STORAGE_KEY = 'admin.nav.collapsed';

const collapsedGroups = ref<string[]>(readCollapsed());

function readCollapsed(): string[] {
    if (typeof window === 'undefined') {
        return [];
    }

    try {
        const stored = JSON.parse(
            window.localStorage.getItem(STORAGE_KEY) ?? '[]',
        );

        return Array.isArray(stored) ? stored : [];
    } catch {
        return [];
    }
}

const { isCurrentUrl, isCurrentOrParentUrl } = useCurrentUrl();
const { state, isMobile } = useSidebar();

function isActive(item: NavItem): boolean {
    return item.exact
        ? isCurrentUrl(item.href)
        : isCurrentOrParentUrl(item.href);
}

const hasActiveItem = computed(() => props.items.some(isActive));
const isRail = computed(() => state.value === 'collapsed' && !isMobile.value);
const contentId = computed(
    () => `nav-group-${props.label.toLowerCase().replace(/[^a-z0-9]+/g, '-')}`,
);

const expanded = computed(
    () =>
        props.pinned ||
        isRail.value ||
        hasActiveItem.value ||
        !collapsedGroups.value.includes(props.label),
);

function toggle(): void {
    const next = collapsedGroups.value.includes(props.label)
        ? collapsedGroups.value.filter((label) => label !== props.label)
        : [...collapsedGroups.value, props.label];

    collapsedGroups.value = next;
    window.localStorage.setItem(STORAGE_KEY, JSON.stringify(next));
}

function hasBadge(item: NavItem): boolean {
    return item.badge !== undefined && item.badge !== null && item.badge !== 0;
}

function badgeClass(tone?: NavItem['badgeTone']): string {
    if (tone === 'live') {
        return 'bg-sidebar-primary text-sidebar-primary-foreground';
    }

    if (tone === 'warning') {
        return 'bg-amber-500/15 text-amber-800 ring-1 ring-amber-600/25 ring-inset dark:bg-amber-300/15 dark:text-amber-200 dark:ring-amber-300/25';
    }

    return 'bg-sidebar-accent text-sidebar-foreground';
}

function dotClass(tone?: NavItem['badgeTone']): string {
    if (tone === 'live') {
        return 'bg-sidebar-primary';
    }

    return tone === 'warning'
        ? 'bg-amber-500 dark:bg-amber-300'
        : 'bg-sidebar-foreground';
}
</script>

<template>
    <SidebarGroup class="px-2 py-0">
        <SidebarGroupLabel
            v-if="!pinned"
            as-child
            class="h-7 px-2 text-[11px] font-semibold tracking-[0.06em] text-sidebar-muted uppercase"
        >
            <button
                type="button"
                class="flex w-full items-center justify-between rounded-md transition-colors hover:text-sidebar-foreground focus-visible:ring-2 focus-visible:ring-sidebar-ring"
                :aria-expanded="expanded"
                :aria-controls="contentId"
                :disabled="hasActiveItem"
                @click="toggle"
            >
                <span>{{ label }}</span>
                <ChevronDown
                    v-if="!hasActiveItem"
                    class="size-3.5 transition-transform duration-150 motion-reduce:transition-none"
                    :class="{ '-rotate-90': !expanded }"
                    aria-hidden="true"
                />
            </button>
        </SidebarGroupLabel>
        <SidebarMenu v-show="expanded" :id="contentId" class="gap-0.5">
            <SidebarMenuItem v-for="item in items" :key="item.title">
                <SidebarMenuButton
                    as-child
                    :is-active="isActive(item)"
                    :tooltip="item.title"
                    class="relative text-sidebar-foreground hover:bg-sidebar-accent focus-visible:ring-2 focus-visible:ring-sidebar-ring focus-visible:ring-offset-0 data-[active=true]:font-semibold data-[active=true]:text-sidebar-accent-foreground data-[active=true]:before:absolute data-[active=true]:before:inset-y-2 data-[active=true]:before:left-0 data-[active=true]:before:w-[3px] data-[active=true]:before:rounded-full data-[active=true]:before:bg-sidebar-primary data-[active=true]:before:content-['']"
                >
                    <Link
                        :href="item.href"
                        class="flex items-center justify-between gap-2"
                        :aria-current="isActive(item) ? 'page' : undefined"
                    >
                        <span
                            class="flex min-w-0 items-center gap-2.5 group-data-[collapsible=icon]:gap-0"
                        >
                            <component
                                :is="item.icon"
                                class="size-4 shrink-0"
                                aria-hidden="true"
                            />
                            <span class="truncate">{{ item.title }}</span>
                        </span>
                        <span
                            v-if="hasBadge(item)"
                            class="ml-auto inline-flex h-5 min-w-5 shrink-0 items-center justify-center gap-1 rounded-full px-1.5 text-[10px] font-semibold tabular-nums group-data-[collapsible=icon]:hidden"
                            :class="badgeClass(item.badgeTone)"
                        >
                            <span
                                v-if="item.badgeTone === 'live'"
                                class="size-1.5 rounded-full bg-current motion-safe:animate-pulse"
                                aria-hidden="true"
                            />
                            {{ item.badge }}
                            <span v-if="item.badgeLabel" class="sr-only">{{
                                item.badgeLabel
                            }}</span>
                        </span>
                        <span
                            v-if="hasBadge(item)"
                            class="absolute top-1.5 right-1.5 hidden size-2 rounded-full ring-2 ring-sidebar group-data-[collapsible=icon]:block"
                            :class="dotClass(item.badgeTone)"
                            aria-hidden="true"
                        />
                    </Link>
                </SidebarMenuButton>
            </SidebarMenuItem>
        </SidebarMenu>
    </SidebarGroup>
</template>
