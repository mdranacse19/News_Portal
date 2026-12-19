<script setup lang="ts">
defineProps<{
    message: string;
}>();
</script>

<template>
    <p class="border border-dashed border-rule bg-wash px-6 py-12 text-center text-muted" data-test="empty">
        {{ message }}
    </p>
</template>
