<script setup lang="ts">
import type { ArticleCard, Pagination } from '~/types/api';

/**
 * Paged story list for tag, author and search pages.
 */
defineProps<{
    articles: ArticleCard[];
    pagination: Pagination;
    empty: string;
}>();
</script>

<template>
    <div>
        <NewsPastEndNotice v-if="!articles.length && pagination.current_page > pagination.last_page && pagination.total > 0" :pagination="pagination" />
        <NewsEmptyState v-else-if="!articles.length" :message="empty" />
        <div v-else class="grid gap-x-8 gap-y-6 md:grid-cols-2">
            <NewsArticleCard
                v-for="(article, index) in articles"
                :key="article.id"
                :article="article"
                variant="horizontal"
                show-summary
                :priority="index === 0"
                :level="2"
                class="border-b border-rule pb-6"
            />
        </div>
        <NewsPagination :pagination="pagination" />
    </div>
</template>
