<script setup lang="ts">
import AppContent from '@/components/AppContent.vue';
import AppShell from '@/components/AppShell.vue';
import AppSidebar from '@/components/AppSidebar.vue';
import AppSidebarHeader from '@/components/AppSidebarHeader.vue';
import ConfirmDialog from 'primevue/confirmdialog';
import NavigationLoader from '@/components/loader/NavigationLoader.vue';
import ImpersonationBanner from '@/components/developer/ImpersonationBanner.vue';
import { Toaster } from '@/components/ui/sonner';
import type { BreadcrumbItem } from '@/types';

type Props = {
    breadcrumbs?: BreadcrumbItem[];
};

withDefaults(defineProps<Props>(), {
    breadcrumbs: () => [],
});
</script>

<template>
    <AppShell variant="sidebar">
        <AppSidebar />
        <AppContent variant="sidebar" class="min-w-0 overflow-x-clip">
            <ImpersonationBanner />
            <AppSidebarHeader :breadcrumbs="breadcrumbs" />
            <div class="relative flex min-w-0 flex-1 flex-col">
                <slot />
                <NavigationLoader />
            </div>
        </AppContent>
        <Toaster position="top-right" close-button />
        <ConfirmDialog />
    </AppShell>
</template>
