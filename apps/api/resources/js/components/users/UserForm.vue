<script setup lang="ts">
import { useFormGuard } from '@/composables/useUnsavedChanges';
import { Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import Button from 'primevue/button';
import InputText from 'primevue/inputtext';
import Message from 'primevue/message';
import Password from 'primevue/password';
import Select from 'primevue/select';
import ToggleSwitch from 'primevue/toggleswitch';
import { index as usersIndex } from '@/routes/users';

export type UserFormValues = {
    name: string;
    email: string;
    phone: string | null;
    is_active: boolean;
    role_id: number | null;
};

const props = withDefaults(
    defineProps<{
        action: { url: string; method: 'post' | 'put' | 'patch' };
        roles: { id: number; name: string }[];
        initial?: UserFormValues;
        isSelf?: boolean;
        passwordRequired?: boolean;
        submitLabel: string;
    }>(),
    {
        initial: () => ({
            name: '',
            email: '',
            phone: '',
            is_active: true,
            role_id: null,
        }),
        isSelf: false,
        passwordRequired: false,
    },
);

const form = useForm({
    ...props.initial,
    phone: props.initial.phone ?? '',
    password: '',
    password_confirmation: '',
    // Creating only: email a set-password link instead of typing a password.
    send_invite: props.passwordRequired,
    create_author: false,
});

const askPassword = computed(
    () => !props.passwordRequired || !form.send_invite,
);

function submit(): void {
    form.submit(props.action.method, props.action.url, {
        preserveScroll: true,
        onSuccess: () => form.reset('password', 'password_confirmation'),
    });
}

useFormGuard(form);
</script>

<template>
    <form class="admin-panel" @submit.prevent="submit">
        <div class="admin-panel__body grid gap-5 md:grid-cols-2">
            <div class="space-y-1.5">
                <label for="name" class="text-sm font-medium">Full name</label>
                <InputText
                    id="name"
                    v-model="form.name"
                    class="w-full"
                    autocomplete="name"
                    :invalid="!!form.errors.name"
                />
                <Message
                    v-if="form.errors.name"
                    severity="error"
                    variant="simple"
                    size="small"
                    >{{ form.errors.name }}</Message
                >
            </div>

            <div class="space-y-1.5">
                <label for="email" class="text-sm font-medium">Email</label>
                <InputText
                    id="email"
                    v-model="form.email"
                    type="email"
                    class="w-full"
                    autocomplete="email"
                    :invalid="!!form.errors.email"
                />
                <Message
                    v-if="form.errors.email"
                    severity="error"
                    variant="simple"
                    size="small"
                    >{{ form.errors.email }}</Message
                >
            </div>

            <div class="space-y-1.5">
                <label for="phone" class="text-sm font-medium">Phone</label>
                <InputText
                    id="phone"
                    v-model="form.phone"
                    class="w-full"
                    autocomplete="tel"
                />
                <Message
                    v-if="form.errors.phone"
                    severity="error"
                    variant="simple"
                    size="small"
                    >{{ form.errors.phone }}</Message
                >
            </div>

            <div class="space-y-1.5">
                <label for="role_id" class="text-sm font-medium">Role</label>
                <Select
                    v-model="form.role_id"
                    input-id="role_id"
                    :options="roles"
                    option-label="name"
                    option-value="id"
                    placeholder="Choose a role"
                    class="w-full"
                    :disabled="isSelf"
                    :invalid="!!form.errors.role_id"
                />
                <Message
                    v-if="isSelf"
                    severity="secondary"
                    variant="simple"
                    size="small"
                    >You cannot change your own role.</Message
                >
                <Message
                    v-if="form.errors.role_id"
                    severity="error"
                    variant="simple"
                    size="small"
                    >{{ form.errors.role_id }}</Message
                >
            </div>

            <div
                v-if="passwordRequired"
                class="space-y-3 rounded-lg border border-border p-3 md:col-span-2"
            >
                <label class="flex items-start gap-3 text-sm">
                    <ToggleSwitch v-model="form.send_invite" class="shrink-0" />
                    <span>
                        <span class="font-medium"
                            >Email an invitation to choose a password</span
                        >
                        <span class="block text-xs text-muted-foreground">
                            Recommended. You don't need to make up or share a
                            password; the link works for 60 minutes and can be
                            resent from the user's page.
                        </span>
                    </span>
                </label>
                <label class="flex items-start gap-3 text-sm">
                    <ToggleSwitch
                        v-model="form.create_author"
                        class="shrink-0"
                    />
                    <span>
                        <span class="font-medium"
                            >Create an author profile (byline)</span
                        >
                        <span class="block text-xs text-muted-foreground">
                            For reporters and writers: their stories can show
                            their name, photo and bio on the public site.
                        </span>
                    </span>
                </label>
            </div>

            <div v-if="askPassword" class="space-y-1.5">
                <label for="password" class="text-sm font-medium">
                    Password
                    <span
                        v-if="!passwordRequired"
                        class="font-normal text-muted-foreground"
                        >(leave blank to keep)</span
                    >
                </label>
                <Password
                    v-model="form.password"
                    input-id="password"
                    toggle-mask
                    fluid
                    autocomplete="new-password"
                    :invalid="!!form.errors.password"
                />
                <Message
                    v-if="form.errors.password"
                    severity="error"
                    variant="simple"
                    size="small"
                    >{{ form.errors.password }}</Message
                >
            </div>

            <div v-if="askPassword" class="space-y-1.5">
                <label for="password_confirmation" class="text-sm font-medium"
                    >Confirm password</label
                >
                <Password
                    v-model="form.password_confirmation"
                    input-id="password_confirmation"
                    :feedback="false"
                    toggle-mask
                    fluid
                    autocomplete="new-password"
                />
            </div>

            <div class="flex items-center gap-3 md:col-span-2">
                <ToggleSwitch
                    v-model="form.is_active"
                    input-id="is_active"
                    :disabled="isSelf"
                />
                <label for="is_active" class="text-sm">
                    Active — inactive accounts cannot sign in.
                </label>
            </div>
        </div>

        <footer class="admin-panel__footer">
            <Link :href="usersIndex()">
                <Button
                    type="button"
                    label="Cancel"
                    severity="secondary"
                    text
                />
            </Link>
            <Button
                type="submit"
                :label="submitLabel"
                icon="pi pi-check"
                :loading="form.processing"
            />
        </footer>
    </form>
</template>
