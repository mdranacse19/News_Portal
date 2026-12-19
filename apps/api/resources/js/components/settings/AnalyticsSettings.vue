<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import InputText from 'primevue/inputtext';
import ToggleSwitch from 'primevue/toggleswitch';
import FormField from '@/components/content/FormField.vue';
import SettingsPanel from '@/components/settings/SettingsPanel.vue';
import { update } from '@/routes/site-settings';
import type { AnalyticsSettingsValues } from '@/types/settings';

const props = defineProps<{
    initial: AnalyticsSettingsValues;
    editable: boolean;
}>();

const form = useForm({ ...props.initial });

function submit(): void {
    form.transform((data) => ({
        ...data,
        ga4_id: data.ga4_id?.trim().toUpperCase() || null,
        gtm_id: data.gtm_id?.trim().toUpperCase() || null,
    })).put(update('analytics').url, { preserveScroll: true });
}
</script>

<template>
    <SettingsPanel
        title="Analytics"
        description="Google Analytics 4 and Google Tag Manager."
        icon="pi pi-chart-line"
        :editable="editable"
        :processing="form.processing"
        @submit="submit"
    >
        <div class="grid gap-4 md:grid-cols-2">
            <FormField
                label="GA4 measurement ID"
                input-id="ga4_id"
                :error="form.errors.ga4_id"
                hint="Looks like G-XXXXXXXXXX."
            >
                <InputText
                    id="ga4_id"
                    v-model="form.ga4_id"
                    class="w-full font-mono"
                    placeholder="G-"
                />
            </FormField>
            <FormField
                label="Tag Manager container ID"
                input-id="gtm_id"
                :error="form.errors.gtm_id"
                hint="Optional. Looks like GTM-XXXXXXX."
            >
                <InputText
                    id="gtm_id"
                    v-model="form.gtm_id"
                    class="w-full font-mono"
                    placeholder="GTM-"
                />
            </FormField>
        </div>
        <label class="flex items-start gap-3 text-sm">
            <ToggleSwitch v-model="form.require_consent" />
            <span>
                Ask readers for cookie consent first
                <span class="block text-xs text-muted-foreground"
                    >Analytics, AdSense and third-party ads load only after the
                    reader accepts (Google Consent Mode v2).</span
                >
            </span>
        </label>
    </SettingsPanel>
</template>
