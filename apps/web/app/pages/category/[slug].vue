<script setup lang="ts">
import type { CategoryResponse } from '~/types/api';

definePageMeta({ pageType: 'category' });

const route = useRoute();
const slug = computed(() => String(route.params.slug));
const page = computed(() => Number(route.query.page) || 1);

const { data, error } = await useApiData<CategoryResponse>(
    () => `category:${slug.value}`,
    () => `/categories/${encodeURIComponent(slug.value)}`,
    () => ({ page: page.value > 1 ? page.value : undefined }),
);

throwIfFailed(error);
await redirectIfMoved(data.value?.data.alternates);

const absolute = useSiteUrl();
const { t } = useI18n();

useApiSeo(() => data.value?.meta.seo);
setAlternates(() => data.value?.data.alternates);
useJsonLd(() => (data.value?.meta.breadcrumbs ? breadcrumbLd(data.value.meta.breadcrumbs, absolute) : null));

const category = computed(() => data.value?.data);
const articles = computed(() => data.value?.articles.data ?? []);
const firstPage = computed(() => page.value === 1);
</script>

<template>
    <div v-if="category" class="container-news py-6 md:py-10">
        <header class="mb-8">
            <NewsBreadcrumbs :items="data?.meta.breadcrumbs ?? []" class="mb-3" />
            <h1 class="headline section-title text-3xl md:text-4xl" data-test="page-title">{{ category.name }}</h1>
            <p v-if="category.description" class="mt-3 max-w-3xl text-lg text-ink-soft">{{ category.description }}</p>

            <nav
                v-if="category.children.length"
                :aria-label="t('category.subcategories')"
                class="scrollbar-none mt-5 flex gap-2 overflow-x-auto"
                data-test="subcategories"
            >
                <NuxtLink
                    v-for="child in category.children"
                    :key="child.id"
                    :to="child.url"
                    class="shrink-0 rounded-full border border-rule px-4 py-1.5 text-sm font-semibold whitespace-nowrap hover:border-brand hover:text-brand"
                >
                    {{ child.name }}
                </NuxtLink>
            </nav>
        </header>

        <NewsAdSlot placement="category_top" />

        <NewsPastEndNotice
            v-if="!articles.length && data && data.articles.pagination.current_page > data.articles.pagination.last_page && data.articles.pagination.total > 0"
            :pagination="data.articles.pagination"
        />
        <NewsEmptyState v-else-if="!articles.length" :message="t('category.empty')" />

        <template v-else>
            <div v-if="firstPage" class="grid gap-6 border-b border-rule pb-8 lg:grid-cols-3">
                <NewsArticleCard
                    :article="articles[0]!"
                    variant="lead"
                    priority
                    :level="2"
                    :show-category="false"
                    class="lg:col-span-2"
                />
                <div class="grid content-start gap-5 lg:border-s lg:border-rule lg:ps-6">
                    <NewsArticleCard
                        v-for="article in articles.slice(1, 4)"
                        :key="article.id"
                        :article="article"
                        variant="horizontal"
                        :level="2"
                    />
                </div>
            </div>

            <div class="grid gap-6 pt-8 sm:grid-cols-2 lg:grid-cols-4">
                <NewsArticleCard
                    v-for="article in firstPage ? articles.slice(4) : articles"
                    :key="article.id"
                    :article="article"
                    :level="2"
                />
            </div>

            <NewsPagination v-if="data" :pagination="data.articles.pagination" />
        </template>
    </div>
</template>
