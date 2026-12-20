<script setup lang="ts">
import type { NuxtError } from '#app';

const props = defineProps<{
    error: NuxtError;
}>();

const { t } = useI18n();
const localePath = useLocalePath();

// A malformed address (bad ?page=, unknown filter) is a page that does not exist, not an outage.
const notFound = computed(() => [400, 404, 422].includes(props.error.statusCode ?? 500));
const title = computed(() => (notFound.value ? t('error.notFoundTitle') : t('error.serverTitle')));

const siteName = useSiteName();

useHead({ title: () => `${title.value} | ${siteName.value}` });
useSeoMeta({ robots: 'noindex, follow' });

const localeHead = useLocaleHead({ dir: true, lang: true, seo: false });

useHead(() => ({ htmlAttrs: localeHead.value.htmlAttrs }));

function home() {
    clearError({ redirect: localePath('/') });
}
</script>

<template>
    <NuxtLayout>
        <div class="container-news flex flex-col items-center py-20 text-center md:py-28" data-test="error-page">
            <p class="headline text-6xl text-brand md:text-8xl">{{ error.statusCode }}</p>
            <h1 class="headline mt-4 text-2xl md:text-3xl">{{ title }}</h1>
            <p class="mt-3 max-w-md text-ink-soft">{{ notFound ? t('error.notFoundText') : t('error.serverText') }}</p>
            <a
                :href="localePath('/')"
                class="mt-8 bg-brand px-6 py-3 font-semibold text-white transition-colors hover:bg-brand-dark"
                @click.prevent="home"
            >
                {{ t('error.backHome') }}
            </a>
            <NuxtLink v-if="notFound" :to="localePath('/search')" class="mt-4 font-semibold text-brand underline" @click="clearError()">
                {{ t('error.trySearch') }}
            </NuxtLink>
        </div>
    </NuxtLayout>
</template>
