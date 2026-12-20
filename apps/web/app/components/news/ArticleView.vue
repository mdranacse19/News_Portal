<script setup lang="ts">
import type { ArticleCard, Article, Breadcrumb, Seo } from '~/types/api';

/**
 * Full story: headline, standfirst, byline, lead media, body, topics, related.
 */
const props = defineProps<{
    article: Article;
    seo: Seo;
    breadcrumbs: Breadcrumb[];
    related: ArticleCard[];
    preview?: boolean;
}>();

const format = useFormat();
const { pending: consentPending } = useConsent();

// No ads in editor previews; the in-article slot goes after the third paragraph.
const ads = computed(() => !props.preview);
const body = computed(() => {
    const html = props.article.body ?? '';

    return ads.value ? splitAfterParagraph(html, 3) : { before: html, after: '' };
});

const updated = computed(() => {
    const { published_at: published, updated_at: modified } = props.article;

    if (!published || !modified) {
        return null;
    }

    // Only flag real follow-up edits, not the save that published the story.
    return new Date(modified).getTime() - new Date(published).getTime() > 30 * 60_000 ? modified : null;
});

// The floating share bar appears once the headline area has scrolled away.
const sentinel = ref<HTMLElement | null>(null);
const showFloating = ref(false);
let observer: IntersectionObserver | undefined;

onMounted(() => {
    if (!sentinel.value || !('IntersectionObserver' in window)) {
        return;
    }

    observer = new IntersectionObserver(([entry]) => {
        showFloating.value = !!entry && !entry.isIntersecting && entry.boundingClientRect.top < 0;
    });
    observer.observe(sentinel.value);
});

onBeforeUnmount(() => observer?.disconnect());
</script>

<template>
    <article class="pb-8" data-test="article">
        <div
            v-if="preview"
            class="bg-[#fff4d6] py-2 text-center text-sm font-semibold text-[#6b4b00]"
            role="status"
            data-test="preview-banner"
        >
            {{ $t('article.preview') }}
        </div>

        <div class="container-news">
            <header class="mx-auto max-w-3xl pt-6 md:pt-10">
                <NewsBreadcrumbs :items="breadcrumbs" class="mb-4" />
                <p v-if="article.kicker" class="mb-2 font-semibold text-brand">{{ article.kicker }}</p>
                <h1 class="headline text-[1.75rem] md:text-[2.5rem]" data-test="headline">{{ article.title }}</h1>
                <p v-if="article.summary" class="mt-4 text-lg font-medium text-ink-soft md:text-xl">
                    {{ article.summary }}
                </p>

                <div class="mt-6 flex flex-col gap-4 border-y border-rule py-4 md:flex-row md:items-center md:justify-between">
                    <div class="flex items-center gap-3">
                        <img
                            v-if="article.author?.photo"
                            :src="article.author.photo"
                            :alt="article.author.name"
                            width="44"
                            height="44"
                            loading="lazy"
                            decoding="async"
                            class="h-11 w-11 rounded-full object-cover"
                        >
                        <div class="text-sm">
                            <p v-if="article.author" class="font-semibold" data-test="byline">
                                <NuxtLink v-if="article.author.url" :to="article.author.url" class="hover:text-brand hover:underline">
                                    {{ article.author.name }}
                                </NuxtLink>
                                <template v-else>{{ article.author.name }}</template>
                                <span v-if="article.author.designation" class="font-normal text-muted">
                                    · {{ article.author.designation }}
                                </span>
                            </p>
                            <p class="flex flex-wrap items-center gap-x-2 text-muted">
                                <span v-if="article.published_at">
                                    {{ $t('article.published') }}: <NewsTime :value="article.published_at" absolute />
                                </span>
                                <span v-if="updated">
                                    · {{ $t('article.updated') }}: <NewsTime :value="updated" absolute />
                                </span>
                                <span v-if="article.reading_time">
                                    · {{ $t('article.readingTime', { n: format.number(article.reading_time) }) }}
                                </span>
                            </p>
                        </div>
                    </div>
                    <NewsShareBar :url="seo.canonical" :title="article.title" />
                </div>
            </header>

            <div ref="sentinel" />

            <figure class="mx-auto mt-6 max-w-4xl">
                <NewsVideoEmbed v-if="article.video" :video="article.video" :title="article.title" :poster="article.image" />
                <template v-else-if="article.image">
                    <NewsImage
                        :image="article.image"
                        sizes="(min-width: 1024px) 896px, 100vw"
                        priority
                        class="-mx-4 sm:mx-0"
                    />
                </template>
                <figcaption
                    v-if="article.image && (article.image.caption || article.image.credit)"
                    class="mt-2 flex flex-wrap gap-x-2 text-sm text-muted"
                >
                    <span v-if="article.image.caption">{{ article.image.caption }}</span>
                    <span v-if="article.image.credit">{{ $t('article.imageCredit', { credit: article.image.credit }) }}</span>
                </figcaption>
            </figure>

            <div class="mx-auto mt-8 max-w-3xl" data-test="article-body">
                <NewsAdSlot v-if="ads" placement="article_top" />
                <!-- eslint-disable-next-line vue/no-v-html -- body is purified by the API on save -->
                <div class="prose-news" v-html="body.before" />
                <template v-if="body.after">
                    <NewsAdSlot placement="article_inline" />
                    <!-- eslint-disable-next-line vue/no-v-html -- body is purified by the API on save -->
                    <div class="prose-news" v-html="body.after" />
                </template>
            </div>

            <footer class="mx-auto mt-10 max-w-3xl space-y-6">
                <div v-if="article.tags.length" class="flex flex-wrap items-center gap-2">
                    <span class="me-1 text-sm font-semibold text-muted">{{ $t('article.tags') }}</span>
                    <NuxtLink
                        v-for="tag in article.tags"
                        :key="tag.id"
                        :to="tag.url"
                        class="rounded-full border border-rule px-3 py-1 text-sm hover:border-brand hover:text-brand"
                    >
                        {{ tag.name }}
                    </NuxtLink>
                </div>
                <NewsShareBar :url="seo.canonical" :title="article.title" />
                <NewsAdSlot v-if="ads" placement="article_bottom" />
            </footer>

            <section v-if="related.length" aria-labelledby="related" class="mt-14">
                <NewsSectionHeader id="related" :title="$t('article.related')" />
                <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    <NewsArticleCard v-for="item in related" :key="item.id" :article="item" />
                </div>
            </section>
        </div>

        <Transition
            enter-active-class="transition duration-300 ease-out-soft"
            enter-from-class="translate-y-full"
            leave-active-class="transition duration-200 ease-in"
            leave-to-class="translate-y-full"
        >
            <div
                v-if="showFloating && !consentPending"
                class="fixed inset-x-0 bottom-0 z-30 flex justify-center border-t border-rule bg-paper/95 px-4 py-2 backdrop-blur md:hidden"
                data-test="share-floating"
            >
                <NewsShareBar :url="seo.canonical" :title="article.title" compact />
            </div>
        </Transition>
    </article>
</template>
