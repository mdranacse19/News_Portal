<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import GalleryForm from '@/components/galleries/GalleryForm.vue';
import type { GalleryFormValues } from '@/components/galleries/GalleryForm.vue';
import Heading from '@/components/Heading.vue';
import { dashboard } from '@/routes';
import { index, update } from '@/routes/galleries';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Galleries', href: index() },
            { title: 'Edit gallery', href: index() },
        ],
    },
});

const props = defineProps<{
    gallery: GalleryFormValues & { id: number };
}>();

const name =
    Object.values(props.gallery.translations).find((t) => t.title)?.title ??
    `Gallery #${props.gallery.id}`;
</script>

<template>
    <Head :title="`Edit ${name}`" />

    <div class="flex flex-1 flex-col gap-4 p-4 md:p-6">
        <Heading :title="`Edit ${name}`" />
        <GalleryForm
            :action="update(gallery.id)"
            :initial="gallery"
            submit-label="Save changes"
        />
    </div>
</template>
