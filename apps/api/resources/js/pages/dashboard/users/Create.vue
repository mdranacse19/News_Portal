<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import UserForm from '@/components/users/UserForm.vue';
import { dashboard } from '@/routes';
import { create, index, store } from '@/routes/users';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Users', href: index() },
            { title: 'New user', href: create() },
        ],
    },
});

defineProps<{
    roles: { id: number; name: string }[];
}>();
</script>

<template>
    <Head title="New user" />

    <div class="admin-page">
        <Heading
            title="New user"
            description="Newsroom accounts are created here; there is no public sign-up."
        />
        <UserForm
            :action="store()"
            :roles="roles"
            password-required
            submit-label="Create user"
        />
    </div>
</template>
