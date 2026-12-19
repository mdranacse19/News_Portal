<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import InputText from 'primevue/inputtext';
import FormField from '@/components/content/FormField.vue';
import SettingsPanel from '@/components/settings/SettingsPanel.vue';
import { update } from '@/routes/site-settings';
import type { GeneralSettingsValues } from '@/types/settings';

const props = defineProps<{
    initial: GeneralSettingsValues;
    editable: boolean;
}>();

const form = useForm({ ...props.initial });

function submit(): void {
    form.put(update('general').url, { preserveScroll: true });
}
</script>

<template>
    <SettingsPanel
        title="General"
        description="Public contact details and where reader messages are forwarded."
        icon="pi pi-cog"
        :editable="editable"
        :processing="form.processing"
        @submit="submit"
    >
        <div class="grid gap-4 md:grid-cols-2">
            <FormField
                label="Public contact email"
                input-id="contact_email"
                :error="form.errors.contact_email"
            >
                <InputText
                    id="contact_email"
                    v-model="form.contact_email"
                    type="email"
                    class="w-full"
                />
            </FormField>
            <FormField
                label="Public phone"
                input-id="contact_phone"
                :error="form.errors.contact_phone"
            >
                <InputText
                    id="contact_phone"
                    v-model="form.contact_phone"
                    type="tel"
                    class="w-full"
                />
            </FormField>
        </div>
        <div class="grid gap-4 md:grid-cols-2">
            <FormField
                label="Support hours"
                input-id="support_hours"
                :error="form.errors.support_hours"
                hint="Shown on the contact page, e.g. Sat–Thu, 9am–6pm."
            >
                <InputText
                    id="support_hours"
                    v-model="form.support_hours"
                    class="w-full"
                />
            </FormField>
            <FormField
                label="Chat link"
                input-id="chat_url"
                :error="form.errors.chat_url"
                hint="Optional secure link readers can open to chat, such as a WhatsApp (wa.me) or Messenger (m.me) link."
            >
                <InputText
                    id="chat_url"
                    v-model="form.chat_url"
                    type="url"
                    class="w-full"
                />
            </FormField>
        </div>
        <FormField
            label="Notify on new contact message"
            input-id="notify_email"
            :error="form.errors.notify_email"
            hint="Each message from the contact page is emailed here. Leave empty to only use the inbox."
        >
            <InputText
                id="notify_email"
                v-model="form.notify_email"
                type="email"
                class="w-full"
            />
        </FormField>
    </SettingsPanel>
</template>
