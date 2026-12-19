<script setup lang="ts">
/**
 * Third-party ad HTML / script in a sandboxed frame: it runs in an opaque
 * origin, so it cannot read cookies, the page or the reader's session. The
 * frame reports its content height so it fits without scrollbars.
 */
const props = defineProps<{ id: number; html: string; title: string }>();

const frame = ref<HTMLIFrameElement | null>(null);
const height = ref(90);
const MAX_HEIGHT = 1200;

// Split so this SFC's own <script> block is not closed early.
const closeScript = '<' + '/script>';

const srcdoc = computed(
    () =>
        '<!doctype html><html><head><meta charset="utf-8"><base target="_blank">'
        + '<style>html,body{margin:0;padding:0;overflow:hidden}body{display:flex;justify-content:center}</style></head><body>'
        + props.html
        + '<script>(function(){var send=function(){parent.postMessage({npAd:'
        + props.id
        + ',height:document.documentElement.scrollHeight},"*")};'
        + 'if(window.ResizeObserver){new ResizeObserver(send).observe(document.body)}'
        + 'window.addEventListener("load",send);send()})()'
        + closeScript
        + '</body></html>',
);

function onMessage(event: MessageEvent): void {
    const data = event.data as { npAd?: number; height?: number } | null;
    const own = frame.value?.contentWindow;

    if (!own || event.source !== own || data?.npAd !== props.id || typeof data.height !== 'number') {
        return;
    }

    height.value = Math.min(Math.max(Math.ceil(data.height), 1), MAX_HEIGHT);
}

onMounted(() => window.addEventListener('message', onMessage));
onBeforeUnmount(() => window.removeEventListener('message', onMessage));
</script>

<template>
    <iframe
        ref="frame"
        :srcdoc="srcdoc"
        :title="title"
        sandbox="allow-scripts allow-popups allow-popups-to-escape-sandbox"
        referrerpolicy="no-referrer-when-downgrade"
        loading="lazy"
        class="block w-full border-0"
        :style="{ height: `${height}px` }"
        data-test="ad-frame"
    />
</template>
