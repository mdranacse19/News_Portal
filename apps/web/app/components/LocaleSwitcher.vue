<script setup lang="ts">
/**
 * Language switch that keeps the reader on the same page. Story, section, tag,
 * author and gallery slugs differ per language, so those pages publish their
 * alternates; other pages map by path and missing translations fall back to
 * that language's homepage.
 */
withDefaults(defineProps<{ tone?: 'light' | 'dark' }>(), { tone: 'light' });

const { locale, locales } = useI18n();
const switchLocalePath = useSwitchLocalePath();
const alternates = useAlternates();

const available = computed(() =>
    locales.value
        .filter((item) => item.code !== locale.value)
        .map((item) => {
            const pageAlternates = alternates.value;
            const to = pageAlternates
                ? (pageAlternates[item.code] ?? `/${item.code}`)
                : switchLocalePath(item.code) || `/${item.code}`;

            return { ...item, to };
        }),
);
</script>

<template>
    <nav :aria-label="$t('nav.language')" class="flex items-center gap-1">
        <NuxtLink
            v-for="item in available"
            :key="item.code"
            :to="item.to"
            :hreflang="item.language"
            :lang="item.code"
            class="rounded-sm border px-2.5 py-1 text-sm font-medium transition-colors"
            :class="
                tone === 'light'
                    ? 'border-rule text-ink hover:border-brand hover:text-brand'
                    : 'border-white/40 text-white hover:bg-white hover:text-brand'
            "
            data-test="locale-switch"
        >
            {{ item.name }}
        </NuxtLink>
    </nav>
</template>
