<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import AdForm from '@/components/monetization/AdForm.vue';
import { dashboard } from '@/routes';
import { index, update } from '@/routes/advertisements';
import type { Option } from '@/types/content';
import type { AdFormValues, PlacementOption } from '@/types/monetization';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Advertisements', href: index() },
            { title: 'Edit ad', href: index() },
        ],
    },
});

defineProps<{
    ad: AdFormValues & { id: number; impressions: number; clicks: number };
    placements: PlacementOption[];
    types: Option<string>[];
    devices: Option<string>[];
}>();
</script>

<template>
    <Head :title="`Edit ${ad.name}`" />

    <div class="flex flex-1 flex-col gap-4 p-4 md:p-6">
        <Heading
            :title="`Edit ${ad.name}`"
            :description="`${ad.impressions.toLocaleString()} impressions · ${ad.clicks.toLocaleString()} clicks`"
        />
        <AdForm
            :action="update(ad.id)"
            :placements="placements"
            :types="types"
            :devices="devices"
            :initial="ad"
            submit-label="Save changes"
        />
    </div>
</template>
