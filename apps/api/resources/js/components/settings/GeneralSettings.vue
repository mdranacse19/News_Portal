<script setup lang="ts">
import { useFormGuard } from '@/composables/useUnsavedChanges';
import { useForm, usePage } from '@inertiajs/vue3';
import InputText from 'primevue/inputtext';
import { computed } from 'vue';
import FormField from '@/components/content/FormField.vue';
import SettingsPanel from '@/components/settings/SettingsPanel.vue';
import { update } from '@/routes/site-settings';
import type { GeneralSettingsValues } from '@/types/settings';

const props = defineProps<{
    initial: GeneralSettingsValues;
    editable: boolean;
}>();

const page = usePage();
const locales = computed(() => page.props.content.locales);
const localeNames = computed(() => page.props.content.localeNames);

const form = useForm({
    ...props.initial,
    support_hours_localized: Object.fromEntries(
        page.props.content.locales.map((locale) => [
            locale,
            props.initial.support_hours_localized?.[locale] ??
                (locale === page.props.content.defaultLocale
                    ? props.initial.support_hours
                    : null),
        ]),
    ),
});

function submit(): void {
    form.transform((data) => ({
        ...data,
        support_hours:
            data.support_hours_localized[page.props.content.defaultLocale] ||
            Object.values(data.support_hours_localized).find(Boolean) ||
            null,
    })).put(update('general').url, { preserveScroll: true });
}

useFormGuard(form);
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
                v-for="locale in locales"
                :key="locale"
                :label="`Opening hours (${localeNames[locale] ?? locale})`"
                :input-id="`support_hours-${locale}`"
                :error="
                    (form.errors as Record<string, string | undefined>)[
                        `support_hours_localized.${locale}`
                    ]
                "
                hint="Shown on the Contact page in this language, e.g. Sat–Thu, 9am–6pm."
            >
                <InputText
                    :id="`support_hours-${locale}`"
                    v-model="form.support_hours_localized[locale]"
                    class="w-full"
                    :lang="locale"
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
