<script setup lang="ts">
import Button from 'primevue/button';
import Message from 'primevue/message';

/**
 * Card wrapper for one settings tab: heading, body slot and a save footer
 * (or a read-only notice).
 */
defineProps<{
    title: string;
    description: string;
    icon: string;
    editable: boolean;
    processing: boolean;
}>();

defineEmits<{ submit: [] }>();
</script>

<template>
    <form class="admin-panel max-w-3xl" @submit.prevent="$emit('submit')">
        <header class="admin-panel__head">
            <span class="admin-panel__badge"><i :class="icon" /></span>
            <div>
                <h2>{{ title }}</h2>
                <p>{{ description }}</p>
            </div>
        </header>
        <fieldset class="admin-panel__body space-y-4" :disabled="!editable">
            <slot />
        </fieldset>
        <footer class="admin-panel__footer">
            <Message
                v-if="!editable"
                severity="secondary"
                size="small"
                variant="simple"
                class="mr-auto"
                >You can view but not change these settings.</Message
            >
            <Button
                v-else
                type="submit"
                label="Save"
                icon="pi pi-check"
                :loading="processing"
            />
        </footer>
    </form>
</template>
