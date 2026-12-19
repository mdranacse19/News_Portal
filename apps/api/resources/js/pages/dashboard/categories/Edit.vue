<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import CategoryForm from '@/components/categories/CategoryForm.vue';
import type { CategoryFormValues } from '@/components/categories/CategoryForm.vue';
import Heading from '@/components/Heading.vue';
import { dashboard } from '@/routes';
import { index, update } from '@/routes/categories';
import type { Option } from '@/types/content';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Categories', href: index() },
            { title: 'Edit category', href: index() },
        ],
    },
});

const props = defineProps<{
    category: CategoryFormValues & { id: number };
    parents: Option[];
}>();

const title =
    Object.values(props.category.translations).find((t) => t.name)?.name ??
    `Category #${props.category.id}`;
</script>

<template>
    <Head :title="`Edit ${title}`" />

    <div class="flex flex-1 flex-col gap-4 p-4 md:p-6">
        <Heading :title="`Edit ${title}`" />
        <CategoryForm
            :action="update(category.id)"
            :parents="parents"
            :initial="category"
            submit-label="Save changes"
        />
    </div>
</template>
