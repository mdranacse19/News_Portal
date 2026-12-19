<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import CategoryForm from '@/components/categories/CategoryForm.vue';
import Heading from '@/components/Heading.vue';
import { emptyTranslations } from '@/composables/useTranslationsForm';
import { dashboard } from '@/routes';
import { index, store } from '@/routes/categories';
import type { Option } from '@/types/content';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Categories', href: index() },
            { title: 'New category', href: index() },
        ],
    },
});

defineProps<{ parents: Option[] }>();

const initial = {
    parent_id: null,
    sort_order: 0,
    is_active: true,
    show_in_menu: true,
    color: null,
    translations: emptyTranslations([
        'name',
        'slug',
        'description',
        'seo_title',
        'seo_description',
    ] as const),
};
</script>

<template>
    <Head title="New category" />

    <div class="flex flex-1 flex-col gap-4 p-4 md:p-6">
        <Heading
            title="New category"
            description="Sections such as জাতীয়, আন্তর্জাতিক or Sport."
        />
        <CategoryForm
            :action="store()"
            :parents="parents"
            :initial="initial"
            submit-label="Create category"
        />
    </div>
</template>
