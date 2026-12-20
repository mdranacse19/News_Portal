<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import Button from 'primevue/button';
import { useConfirm } from 'primevue/useconfirm';
import Heading from '@/components/Heading.vue';
import UserForm from '@/components/users/UserForm.vue';
import { dashboard } from '@/routes';
import { edit as editAuthor } from '@/routes/authors';
import { author, index, invite, update } from '@/routes/users';
import { reset as resetTwoFactor } from '@/routes/users/two-factor';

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
        has_second_factor: boolean;
        author: { id: number; name: string | null } | null;
    };
    roles: { id: number; name: string }[];
    can: { reset_two_factor: boolean; create_author: boolean };
}>();

const confirm = useConfirm();

function confirmReset(): void {
    confirm.require({
        header: `Reset ${props.user.name}'s two-factor sign-in?`,
        message:
            'Their authenticator app and passkeys stop working. At their next sign-in they sign in with their password and set up a new one. Use this when they lost their phone or security key.',
        icon: 'pi pi-shield',
        acceptProps: { label: 'Reset two-factor', severity: 'danger' },
        rejectProps: { label: 'Cancel', severity: 'secondary', text: true },
        accept: () =>
            router.post(
                resetTwoFactor(props.user.id).url,
                {},
                { preserveScroll: true },
            ),
    });
}

function sendLink(): void {
    confirm.require({
        header: 'Email a password link?',
        message: `${props.user.email} gets a link to choose a new password. Their current password keeps working until they do.`,
        icon: 'pi pi-envelope',
        acceptProps: { label: 'Send link' },
        rejectProps: { label: 'Cancel', severity: 'secondary', text: true },
        accept: () =>
            router.post(
                invite(props.user.id).url,
                {},
                { preserveScroll: true },
            ),
    });
}
</script>

<template>
    <Head :title="`Edit ${user.name}`" />

    <div class="admin-page">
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

        <section class="admin-panel">
            <header class="admin-panel__head">
                <div>
                    <h2>Sign-in and byline</h2>
                    <p>
                        Help this person get in, and link their stories to them.
                    </p>
                </div>
            </header>
            <div class="admin-panel__body divide-y divide-border">
                <div
                    class="flex flex-wrap items-center justify-between gap-3 pb-4"
                >
                    <div class="text-sm">
                        <p class="font-medium">Password</p>
                        <p class="text-muted-foreground">
                            Forgot it? Email a link so they choose a new one
                            themselves.
                        </p>
                    </div>
                    <Button
                        label="Email password link"
                        icon="pi pi-envelope"
                        severity="secondary"
                        outlined
                        size="small"
                        @click="sendLink"
                    />
                </div>

                <div
                    class="flex flex-wrap items-center justify-between gap-3 py-4"
                >
                    <div class="text-sm">
                        <p class="font-medium">Two-factor sign-in</p>
                        <p class="text-muted-foreground">
                            {{
                                user.has_second_factor
                                    ? 'Set up (authenticator app or passkey).'
                                    : 'Not set up yet.'
                            }}
                            <template v-if="user.is_self">
                                Manage your own under Settings → Security.
                            </template>
                        </p>
                    </div>
                    <Button
                        v-if="can.reset_two_factor && user.has_second_factor"
                        label="Reset two-factor"
                        icon="pi pi-shield"
                        severity="danger"
                        outlined
                        size="small"
                        @click="confirmReset"
                    />
                </div>

                <div
                    class="flex flex-wrap items-center justify-between gap-3 pt-4"
                >
                    <div class="text-sm">
                        <p class="font-medium">Author profile (byline)</p>
                        <p class="text-muted-foreground">
                            {{
                                user.author
                                    ? `Linked to “${user.author.name ?? 'author'}”. New stories they write use it as the byline.`
                                    : 'None yet. Without one, their stories show no byline unless an editor picks an author.'
                            }}
                        </p>
                    </div>
                    <Link v-if="user.author" :href="editAuthor(user.author.id)">
                        <Button
                            label="Edit author profile"
                            icon="pi pi-user-edit"
                            severity="secondary"
                            outlined
                            size="small"
                        />
                    </Link>
                    <Button
                        v-else-if="can.create_author"
                        label="Create author profile"
                        icon="pi pi-user-plus"
                        severity="secondary"
                        outlined
                        size="small"
                        @click="router.post(author(user.id).url)"
                    />
                </div>
            </div>
        </section>
    </div>
</template>
