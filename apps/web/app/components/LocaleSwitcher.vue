<script setup lang="ts">
/**
 * Language switch that keeps the reader on the same page. Story, section, tag,
 * author and gallery slugs differ per language, so those pages publish their
 * alternates; other pages map by path and missing translations fall back to
 * that language's homepage.
 *
 * When the page publishes alternates and one language is missing, that
 * language is shown greyed out instead of quietly leading to its homepage.
 *
 * The server renders siblings of the page without waiting for the page's data,
 * so it cannot know the translated slug. Server and first client render therefore
 * use the language homepage for those pages, and the exact link is applied once
 * mounted (search engines get the translations from the hreflang tags).
 */
withDefaults(defineProps<{ tone?: 'light' | 'dark' }>(), { tone: 'light' });

const SLUG_PAGES = ['article-slug', 'category-slug', 'tag-slug', 'author-slug', 'gallery-slug', 'page-slug'];

const { locale, locales, t } = useI18n();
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

            const missing = !!pageAlternates && !pageAlternates[item.code];

            return { ...item, to, missing };
        }),
);
</script>

<template>
    <nav :aria-label="$t('nav.language')" class="flex items-center gap-1">
        <template v-for="item in available" :key="item.code">
        <span
            v-if="item.missing"
            role="link"
            aria-disabled="true"
            :title="t('nav.notTranslated', { language: item.name })"
            :lang="item.code"
            class="cursor-not-allowed rounded-sm border px-2.5 py-1 text-sm font-medium opacity-50"
            :class="tone === 'light' ? 'border-rule text-ink' : 'border-white/40 text-white'"
            data-test="locale-switch-missing"
        >
            {{ item.name }}
            <span class="sr-only">— {{ t('nav.notTranslated', { language: item.name }) }}</span>
        </span>
        <NuxtLink
            v-else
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
        </template>
    </nav>
</template>
