<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import type { TreeNode } from 'primevue/treenode';
import Heading from '@/components/Heading.vue';
import RoleForm from '@/components/roles/RoleForm.vue';
import { dashboard } from '@/routes';
import { create, index, store } from '@/routes/roles';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Roles & Permissions', href: index() },
            { title: 'New role', href: create() },
        ],
    },
});

defineProps<{
    allPermissions: TreeNode[];
}>();
</script>

<template>
    <Head title="New role" />

    <div class="flex flex-1 flex-col gap-4 p-4 md:p-6">
        <Heading
            title="New role"
            description="Give the role a name and choose what its users may do."
        />
        <RoleForm
            :action="store()"
            :all-permissions="allPermissions"
            submit-label="Create role"
        />
    </div>
</template>
