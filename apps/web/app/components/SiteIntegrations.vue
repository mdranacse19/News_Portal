<script setup lang="ts">
/**
 * Third-party scripts: GA4 / Tag Manager (Google Consent Mode v2) and the
 * AdSense library. Nothing from Google loads until the reader consents, when
 * consent is required.
 */
const site = useSite();
const { allowed, required } = useConsent();
const adsense = useAdsense();
const nuxtApp = useNuxtApp();
const route = useRoute();

const ga4 = computed(() => site.value?.analytics.ga4_id ?? null);
const gtm = computed(() => site.value?.analytics.gtm_id ?? null);
const measuring = computed(() => allowed.value && !!(ga4.value || gtm.value));

useHead(() => {
    const script: { key: string; src: string; async: true; crossorigin?: 'anonymous' }[] = [];

    if (measuring.value && ga4.value) {
        script.push({ key: 'np-gtag', src: `https://www.googletagmanager.com/gtag/js?id=${encodeURIComponent(ga4.value)}`, async: true });
    }

    if (measuring.value && gtm.value) {
        script.push({ key: 'np-gtm', src: `https://www.googletagmanager.com/gtm.js?id=${encodeURIComponent(gtm.value)}`, async: true });
    }

    if (adsense.load.value) {
        script.push({
            key: 'np-adsense',
            src: `https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=${encodeURIComponent(adsense.config.value!.publisher_id!)}`,
            async: true,
            crossorigin: 'anonymous',
        });
    }

    return { script };
});

type GtagWindow = Window & { dataLayer?: unknown[]; gtag?: (...args: unknown[]) => void; npGtagReady?: boolean };

function consentState(granted: boolean) {
    const value = granted ? 'granted' : 'denied';

    return { ad_storage: value, ad_user_data: value, ad_personalization: value, analytics_storage: value };
}

/**
 * The dataLayer queue: gtag.js / gtm.js process it whenever they finish
 * loading, so it can be set up before or after the script tags.
 */
function gtag(): NonNullable<GtagWindow['gtag']> {
    const w = window as GtagWindow;

    if (w.npGtagReady && w.gtag) {
        return w.gtag;
    }

    w.dataLayer = w.dataLayer || [];
    w.gtag = function () {
        // gtag.js only accepts the `arguments` object itself.
        // eslint-disable-next-line prefer-rest-params
        w.dataLayer!.push(arguments);
    };
    w.gtag('consent', 'default', consentState(!required.value));
    w.gtag('consent', 'update', consentState(true));
    w.gtag('js', new Date());

    if (ga4.value) {
        // Page views are sent on navigation below, including the first one.
        w.gtag('config', ga4.value, { send_page_view: false });
    }

    if (gtm.value) {
        w.dataLayer.push({ 'gtm.start': Date.now(), event: 'gtm.js' });
    }

    w.npGtagReady = true;

    return w.gtag;
}

let lastTracked: string | null = null;

function sendPageView(): void {
    if (!measuring.value || lastTracked === route.fullPath) {
        return;
    }

    lastTracked = route.fullPath;
    const send = gtag();
    const page = { page_location: window.location.href, page_path: route.fullPath, page_title: document.title };

    if (ga4.value) {
        send('event', 'page_view', { ...page, send_to: ga4.value });
    }

    if (gtm.value) {
        (window as GtagWindow).dataLayer!.push({ event: 'page_view', ...page });
    }
}

onMounted(() => {
    // page:finish fires after the new page's head is set; nextTick lets it flush.
    nuxtApp.hook('page:finish', () => nextTick(sendPageView));
    watch(measuring, (on) => on && nextTick(sendPageView), { immediate: true });
});
</script>

<template>
    <span hidden />
</template>
