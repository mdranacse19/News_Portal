<script setup lang="ts">
import ToggleSwitch from 'primevue/toggleswitch';

const model = defineModel<boolean>({ required: true });
</script>

<template>
    <label class="flex items-center gap-2 text-sm whitespace-nowrap">
        <ToggleSwitch v-model="model" />
        Show trash
    </label>
</template>
