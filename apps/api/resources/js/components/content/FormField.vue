<script setup lang="ts">
import Message from 'primevue/message';
import HelpTip from '@/components/content/HelpTip.vue';

defineProps<{
    label: string;
    inputId?: string;
    error?: string;
    hint?: string;
    /** Longer explanation of the term, shown from a "?" next to the label. */
    help?: string;
}>();
</script>

<template>
    <div class="space-y-1.5">
        <div class="flex items-center gap-1.5">
            <label :for="inputId" class="block text-sm font-medium">{{
                label
            }}</label>
            <HelpTip v-if="help" :text="help" />
        </div>
        <slot />
        <Message v-if="error" severity="error" variant="simple" size="small">{{
            error
        }}</Message>
        <p v-else-if="hint" class="text-xs text-muted-foreground">{{ hint }}</p>
    </div>
</template>
