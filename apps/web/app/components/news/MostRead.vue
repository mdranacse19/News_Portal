<script setup lang="ts">
import type { ArticleCard } from '~/types/api';

defineProps<{
    articles: ArticleCard[];
}>();

const format = useFormat();
</script>

<template>
    <section v-if="articles.length" aria-labelledby="most-read" class="bg-wash p-5">
        <h2 id="most-read" class="headline section-title mb-3 text-xl">
            {{ $t('home.popular') }}
        </h2>
        <ol class="divide-y divide-rule">
            <li
                v-for="(article, index) in articles"
                :key="article.id"
                class="flex gap-4 py-3"
            >
                <span class="headline w-7 shrink-0 text-3xl leading-none text-brand" aria-hidden="true">
                    {{ format.number(index + 1) }}
                </span>
                <NuxtLink :to="article.url" class="headline story-link text-base">
                    {{ article.title }}
                </NuxtLink>
            </li>
        </ol>
    </section>
</template>
