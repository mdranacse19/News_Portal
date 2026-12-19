<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import GalleryForm from '@/components/galleries/GalleryForm.vue';
import type {
    GalleryFormValues,
    GalleryType,
} from '@/components/galleries/GalleryForm.vue';
import Heading from '@/components/Heading.vue';
import { emptyTranslations } from '@/composables/useTranslationsForm';
import { dashboard } from '@/routes';
import { index, store } from '@/routes/galleries';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Galleries', href: index() },
            { title: 'New gallery', href: index() },
        ],
    },
});

const props = defineProps<{ type: GalleryType }>();

const initial: GalleryFormValues = {
    type: props.type,
    cover_media_id: null,
    cover: null,
    status: 'draft',
    published_at: null,
    is_featured: false,
    translations: emptyTranslations(['title', 'slug', 'description'] as const),
    items: [],
};

const title =
    props.type === 'photo' ? 'New photo gallery' : 'New video gallery';
</script>

<template>
    <Head :title="title" />

    <div class="flex flex-1 flex-col gap-4 p-4 md:p-6">
        <Heading
            :title="title"
            :description="
                type === 'photo'
                    ? 'A photo story from the media library.'
                    : 'YouTube, Facebook or uploaded videos.'
            "
        />
        <GalleryForm
            :action="store()"
            :initial="initial"
            submit-label="Create gallery"
        />
    </div>
</template>
