<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import AppearanceTabs from '@/components/AppearanceTabs.vue';
import Heading from '@/components/Heading.vue';
import { edit } from '@/routes/appearance';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Theme',
                href: edit(),
            },
        ],
    },
});
</script>

<template>
    <Head title="Theme" />

    <h1 class="sr-only">Theme</h1>

    <div class="space-y-6">
        <Heading
            variant="small"
            title="Theme"
            description="Light or dark mode for your own dashboard. To change how the public website looks, use Appearance Studio."
        />
        <AppearanceTabs />
    </div>
</template>
