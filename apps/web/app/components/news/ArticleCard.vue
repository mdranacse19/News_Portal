<script setup lang="ts">
import type { ArticleCard } from '~/types/api';

/**
 * Story teaser.
 * - lead: the top story (large image, big headline, summary)
 * - standard: image above headline
 * - horizontal: small image beside the headline (supporting stacks, lists)
 * - compact: headline only
 */
const props = withDefaults(
    defineProps<{
        article: ArticleCard;
        variant?: 'lead' | 'standard' | 'horizontal' | 'compact';
        priority?: boolean;
        showSummary?: boolean;
        showCategory?: boolean;
        level?: 2 | 3 | 4;
        tone?: 'light' | 'dark';
    }>(),
    {
        variant: 'standard',
        priority: false,
        showSummary: false,
        showCategory: true,
        level: 3,
        tone: 'light',
    },
);

const heading = computed(() => `h${props.level}`);

const titleClass = computed(
    () =>
        ({
            lead: 'text-2xl md:text-3xl lg:text-[2.5rem]',
            standard: 'text-lg md:text-xl',
            horizontal: 'text-base md:text-lg',
            compact: 'text-base',
        })[props.variant],
);

const sizes = computed(
    () =>
        ({
            lead: '(min-width: 1024px) 66vw, 100vw',
            standard: '(min-width: 1024px) 25vw, (min-width: 640px) 50vw, 100vw',
            horizontal: '(min-width: 640px) 160px, 120px',
            compact: '1px',
        })[props.variant],
);
</script>

<template>
    <article
        class="group relative"
        :class="{
            'grid grid-cols-[7.5rem_1fr] gap-3 sm:grid-cols-[10rem_1fr]': variant === 'horizontal',
            'flex flex-col gap-3': variant === 'standard' || variant === 'lead',
        }"
        data-test="article-card"
    >
        <div
            v-if="variant !== 'compact'"
            class="relative"
            :class="{ '-mx-4 sm:mx-0': variant === 'lead' }"
        >
            <NewsImage :image="article.image" :sizes="sizes" :priority="priority" />
            <span
                v-if="article.has_video"
                class="absolute bottom-2 start-2 flex h-8 w-8 items-center justify-center rounded-full bg-black/75 text-white"
                :aria-label="$t('article.video')"
            >
                <AppIcon name="play" :size="14" />
            </span>
        </div>

        <div class="flex min-w-0 flex-col gap-1.5">
            <p
                v-if="article.kicker || (showCategory && article.category)"
                class="text-sm font-semibold"
                :class="tone === 'dark' ? 'text-white/80' : 'text-brand'"
                :style="tone !== 'dark' && !article.kicker && article.category?.color ? { color: article.category.color } : undefined"
            >
                {{ article.kicker || article.category?.name }}
            </p>
            <component
                :is="heading"
                class="headline"
                :class="[titleClass, tone === 'dark' ? 'text-white' : 'text-ink']"
            >
                <NuxtLink
                    :to="article.url"
                    class="story-link after:absolute after:inset-0 after:content-['']"
                >
                    {{ article.title }}
                </NuxtLink>
            </component>
            <p
                v-if="(showSummary || variant === 'lead') && article.summary"
                :class="[
                    variant === 'lead' ? 'text-base md:text-lg' : 'text-sm md:text-base',
                    tone === 'dark' ? 'text-white/75' : 'text-ink-soft',
                ]"
            >
                {{ article.summary }}
            </p>
            <p
                class="flex items-center gap-2 text-xs md:text-sm"
                :class="tone === 'dark' ? 'text-white/60' : 'text-muted'"
            >
                <NewsTime :value="article.published_at" />
                <template v-if="article.is_breaking">
                    <span aria-hidden="true">·</span>
                    <span class="font-semibold" :class="tone === 'dark' ? 'text-red-400' : 'text-brand'">
                        {{ $t('home.breaking') }}
                    </span>
                </template>
            </p>
        </div>
    </article>
</template>
