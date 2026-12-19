<script setup lang="ts">
/**
 * Share links that work without JavaScript, plus the device share sheet
 * (Web Share API) and copy-link where the browser supports them.
 */
const props = withDefaults(
    defineProps<{
        url: string;
        title: string;
        compact?: boolean;
    }>(),
    { compact: false },
);

const { t } = useI18n();
const canShare = ref(false);
const copied = ref(false);
let copiedTimer: ReturnType<typeof setTimeout> | undefined;

onMounted(() => {
    canShare.value = typeof navigator.share === 'function';
});

onBeforeUnmount(() => clearTimeout(copiedTimer));

const links = computed(() => {
    const url = encodeURIComponent(props.url);
    const text = encodeURIComponent(props.title);

    return [
        {
            name: 'facebook' as const,
            label: t('share.facebook'),
            href: `https://www.facebook.com/sharer/sharer.php?u=${url}`,
            hover: 'hover:bg-[#1877f2] hover:border-[#1877f2]',
        },
        {
            name: 'x' as const,
            label: t('share.x'),
            href: `https://x.com/intent/post?url=${url}&text=${text}`,
            hover: 'hover:bg-black hover:border-black',
        },
        {
            name: 'whatsapp' as const,
            label: t('share.whatsapp'),
            href: `https://wa.me/?text=${encodeURIComponent(`${props.title} ${props.url}`)}`,
            hover: 'hover:bg-[#25d366] hover:border-[#25d366]',
        },
    ];
});

async function nativeShare() {
    try {
        await navigator.share({ title: props.title, url: props.url });
    } catch {
        // Dismissed by the reader.
    }
}

async function copy() {
    try {
        await navigator.clipboard.writeText(props.url);
        copied.value = true;
        clearTimeout(copiedTimer);
        copiedTimer = setTimeout(() => (copied.value = false), 2500);
    } catch {
        copied.value = false;
    }
}

const button = computed(() => (props.compact ? 'h-10 w-10' : 'h-9 w-9'));
</script>

<template>
    <div class="flex items-center gap-2" data-test="share-bar">
        <span v-if="!compact" class="mr-1 text-sm font-semibold text-muted">{{ $t('share.title') }}</span>
        <button
            v-if="canShare"
            type="button"
            class="flex items-center justify-center rounded-full border border-rule text-ink transition-colors hover:border-brand hover:bg-brand hover:text-white"
            :class="button"
            :aria-label="$t('share.native')"
            data-test="share-native"
            @click="nativeShare"
        >
            <AppIcon name="share" :size="18" />
        </button>
        <a
            v-for="link in links"
            :key="link.name"
            :href="link.href"
            target="_blank"
            rel="noopener noreferrer"
            class="flex items-center justify-center rounded-full border border-rule text-ink transition-colors hover:text-white"
            :class="[button, link.hover]"
            :aria-label="link.label"
            :data-test="`share-${link.name}`"
        >
            <AppIcon :name="link.name" :size="18" />
        </a>
        <button
            type="button"
            class="relative flex items-center justify-center rounded-full border border-rule text-ink transition-colors hover:border-ink hover:bg-ink hover:text-white"
            :class="button"
            :aria-label="$t('share.copy')"
            data-test="share-copy"
            @click="copy"
        >
            <AppIcon name="link" :size="18" />
        </button>
        <span class="sr-only" role="status">{{ copied ? $t('share.copied') : '' }}</span>
        <Transition
            enter-active-class="transition duration-200"
            enter-from-class="opacity-0"
            leave-active-class="transition duration-200"
            leave-to-class="opacity-0"
        >
            <span v-if="copied" class="text-sm font-semibold text-brand" aria-hidden="true">
                {{ $t('share.copied') }}
            </span>
        </Transition>
    </div>
</template>
