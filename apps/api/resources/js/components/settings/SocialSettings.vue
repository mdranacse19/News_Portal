<script setup lang="ts">
import { useFormGuard } from '@/composables/useUnsavedChanges';
import { useForm } from '@inertiajs/vue3';
import InputText from 'primevue/inputtext';
import ToggleSwitch from 'primevue/toggleswitch';
import FormField from '@/components/content/FormField.vue';
import SettingsPanel from '@/components/settings/SettingsPanel.vue';
import { update } from '@/routes/site-settings';
import type { SocialSettingsValues } from '@/types/settings';

const props = defineProps<{
    initial: SocialSettingsValues;
    editable: boolean;
}>();

const form = useForm({ ...props.initial });

const networks = [
    { key: 'facebook_url', label: 'Facebook page' },
    { key: 'x_url', label: 'X (Twitter)' },
    { key: 'youtube_url', label: 'YouTube channel' },
    { key: 'instagram_url', label: 'Instagram' },
    { key: 'linkedin_url', label: 'LinkedIn' },
] as const;

const urlPlaceholder = 'https://';

function submit(): void {
    form.put(update('social').url, { preserveScroll: true });
}

useFormGuard(form);
</script>

<template>
    <SettingsPanel
        title="Social"
        description="Links shown in the site footer."
        icon="pi pi-share-alt"
        :editable="editable"
        :processing="form.processing"
        @submit="submit"
    >
        <div class="grid gap-4 md:grid-cols-2">
            <FormField
                v-for="network in networks"
                :key="network.key"
                :label="network.label"
                :input-id="network.key"
                :error="form.errors[network.key]"
            >
                <InputText
                    :id="network.key"
                    v-model="form[network.key]"
                    type="url"
                    class="w-full"
                    :placeholder="urlPlaceholder"
                />
            </FormField>
        </div>
        <label class="flex items-center gap-3 text-sm">
            <ToggleSwitch v-model="form.facebook_page_embed" />
            Show the Facebook page widget on the homepage (needs the Facebook
            page link)
        </label>
    </SettingsPanel>
</template>
