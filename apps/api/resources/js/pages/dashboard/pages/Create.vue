<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import PageForm from '@/components/pages/PageForm.vue';
import { emptyTranslations } from '@/composables/useTranslationsForm';
import { dashboard } from '@/routes';
import { index, store } from '@/routes/pages';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Site Pages', href: index() },
            { title: 'New page', href: index() },
        ],
    },
});

const initial = {
    is_active: true,
    show_in_footer: true,
    sort_order: 10,
    translations: emptyTranslations([
        'title',
        'slug',
        'body',
        'seo_description',
    ] as const),
};
</script>

<template>
    <Head title="New page" />

    <div class="admin-page">
        <Heading
            title="New page"
            description="A fixed page such as Advertise with us or Editorial policy."
        />
        <PageForm
            :action="store()"
            :initial="initial"
            submit-label="Create page"
        />
    </div>
</template>
