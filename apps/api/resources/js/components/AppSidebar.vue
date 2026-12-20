<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import { ExternalLink, Search } from '@lucide/vue';
import { computed, nextTick, onBeforeUnmount, onMounted, ref } from 'vue';
import AppLogo from '@/components/AppLogo.vue';
import NavFooter from '@/components/NavFooter.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import {
    useAdminNavigation,
    useCommandPalette,
} from '@/composables/useAdminNavigation';
import { dashboard } from '@/routes';
import type { NavItem } from '@/types';

const page = usePage();
const { groups } = useAdminNavigation();
const palette = useCommandPalette();
const scroller = ref<HTMLElement | null>(null);

const footerNavItems = computed<NavItem[]>(() => [
    {
        title: 'View public site',
        href: page.props.content.frontendUrl,
        icon: ExternalLink,
    },
]);

async function revealActiveItem(): Promise<void> {
    await nextTick();

    scroller.value
        ?.querySelector<HTMLElement>('[data-active="true"]')
        ?.scrollIntoView({ block: 'nearest' });
}

let stopListening: (() => void) | undefined;

onMounted(() => {
    void revealActiveItem();
    stopListening = router.on('navigate', () => void revealActiveItem());
});

onBeforeUnmount(() => stopListening?.());
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader class="gap-2 pb-1">
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton
                        size="lg"
                        as-child
                        class="hover:bg-sidebar-accent"
                    >
                        <Link :href="dashboard()">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
                <SidebarMenuItem>
                    <SidebarMenuButton
                        tooltip="Jump to… (Ctrl K)"
                        class="h-9 border border-sidebar-border bg-sidebar-accent/50 text-sidebar-muted group-data-[collapsible=icon]:border-transparent hover:bg-sidebar-accent hover:text-sidebar-foreground"
                        @click="palette.show()"
                    >
                        <Search class="size-4" aria-hidden="true" />
                        <span class="flex-1 truncate">Jump to…</span>
                        <kbd
                            class="rounded border border-sidebar-border px-1.5 py-px font-sans text-[10px] text-sidebar-muted group-data-[collapsible=icon]:hidden"
                            >Ctrl K</kbd
                        >
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent class="overflow-hidden py-1">
            <nav
                ref="scroller"
                aria-label="Admin navigation"
                class="sidebar-scroll flex min-h-0 flex-1 flex-col gap-4 py-2 group-data-[collapsible=icon]:gap-2 group-data-[collapsible=icon]:overflow-hidden"
            >
                <NavMain
                    v-for="group in groups"
                    :key="group.label"
                    :label="group.label"
                    :pinned="group.pinned"
                    :items="group.items"
                />
            </nav>
        </SidebarContent>

        <SidebarFooter class="border-t border-sidebar-border pt-2">
            <NavFooter :items="footerNavItems" />
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
