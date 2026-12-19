<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import UserForm from '@/components/users/UserForm.vue';
import { dashboard } from '@/routes';
import { index, update } from '@/routes/users';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Users', href: index() },
            { title: 'Edit user', href: index() },
        ],
    },
});

const props = defineProps<{
    user: {
        id: number;
        name: string;
        email: string;
        phone: string | null;
        is_active: boolean;
        role_id: number | null;
        is_self: boolean;
    };
    roles: { id: number; name: string }[];
}>();
</script>

<template>
    <Head :title="`Edit ${user.name}`" />

    <div class="flex flex-1 flex-col gap-4 p-4 md:p-6">
        <Heading :title="`Edit ${user.name}`" :description="user.email" />
        <UserForm
            :action="update(props.user.id)"
            :roles="roles"
            :initial="{
                name: user.name,
                email: user.email,
                phone: user.phone,
                is_active: user.is_active,
                role_id: user.role_id,
            }"
            :is-self="user.is_self"
            submit-label="Save changes"
        />
    </div>
</template>
