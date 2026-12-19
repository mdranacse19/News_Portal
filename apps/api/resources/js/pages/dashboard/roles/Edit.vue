<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import type { TreeNode } from 'primevue/treenode';
import Heading from '@/components/Heading.vue';
import RoleForm from '@/components/roles/RoleForm.vue';
import { dashboard } from '@/routes';
import { index, update } from '@/routes/roles';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Roles & Permissions', href: index() },
            { title: 'Edit role', href: index() },
        ],
    },
});

const props = defineProps<{
    role: {
        id: number;
        name: string;
        description: string | null;
        name_editable: boolean;
    };
    rolePermissions: Record<
        string,
        { checked: boolean; partialChecked: boolean }
    >;
    allPermissions: TreeNode[];
    readOnly: boolean;
}>();
</script>

<template>
    <Head :title="readOnly ? 'View role' : 'Edit role'" />

    <div class="flex flex-1 flex-col gap-4 p-4 md:p-6">
        <Heading
            :title="
                readOnly ? `View role: ${role.name}` : `Edit role: ${role.name}`
            "
            description="Changes apply to every user with this role immediately."
        />
        <RoleForm
            :action="update(props.role.id)"
            :all-permissions="allPermissions"
            :initial="{ roleName: role.name, description: role.description }"
            :role-permissions="rolePermissions"
            :read-only="readOnly"
            :name-editable="role.name_editable"
            submit-label="Save changes"
        />
    </div>
</template>
