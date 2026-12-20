<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import PageForm from '@/components/pages/PageForm.vue';
import type { PageFormValues } from '@/components/pages/PageForm.vue';
import { dashboard } from '@/routes';
import { index, update } from '@/routes/pages';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Site Pages', href: index() },
            { title: 'Edit page', href: index() },
        ],
    },
});

const props = defineProps<{
    page: PageFormValues & { id: number; key: string | null };
}>();

const title =
    Object.values(props.page.translations).find((t) => t.title)?.title ??
    `Page #${props.page.id}`;
</script>

<template>
    <Head :title="`Edit ${title}`" />

    <div class="admin-page">
        <Heading :title="`Edit ${title}`" />
        <PageForm
            :action="update(page.id)"
            :initial="page"
            submit-label="Save changes"
        />
    </div>
</template>
