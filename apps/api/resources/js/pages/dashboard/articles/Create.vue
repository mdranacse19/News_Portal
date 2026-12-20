<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import ArticleForm from '@/components/articles/ArticleForm.vue';
import type { ArticleFormValues } from '@/components/articles/ArticleForm.vue';
import Heading from '@/components/Heading.vue';
import { useContentLanguages } from '@/composables/useContentLanguages';
import { emptyTranslations } from '@/composables/useTranslationsForm';
import { dashboard } from '@/routes';
import { index, store } from '@/routes/articles';
import type { Option, StatusOption } from '@/types/content';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Articles', href: index() },
            { title: 'New article', href: index() },
        ],
    },
});

const props = defineProps<{
    statuses: StatusOption[];
    categories: Option[];
    authors: Option[];
    can: {
        publish: boolean;
        feature: boolean;
        create_tags: boolean;
        upload_media: boolean;
    };
    defaults: { author_id: number | null };
}>();

const { listLabel: languageList } = useContentLanguages();

const initial: ArticleFormValues = {
    status: 'draft',
    publish_at: null,
    category_id: null,
    author_id: props.defaults.author_id,
    tags: [],
    is_featured: false,
    is_breaking: false,
    featured_media_id: null,
    featured_media: null,
    video_url: null,
    video_media_id: null,
    video_media: null,
    translations: emptyTranslations([
        'title',
        'slug',
        'kicker',
        'summary',
        'body',
        'seo_title',
        'seo_description',
    ] as const),
};
</script>

<template>
    <Head title="New article" />

    <div class="admin-page">
        <Heading
            title="New article"
            :description="`Write in ${languageList}. Leave a language completely empty to skip it; a language needs a headline to be saved.`"
        />
        <ArticleForm
            :action="store()"
            :initial="initial"
            :statuses="statuses"
            :categories="categories"
            :authors="authors"
            :can="can"
        />
    </div>
</template>
