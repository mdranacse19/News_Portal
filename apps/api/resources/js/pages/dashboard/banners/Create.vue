<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import BannerForm from '@/components/monetization/BannerForm.vue';
import { dashboard } from '@/routes';
import { index, store } from '@/routes/banners';
import type { BannerFormValues, PlacementOption } from '@/types/monetization';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Banners', href: index() },
            { title: 'New banner', href: index() },
        ],
    },
});

defineProps<{ placements: PlacementOption[] }>();

const initial: BannerFormValues = {
    title: '',
    placement: null,
    media_file_id: null,
    media: null,
    link_url: null,
    open_in_new_tab: false,
    locale: null,
    starts_at: null,
    ends_at: null,
    is_active: true,
    sort_order: 0,
};
</script>

<template>
    <Head title="New banner" />

    <div class="flex flex-1 flex-col gap-4 p-4 md:p-6">
        <Heading
            title="New banner"
            description="Promote your own campaigns, events or sections."
        />
        <BannerForm
            :action="store()"
            :placements="placements"
            :initial="initial"
            submit-label="Create banner"
        />
    </div>
</template>
