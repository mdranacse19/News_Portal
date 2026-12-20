<script setup lang="ts">
import type { SearchResponse } from '~/types/api';

const route = useRoute();
const { t, locale } = useI18n();
const { $api } = useNuxtApp();
const format = useFormat();
const { current: currentLanguage } = useCurrentLanguage();

const q = computed(() => (typeof route.query.q === 'string' ? route.query.q.trim() : ''));
const page = computed(() => Number(route.query.page) || 1);
const term = ref(q.value);

watch(q, (value) => {
    term.value = value;
});

const { data, error } = await useAsyncData<SearchResponse | null>(
    () => `search:${locale.value}:${q.value}:${page.value}`,
    () =>
        q.value.length < 2
            ? Promise.resolve(null)
            : $api<SearchResponse>('/search', {
                  query: { locale: locale.value, q: q.value, page: page.value > 1 ? page.value : undefined },
              }),
);

throwIfFailed(error);

useStaticSeo({
    title: () => (q.value ? `${t('search.title')}: ${q.value}` : t('search.title')),
    robots: 'noindex, follow',
});
</script>

<template>
    <div class="container-news py-6 md:py-10">
        <h1 class="headline section-title text-3xl md:text-4xl" data-test="page-title">{{ t('search.title') }}</h1>

        <form :action="$route.path" method="get" role="search" class="mt-6 flex max-w-2xl gap-2" data-test="search-form">
            <label for="search-q" class="sr-only">{{ t('search.label') }}</label>
            <input
                id="search-q"
                v-model="term"
                name="q"
                type="search"
                minlength="2"
                maxlength="100"
                required
                :placeholder="t('search.placeholder')"
                class="min-w-0 flex-1 border border-ink-soft bg-paper px-4 py-3 text-lg outline-none focus:border-brand focus:ring-2 focus:ring-brand/30"
            >
            <button
                type="submit"
                class="flex items-center gap-2 bg-brand px-5 font-semibold text-white transition-colors hover:bg-brand-dark"
            >
                <AppIcon name="search" :size="20" />
                <span class="hidden sm:inline">{{ t('search.submit') }}</span>
            </button>
        </form>
        <p class="mt-2 text-sm text-muted" data-test="search-language">
            {{ t('search.languageNote', { language: currentLanguage.name }) }}
        </p>

        <div class="mt-8">
            <p v-if="!q || q.length < 2" class="text-muted">{{ t('search.hint') }}</p>
            <template v-else-if="data">
                <p class="mb-6 text-muted" role="status" data-test="search-summary">
                    {{
                        data.data.length
                            ? t('search.results', { q, n: format.number(data.meta.pagination.total) })
                            : ''
                    }}
                </p>
                <NewsArticleList
                    :articles="data.data"
                    :pagination="data.meta.pagination"
                    :empty="t('search.empty', { q })"
                />
            </template>
        </div>
    </div>
</template>
