<script setup lang="ts">
import { computed } from 'vue';
import { useLoader } from '@/composables/useLoader';
import { cn } from '@/lib/utils';
import type { SpinnerStyle } from '@/types/content';

type Props = {
    /** Defaults to the style chosen in Appearance Studio. */
    variant?: SpinnerStyle;
    size?: 'xs' | 'sm' | 'md' | 'lg';
    label?: string;
    class?: string;
};

const props = withDefaults(defineProps<Props>(), {
    variant: undefined,
    size: 'sm',
    label: 'Loading',
    class: undefined,
});

const { spinnerStyle } = useLoader();
const style = computed(() => props.variant ?? spinnerStyle.value);
</script>

<template>
    <span
        role="status"
        :class="
            cn(
                'ld-spinner',
                `ld-spinner--${style}`,
                `ld-spinner--${size}`,
                props.class,
            )
        "
    >
        <template v-if="style === 'dots'"> <i /><i /><i /> </template>
        <span class="sr-only">{{ label }}</span>
    </span>
</template>
