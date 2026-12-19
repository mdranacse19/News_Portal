<script setup lang="ts">
import Tag from 'primevue/tag';
import { computed } from 'vue';

export type ContactStatus = 'new' | 'read' | 'replied' | 'archived';

const props = defineProps<{ status: ContactStatus }>();

const severities: Record<ContactStatus, string> = {
    new: 'danger',
    read: 'info',
    replied: 'success',
    archived: 'secondary',
};

const label = computed(
    () => props.status.charAt(0).toUpperCase() + props.status.slice(1),
);
</script>

<template>
    <Tag :value="label" :severity="severities[status]" />
</template>
