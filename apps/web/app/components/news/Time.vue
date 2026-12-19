<script setup lang="ts">
/**
 * Publication time: relative ("2 hours ago") with the full date as a tooltip,
 * or the full date when `absolute`.
 */
const props = defineProps<{
    value: string | null | undefined;
    absolute?: boolean;
}>();

const format = useFormat();
const full = computed(() => format.date(props.value));
const label = computed(() => (props.absolute ? full.value : format.relative(props.value)));
</script>

<template>
    <time v-if="value" :datetime="value" :title="full">{{ label }}</time>
</template>
