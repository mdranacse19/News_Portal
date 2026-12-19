<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import AdForm from '@/components/monetization/AdForm.vue';
import { dashboard } from '@/routes';
import { index, store } from '@/routes/advertisements';
import type { Option } from '@/types/content';
import type { AdFormValues, PlacementOption } from '@/types/monetization';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Advertisements', href: index() },
            { title: 'New ad', href: index() },
        ],
    },
});

defineProps<{
    placements: PlacementOption[];
    types: Option<string>[];
    devices: Option<string>[];
}>();

const initial: AdFormValues = {
    name: '',
    placement: null,
    type: 'image',
    media_file_id: null,
    media: null,
    link_url: null,
    html_code: null,
    adsense_slot: null,
    locale: null,
    device: 'all',
    starts_at: null,
    ends_at: null,
    is_active: true,
    priority: 0,
};
</script>

<template>
    <Head title="New ad" />

    <div class="flex flex-1 flex-col gap-4 p-4 md:p-6">
        <Heading
            title="New ad"
            description="Image, HTML/script or AdSense unit for a placement."
        />
        <AdForm
            :action="store()"
            :placements="placements"
            :types="types"
            :devices="devices"
            :initial="initial"
            submit-label="Create ad"
        />
    </div>
</template>
