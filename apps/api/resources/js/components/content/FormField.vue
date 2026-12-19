<script setup lang="ts">
import Message from 'primevue/message';

defineProps<{
    label: string;
    inputId?: string;
    error?: string;
    hint?: string;
}>();
</script>

<template>
    <div class="space-y-1.5">
        <label :for="inputId" class="block text-sm font-medium">{{
            label
        }}</label>
        <slot />
        <Message v-if="error" severity="error" variant="simple" size="small">{{
            error
        }}</Message>
        <p v-else-if="hint" class="text-xs text-muted-foreground">{{ hint }}</p>
    </div>
</template>
