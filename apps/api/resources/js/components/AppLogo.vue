<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import AppLogoIcon from '@/components/AppLogoIcon.vue';

const name = usePage().props.name;
</script>

<template>
    <div
        class="flex aspect-square size-8 items-center justify-center rounded-lg bg-sidebar-primary text-sidebar-primary-foreground shadow-2xs"
    >
        <AppLogoIcon class="size-4.5 fill-current text-white" />
    </div>
    <div class="ml-1.5 grid flex-1 text-left leading-tight">
        <span class="truncate text-sm font-semibold tracking-tight">{{
            name
        }}</span>
        <span class="truncate text-[11px] text-sidebar-foreground/60"
            >Editorial Console</span
        >
    </div>
</template>
