<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    SidebarGroup,
    SidebarGroupLabel,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import type { NavItem } from '@/types';

withDefaults(
    defineProps<{
        items: NavItem[];
        label?: string;
    }>(),
    { label: 'Platform' },
);

const { isCurrentUrl } = useCurrentUrl();

function badgeClass(tone?: NavItem['badgeTone']): string {
    if (tone === 'live') {
        return 'bg-[#dc2626] text-white';
    }

    if (tone === 'warning') {
        return 'bg-amber-500/20 text-amber-300';
    }

    return 'bg-sidebar-accent text-sidebar-foreground/85';
}
</script>

<template>
    <SidebarGroup class="px-2 py-0">
        <SidebarGroupLabel
            class="text-[11px] font-semibold tracking-wider text-sidebar-foreground/50 uppercase"
        >
            {{ label }}
        </SidebarGroupLabel>
        <SidebarMenu>
            <SidebarMenuItem v-for="item in items" :key="item.title">
                <SidebarMenuButton
                    as-child
                    :is-active="isCurrentUrl(item.href)"
                    :tooltip="item.title"
                >
                    <Link
                        :href="item.href"
                        class="flex items-center justify-between gap-2"
                    >
                        <span class="flex min-w-0 items-center gap-2">
                            <component
                                :is="item.icon"
                                class="size-4 shrink-0"
                            />
                            <span class="truncate">{{ item.title }}</span>
                        </span>
                        <span
                            v-if="
                                item.badge !== undefined &&
                                item.badge !== null &&
                                item.badge !== 0
                            "
                            class="ml-auto inline-flex h-5 min-w-5 shrink-0 items-center justify-center rounded-full px-1.5 text-[10px] font-semibold tabular-nums group-data-[collapsible=icon]:hidden"
                            :class="badgeClass(item.badgeTone)"
                        >
                            {{ item.badge }}
                        </span>
                    </Link>
                </SidebarMenuButton>
            </SidebarMenuItem>
        </SidebarMenu>
    </SidebarGroup>
</template>
