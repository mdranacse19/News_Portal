<script setup lang="ts">
import { useFormGuard } from '@/composables/useUnsavedChanges';
import { useForm } from '@inertiajs/vue3';
import Checkbox from 'primevue/checkbox';
import InputText from 'primevue/inputtext';
import ToggleSwitch from 'primevue/toggleswitch';
import FormField from '@/components/content/FormField.vue';
import SettingsPanel from '@/components/settings/SettingsPanel.vue';
import { update } from '@/routes/site-settings';
import type { PlacementOption } from '@/types/monetization';
import type { AdsenseSettingsValues } from '@/types/settings';

const props = defineProps<{
    initial: AdsenseSettingsValues;
    editable: boolean;
    placements: PlacementOption[];
    pageTypes: string[];
}>();

const form = useForm({
    ...props.initial,
    slots: Object.fromEntries(
        props.placements.map((p) => [
            p.value,
            props.initial.slots[p.value] ?? null,
        ]),
    ),
});

const pageTypeLabels: Record<string, string> = {
    home: 'Homepage',
    article: 'Articles',
    category: 'Category & tag pages',
    gallery: 'Galleries',
    other: 'Other pages',
};

function error(key: string): string | undefined {
    return (form.errors as Record<string, string | undefined>)[key];
}

function submit(): void {
    form.put(update('adsense').url, { preserveScroll: true });
}

useFormGuard(form);
</script>

<template>
    <SettingsPanel
        title="Google AdSense"
        description="Load AdSense on chosen page types and map ad units to placements."
        icon="pi pi-google"
        :editable="editable"
        :processing="form.processing"
        @submit="submit"
    >
        <label class="flex items-center gap-3 text-sm">
            <ToggleSwitch v-model="form.enabled" />
            Enable AdSense
        </label>
        <FormField
            label="Publisher ID"
            input-id="publisher_id"
            :error="form.errors.publisher_id"
            hint="Looks like ca-pub-1234567890123456. The public site publishes the matching ads.txt file at /ads.txt automatically."
            help="In AdSense, open Account → Settings → Account information and copy the Publisher ID."
        >
            <InputText
                id="publisher_id"
                v-model="form.publisher_id"
                class="w-full font-mono"
                placeholder="ca-pub-"
            />
        </FormField>
        <label class="flex items-center gap-3 text-sm">
            <ToggleSwitch v-model="form.auto_ads" />
            Auto ads — let Google place additional ads
        </label>

        <fieldset class="space-y-2">
            <legend class="mb-1 text-sm font-medium">Load on</legend>
            <div class="flex flex-wrap gap-4">
                <label
                    v-for="type in pageTypes"
                    :key="type"
                    class="flex items-center gap-2 text-sm"
                >
                    <Checkbox v-model="form.page_types" :value="type" />
                    {{ pageTypeLabels[type] ?? type }}
                </label>
            </div>
        </fieldset>

        <fieldset class="space-y-2">
            <legend class="text-sm font-medium">Ad unit per placement</legend>
            <p class="text-xs text-muted-foreground">
                Optional. In AdSense go to Ads → By ad unit, create a display
                unit and copy its number (data-ad-slot). Each place on the site
                shows, in order: a live direct ad, then a live banner, then
                AdSense.
            </p>
            <div class="grid gap-3 md:grid-cols-2">
                <FormField
                    v-for="placement in placements"
                    :key="placement.value"
                    :label="placement.label"
                    :input-id="`slot-${placement.value}`"
                    :error="error(`slots.${placement.value}`)"
                >
                    <InputText
                        :id="`slot-${placement.value}`"
                        v-model="form.slots[placement.value]"
                        inputmode="numeric"
                        size="small"
                        class="w-full font-mono"
                    />
                </FormField>
            </div>
        </fieldset>
    </SettingsPanel>
</template>
