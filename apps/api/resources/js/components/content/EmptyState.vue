<script setup lang="ts">
defineProps<{ title: string; text?: string; icon?: string }>();
</script>

<template>
    <div class="mx-auto max-w-md py-8 text-center">
        <i
            class="pi text-2xl text-muted-foreground"
            :class="icon ?? 'pi-inbox'"
            aria-hidden="true"
        />
        <p class="mt-2 text-sm font-medium">{{ title }}</p>
        <p v-if="text" class="mt-1 text-xs text-muted-foreground">
            {{ text }}
        </p>
    </div>
</template>
