<script setup lang="ts">
import { computed } from 'vue';
import { useAdminNavigation } from '@/composables/useAdminNavigation';
import { useCurrentUrl } from '@/composables/useCurrentUrl';

type Props = {
    title: string;
    description?: string;
    /** Small label above the title; defaults to the current navigation section. */
    eyebrow?: string | false;
    variant?: 'default' | 'small';
    as?: 'h1' | 'h2';
};

const props = withDefaults(defineProps<Props>(), {
    variant: 'default',
    eyebrow: undefined,
    description: undefined,
    as: undefined,
});

const { items } = useAdminNavigation();
const { isCurrentUrl, isCurrentOrParentUrl } = useCurrentUrl();

const section = computed(() => {
    if (props.eyebrow === false || props.variant === 'small') {
        return null;
    }

    if (props.eyebrow) {
        return props.eyebrow;
    }

    const match = items.value.find((item) =>
        item.exact ? isCurrentUrl(item.href) : isCurrentOrParentUrl(item.href),
    );

    return match && match.title !== props.title ? match.title : null;
});
</script>

<template>
    <header v-if="variant === 'small'">
        <component :is="as ?? 'h2'" class="mb-0.5 text-base font-semibold">
            {{ title }}
        </component>
        <p v-if="description" class="text-sm text-muted-foreground">
            {{ description }}
        </p>
    </header>
    <header v-else class="min-w-0">
        <p v-if="section" class="page-header__eyebrow mb-1">
            {{ section }}
        </p>
        <component :is="as ?? 'h1'" class="page-header__title">
            {{ title }}
        </component>
        <p v-if="description" class="page-header__description">
            {{ description }}
        </p>
    </header>
</template>
