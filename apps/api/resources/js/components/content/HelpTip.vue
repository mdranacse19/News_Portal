<script setup lang="ts">
/** A small "?" that explains a term on hover or keyboard focus. */
defineProps<{ text: string }>();
</script>

<template>
    <button
        v-tooltip.top="text"
        type="button"
        class="inline-flex size-4 shrink-0 items-center justify-center rounded-full border border-border align-middle text-[10px] leading-none font-semibold text-muted-foreground transition hover:border-foreground/40 hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
        :aria-label="text"
    >
        ?
    </button>
</template>
