<script setup lang="ts">
import type { SpinnerStyle } from '~/types/api';

/** The spinner chosen in the admin; takes the colour of the surrounding text. */
const props = withDefaults(
    defineProps<{
        variant?: SpinnerStyle;
        size?: 'xs' | 'sm' | 'md' | 'lg';
        label?: string;
    }>(),
    { variant: undefined, size: 'sm', label: undefined },
);

const { t } = useI18n();
const { spinnerStyle } = useLoader();
const style = computed(() => props.variant ?? spinnerStyle.value);
</script>

<template>
    <span role="status" class="ld-spinner" :class="[`ld-spinner--${style}`, `ld-spinner--${size}`]">
        <template v-if="style === 'dots'"><i /><i /><i /></template>
        <span class="sr-only">{{ label ?? t('site.loading') }}</span>
    </span>
</template>
