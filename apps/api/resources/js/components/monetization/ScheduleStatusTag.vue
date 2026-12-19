<script setup lang="ts">
import Tag from 'primevue/tag';
import { computed } from 'vue';
import type { ScheduleStatus } from '@/types/monetization';

const props = defineProps<{ status: ScheduleStatus }>();

const styles: Record<ScheduleStatus, { label: string; severity: string }> = {
    live: { label: 'Live', severity: 'success' },
    scheduled: { label: 'Scheduled', severity: 'info' },
    ended: { label: 'Ended', severity: 'secondary' },
    off: { label: 'Off', severity: 'warn' },
};

const style = computed(() => styles[props.status]);
</script>

<template>
    <Tag :value="style.label" :severity="style.severity" />
</template>
