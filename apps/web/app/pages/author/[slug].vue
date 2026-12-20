<script setup lang="ts">
import type { AuthorResponse } from '~/types/api';

const route = useRoute();
const slug = computed(() => String(route.params.slug));
const page = computed(() => Number(route.query.page) || 1);

const { data, error } = await useApiData<AuthorResponse>(
    () => `author:${slug.value}`,
    () => `/authors/${encodeURIComponent(slug.value)}`,
    () => ({ page: page.value > 1 ? page.value : undefined }),
);

throwIfFailed(error);
await redirectIfMoved(data.value?.data.alternates);

const absolute = useSiteUrl();

useApiSeo(() => data.value?.meta.seo);
setAlternates(() => data.value?.data.alternates);
useJsonLd(() => {
    const author = data.value?.data;

    if (!author) {
        return null;
    }

    return {
        '@context': 'https://schema.org',
        '@type': 'ProfilePage',
        mainEntity: {
            '@type': 'Person',
            name: author.name,
            jobTitle: author.designation ?? undefined,
            description: author.bio ?? undefined,
            image: author.image?.card ?? author.photo ?? undefined,
            url: author.url ? absolute(author.url) : undefined,
            sameAs: Object.values(author.social ?? {}).filter(Boolean),
        },
    };
});
</script>

<template>
    <div v-if="data" class="container-news py-6 md:py-10">
        <header class="mb-10 flex flex-col gap-5 border-b border-rule pb-8 sm:flex-row sm:items-center">
            <img
                v-if="data.data.image || data.data.photo"
                :src="data.data.image?.card ?? data.data.photo ?? undefined"
                :alt="data.data.name"
                width="112"
                height="112"
                decoding="async"
                class="h-28 w-28 shrink-0 rounded-full object-cover"
            >
            <div>
                <h1 class="headline text-3xl md:text-4xl" data-test="page-title">{{ data.data.name }}</h1>
                <p v-if="data.data.designation" class="mt-1 font-semibold text-brand">{{ data.data.designation }}</p>
                <p v-if="data.data.bio" class="mt-3 max-w-2xl text-ink-soft">{{ data.data.bio }}</p>
                <ul v-if="Object.keys(data.data.social ?? {}).length" class="mt-3 flex flex-wrap gap-3 text-sm">
                    <li v-for="(href, network) in data.data.social" :key="network">
                        <a :href="href" target="_blank" rel="noopener noreferrer me" class="capitalize hover:text-brand hover:underline">
                            {{ network }}
                        </a>
                    </li>
                </ul>
            </div>
        </header>

        <h2 class="headline section-title mb-6 text-xl">{{ $t('author.articles', { name: data.data.name }) }}</h2>
        <NewsArticleList :articles="data.articles.data" :pagination="data.articles.pagination" :empty="$t('author.empty')" />
    </div>
</template>
