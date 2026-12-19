<script setup lang="ts">
/**
 * Inline SVG icons (24px grid, stroke or fill as drawn).
 */
const props = withDefaults(
    defineProps<{
        name: keyof typeof icons;
        size?: number;
    }>(),
    { size: 20 },
);

const icons = {
    search: { stroke: true, d: 'M11 19a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm10 2-4.35-4.35' },
    menu: { stroke: true, d: 'M3 6h18M3 12h18M3 18h18' },
    close: { stroke: true, d: 'M6 6l12 12M18 6 6 18' },
    chevronLeft: { stroke: true, d: 'm15 18-6-6 6-6' },
    chevronRight: { stroke: true, d: 'm9 18 6-6-6-6' },
    clock: { stroke: true, d: 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18Zm0-13v4l3 2' },
    link: { stroke: true, d: 'M10 13a5 5 0 0 0 7.07 0l3-3a5 5 0 0 0-7.07-7.07l-1.5 1.5M14 11a5 5 0 0 0-7.07 0l-3 3a5 5 0 0 0 7.07 7.07l1.5-1.5' },
    share: { stroke: true, d: 'M4 12v7a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-7M16 6l-4-4-4 4M12 2v13' },
    play: { stroke: false, d: 'M8 5.14v13.72a1 1 0 0 0 1.52.85l10.29-6.86a1 1 0 0 0 0-1.7L9.52 4.29A1 1 0 0 0 8 5.14Z' },
    camera: { stroke: true, d: 'M4 7h3l2-3h6l2 3h3a1 1 0 0 1 1 1v11a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V8a1 1 0 0 1 1-1Zm8 10a4 4 0 1 0 0-8 4 4 0 0 0 0 8Z' },
    facebook: { stroke: false, d: 'M14 8h3V4h-3a4 4 0 0 0-4 4v2H8v4h2v8h4v-8h3l1-4h-4V8.5a.5.5 0 0 1 .5-.5Z' },
    x: { stroke: false, d: 'M17.75 3h3.07l-6.7 7.66L22 21h-6.17l-4.83-6.32L5.47 21H2.4l7.17-8.2L2 3h6.33l4.37 5.78L17.75 3Zm-1.08 16.2h1.7L7.4 4.73H5.58l11.1 14.47Z' },
    youtube: { stroke: false, d: 'M21.58 7.19a2.5 2.5 0 0 0-1.76-1.77C18.25 5 12 5 12 5s-6.25 0-7.82.42a2.5 2.5 0 0 0-1.76 1.77C2 8.75 2 12 2 12s0 3.25.42 4.81a2.5 2.5 0 0 0 1.76 1.77C5.75 19 12 19 12 19s6.25 0 7.82-.42a2.5 2.5 0 0 0 1.76-1.77C22 15.25 22 12 22 12s0-3.25-.42-4.81ZM10 15V9l5.2 3-5.2 3Z' },
    instagram: { stroke: true, d: 'M7 3h10a4 4 0 0 1 4 4v10a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4V7a4 4 0 0 1 4-4Zm5 13a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm5.5-9.5h.01' },
    linkedin: { stroke: false, d: 'M4.98 3.5a2.5 2.5 0 1 1 0 5 2.5 2.5 0 0 1 0-5ZM3 9.75h4V21H3V9.75Zm6.5 0h3.83v1.54h.05c.53-1 1.84-2.06 3.79-2.06C21.2 9.23 22 11.9 22 15.36V21h-4v-5c0-1.2-.02-2.73-1.66-2.73-1.67 0-1.92 1.3-1.92 2.64V21H9.5V9.75Z' },
    whatsapp: { stroke: false, d: 'M12.04 2a9.9 9.9 0 0 0-8.53 14.94L2 22l5.2-1.47A9.9 9.9 0 1 0 12.04 2Zm5.8 14.03c-.24.69-1.42 1.32-1.96 1.37-.5.05-1.13.21-3.67-.79-3.08-1.22-5.06-4.37-5.21-4.57-.15-.2-1.24-1.65-1.24-3.15s.79-2.24 1.07-2.55c.28-.31.61-.38.81-.38l.58.01c.19.01.44-.07.69.53.24.6.85 2.08.92 2.23.08.15.13.33.03.53-.1.2-.15.33-.3.5-.15.18-.31.39-.45.53-.15.15-.3.31-.13.61.18.3.78 1.29 1.67 2.08 1.15 1.03 2.12 1.35 2.42 1.5.3.15.48.13.66-.08.18-.2.76-.89.97-1.19.2-.3.4-.25.68-.15.28.1 1.76.83 2.06.98.3.15.5.23.58.35.07.13.07.72-.17 1.41Z' },
} as const;

const icon = computed(() => icons[props.name]);
</script>

<template>
    <svg
        :width="size"
        :height="size"
        viewBox="0 0 24 24"
        aria-hidden="true"
        focusable="false"
        :fill="icon.stroke ? 'none' : 'currentColor'"
        :stroke="icon.stroke ? 'currentColor' : 'none'"
        stroke-width="2"
        stroke-linecap="round"
        stroke-linejoin="round"
    >
        <path :d="icon.d" />
    </svg>
</template>
