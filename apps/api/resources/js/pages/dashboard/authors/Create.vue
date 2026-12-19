<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import AuthorForm from '@/components/authors/AuthorForm.vue';
import Heading from '@/components/Heading.vue';
import { emptyTranslations } from '@/composables/useTranslationsForm';
import { dashboard } from '@/routes';
import { index, store } from '@/routes/authors';
import type { Option } from '@/types/content';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Authors', href: index() },
            { title: 'New author', href: index() },
        ],
    },
});

defineProps<{ users: Option[]; networks: string[] }>();

const initial = {
    user_id: null,
    photo_media_id: null,
    email: null,
    is_active: true,
    social: {},
    translations: emptyTranslations([
        'name',
        'slug',
        'designation',
        'bio',
    ] as const),
};
</script>

<template>
    <Head title="New author" />

    <div class="flex flex-1 flex-col gap-4 p-4 md:p-6">
        <Heading
            title="New author"
            description="Reporters, correspondents and columnists."
        />
        <AuthorForm
            :action="store()"
            :users="users"
            :networks="networks"
            :initial="initial"
            submit-label="Create author"
        />
    </div>
</template>
