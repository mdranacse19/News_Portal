<script setup lang="ts">
import { computed } from 'vue';

const props = defineProps<{
    original: string | null | undefined;
    current: string | null | undefined;
}>();

const changed = computed(
    () => !!props.original && (props.current ?? '') !== props.original,
);
</script>

<template>
    <p
        v-if="changed"
        class="mt-1 flex items-start gap-1 text-xs text-amber-700 dark:text-amber-400"
    >
        <i class="pi pi-info-circle mt-0.5 text-[11px]" />
        <span>
            The address changes from /{{ original }}. Old links keep working:
            visitors are sent on to the new address.
        </span>
    </p>
</template>
