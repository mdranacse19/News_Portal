<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import DatePicker from 'primevue/datepicker';
import Select from 'primevue/select';
import ToggleSwitch from 'primevue/toggleswitch';
import { computed } from 'vue';
import FormField from '@/components/content/FormField.vue';
import { newsroomTimeZoneLabel } from '@/lib/datetime';

/**
 * Shared "when and for whom" fields of banners and ads: active switch,
 * language and an optional start/end window.
 */
defineProps<{ errors: Record<string, string | undefined> }>();

const isActive = defineModel<boolean>('isActive', { required: true });
const locale = defineModel<string | null>('locale', { required: true });
const startsAt = defineModel<Date | null>('startsAt', { required: true });
const endsAt = defineModel<Date | null>('endsAt', { required: true });

const page = usePage();
const locales = computed(() =>
    page.props.content.locales.map((value) => ({
        value,
        label: page.props.content.localeNames[value] ?? value,
    })),
);
</script>

<template>
    <div class="space-y-4">
        <label class="flex items-center gap-3 text-sm">
            <ToggleSwitch v-model="isActive" />
            Active
        </label>
        <FormField
            label="Language"
            input-id="locale"
            :error="errors.locale"
            hint="Leave empty to show in every language."
        >
            <Select
                v-model="locale"
                input-id="locale"
                :options="locales"
                option-label="label"
                option-value="value"
                placeholder="All languages"
                show-clear
                class="w-full"
            />
        </FormField>
        <FormField
            label="Starts"
            input-id="starts_at"
            :error="errors.starts_at"
            :hint="`${newsroomTimeZoneLabel()}. Leave both empty to always show.`"
        >
            <DatePicker
                v-model="startsAt"
                input-id="starts_at"
                show-time
                hour-format="24"
                show-icon
                show-button-bar
                fluid
            />
        </FormField>
        <FormField label="Ends" input-id="ends_at" :error="errors.ends_at">
            <DatePicker
                v-model="endsAt"
                input-id="ends_at"
                show-time
                hour-format="24"
                :min-date="startsAt ?? undefined"
                show-icon
                show-button-bar
                fluid
            />
        </FormField>
    </div>
</template>
