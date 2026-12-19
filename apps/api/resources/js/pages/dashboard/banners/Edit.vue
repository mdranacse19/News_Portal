<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import BannerForm from '@/components/monetization/BannerForm.vue';
import { dashboard } from '@/routes';
import { index, update } from '@/routes/banners';
import type { BannerFormValues, PlacementOption } from '@/types/monetization';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Banners', href: index() },
            { title: 'Edit banner', href: index() },
        ],
    },
});

defineProps<{
    banner: BannerFormValues & { id: number };
    placements: PlacementOption[];
}>();
</script>

<template>
    <Head :title="`Edit ${banner.title}`" />

    <div class="flex flex-1 flex-col gap-4 p-4 md:p-6">
        <Heading :title="`Edit ${banner.title}`" />
        <BannerForm
            :action="update(banner.id)"
            :placements="placements"
            :initial="banner"
            submit-label="Save changes"
        />
    </div>
</template>
