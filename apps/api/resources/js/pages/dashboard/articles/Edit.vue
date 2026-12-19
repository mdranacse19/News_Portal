<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import ArticleForm from '@/components/articles/ArticleForm.vue';
import type {
    ArticleFormValues,
    Revision,
} from '@/components/articles/ArticleForm.vue';
import Heading from '@/components/Heading.vue';
import { dashboard } from '@/routes';
import { index, update } from '@/routes/articles';
import type { Option, StatusOption } from '@/types/content';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Articles', href: index() },
            { title: 'Edit article', href: index() },
        ],
    },
});

const props = defineProps<{
    article: ArticleFormValues & {
        id: number;
        published_at: string | null;
        updated_at: string | null;
        reading_time: number;
        view_count: number;
        creator: string | null;
        can_delete: boolean;
    };
    revisions: Revision[];
    statuses: StatusOption[];
    categories: Option[];
    authors: Option[];
    can: {
        publish: boolean;
        feature: boolean;
        create_tags: boolean;
        upload_media: boolean;
    };
}>();

function headline(): string {
    return (
        Object.values(props.article.translations).find((t) => t.title)?.title ??
        `Article #${props.article.id}`
    );
}
</script>

<template>
    <Head :title="headline()" />

    <div class="flex flex-1 flex-col gap-4 p-4 md:p-6">
        <Heading :title="headline()" />
        <!-- Remount after each save so the form shows the stored (sanitised) version. -->
        <ArticleForm
            :key="article.updated_at ?? article.id"
            :action="update(article.id)"
            :initial="article"
            :article="article"
            :revisions="revisions"
            :statuses="statuses"
            :categories="categories"
            :authors="authors"
            :can="can"
            submit-label="Save changes"
        />
    </div>
</template>
