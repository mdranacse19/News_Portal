<script setup lang="ts">
import { Head, usePage } from '@inertiajs/vue3';
import { Users } from '@lucide/vue';
import { dashboard } from '@/routes';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Dashboard',
                href: dashboard(),
            },
        ],
    },
});

defineProps<{
    stats: { users: number };
}>();

const page = usePage();
</script>

<template>
    <Head title="Dashboard" />

    <div class="flex h-full flex-1 flex-col gap-4 p-4 md:p-6">
        <div>
            <h1 class="text-xl font-semibold tracking-tight">
                Welcome back, {{ page.props.auth.user.name }}
            </h1>
            <p class="text-sm text-muted-foreground">
                {{ page.props.auth.roles.join(', ') || 'No role assigned' }}
            </p>
        </div>

        <div class="grid auto-rows-min gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="admin-panel">
                <div class="admin-panel__body flex items-center gap-4">
                    <span class="admin-panel__badge"
                        ><Users class="size-4"
                    /></span>
                    <div>
                        <p class="text-xs text-muted-foreground">
                            Staff accounts
                        </p>
                        <p
                            class="text-2xl font-semibold tabular-nums"
                            data-test="stat-users"
                        >
                            {{ stats.users }}
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
