<script setup lang="ts">
/**
 * Facebook Page plugin for the sidebar, when enabled in settings. Facebook
 * sets cookies, so it waits for consent and loads only near the viewport.
 */
const site = useSite();
const { allowed, reopen } = useConsent();
const { t } = useI18n();

const page = computed(() => (site.value?.social.facebook_page_embed ? site.value.social.facebook : null));

const src = computed(() => {
    if (!page.value) {
        return null;
    }

    const query = new URLSearchParams({
        href: page.value,
        tabs: 'timeline',
        width: '340',
        height: '500',
        small_header: 'true',
        adapt_container_width: 'true',
        hide_cover: 'false',
        show_facepile: 'false',
    });

    return `https://www.facebook.com/plugins/page.php?${query}`;
});
</script>

<template>
    <section v-if="src" aria-labelledby="facebook-page" class="mt-8" data-test="facebook-page">
        <NewsSectionHeader id="facebook-page" :title="t('social.facebookPage')" />
        <iframe
            v-if="allowed"
            :src="src"
            :title="t('social.facebookPage')"
            width="340"
            height="500"
            loading="lazy"
            class="mx-auto block w-full max-w-[340px] border-0"
            allow="encrypted-media; clipboard-write; web-share"
        />
        <a
            v-else
            :href="page!"
            target="_blank"
            rel="noopener"
            class="flex items-center gap-3 border border-rule p-4 text-sm hover:border-brand"
        >
            <AppIcon name="facebook" :size="24" class="text-[#1877f2]" />
            <span>
                <span class="block font-semibold">{{ t('social.showFacebook') }}</span>
                <span class="text-muted">{{ t('social.consentNeeded') }}</span>
            </span>
        </a>
        <button v-if="!allowed" type="button" class="mt-2 text-sm font-semibold text-brand hover:underline" @click="reopen">
            {{ t('footer.cookieSettings') }}
        </button>
    </section>
</template>
