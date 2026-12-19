<script setup lang="ts">
/**
 * Language switch that keeps the reader on the same page. Story, section, tag,
 * author and gallery slugs differ per language, so those pages publish their
 * alternates; other pages map by path and missing translations fall back to
 * that language's homepage.
 *
 * The server renders siblings of the page without waiting for the page's data,
 * so it cannot know the translated slug. Server and first client render therefore
 * use the language homepage for those pages, and the exact link is applied once
 * mounted (search engines get the translations from the hreflang tags).
 */
withDefaults(defineProps<{ tone?: 'light' | 'dark' }>(), { tone: 'light' });

const SLUG_PAGES = ['article-slug', 'category-slug', 'tag-slug', 'author-slug', 'gallery-slug'];

const { locale, locales } = useI18n();
const route = useRoute();
const routeBaseName = useRouteBaseName();
const switchLocalePath = useSwitchLocalePath();
const localePath = useLocalePath();
const alternates = useAlternates();
const mounted = ref(false);

onMounted(() => {
    mounted.value = true;
});

const available = computed(() =>
    locales.value
        .filter((item) => item.code !== locale.value)
        .map((item) => {
            const pageAlternates = mounted.value ? alternates.value : null;
            const baseName = routeBaseName(route);
            const slugPage = typeof baseName === 'string' && SLUG_PAGES.includes(baseName);
            const to = pageAlternates
                ? (pageAlternates[item.code] ?? localePath('/', item.code))
                : slugPage
                  ? localePath('/', item.code)
                  : switchLocalePath(item.code) || localePath('/', item.code);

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
