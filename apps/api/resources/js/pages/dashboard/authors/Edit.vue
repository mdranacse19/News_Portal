<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import AuthorForm from '@/components/authors/AuthorForm.vue';
import type { AuthorFormValues } from '@/components/authors/AuthorForm.vue';
import Heading from '@/components/Heading.vue';
import { dashboard } from '@/routes';
import { index, update } from '@/routes/authors';
import type { MediaItem, Option } from '@/types/content';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Authors', href: index() },
            { title: 'Edit author', href: index() },
        ],
    },
});

const props = defineProps<{
    author: AuthorFormValues & { id: number; photo: MediaItem | null };
    users: Option[];
    networks: string[];
}>();

const name =
    Object.values(props.author.translations).find((t) => t.name)?.name ??
    `Author #${props.author.id}`;
</script>

<template>
    <Head :title="`Edit ${name}`" />

    <div class="flex flex-1 flex-col gap-4 p-4 md:p-6">
        <Heading :title="`Edit ${name}`" />
        <AuthorForm
            :action="update(author.id)"
            :users="users"
            :networks="networks"
            :initial="author"
            :photo="author.photo"
            submit-label="Save changes"
        />
    </div>
</template>
