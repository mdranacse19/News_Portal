import { mockNuxtImport, mountSuspended } from '@nuxt/test-utils/runtime';
import { flushPromises } from '@vue/test-utils';
import { beforeAll, beforeEach, describe, expect, it } from 'vitest';
import ConsentBanner from '~/components/ConsentBanner.vue';
import FacebookPage from '~/components/news/FacebookPage.vue';
import type { PageType, SiteSettings } from '~/types/api';

const { siteRef, pageType } = await vi.hoisted(async () => {
    const { shallowRef } = await import('vue');

    return { siteRef: shallowRef<SiteSettings | null>(null), pageType: shallowRef<PageType>('home') };
});

mockNuxtImport('useSite', () => () => computed(() => siteRef.value));
mockNuxtImport('usePageType', () => () => computed(() => pageType.value));

function settings(overrides: Partial<SiteSettings> = {}): SiteSettings {
    return {
        contact: { email: null, phone: null, hours: null, chat_url: null },
        social: { facebook: 'https://www.facebook.com/newsportal', x: null, youtube: null, instagram: null, linkedin: null, facebook_page_embed: true },
        analytics: { ga4_id: 'G-TEST1234', gtm_id: null },
        consent: { required: true },
        adsense: { enabled: true, publisher_id: 'ca-pub-1', auto_ads: true, page_types: ['home', 'article'], slots: { sidebar_top: '123' } },
        ...overrides,
    };
}

function resetConsent(): void {
    useCookie('np_consent').value = null;
    useState('consent-choice').value = null;
    useState('consent-restored').value = false;
    useState('adsense-requested').value = false;
}

// The consent plugin restores the stored choice once the app is idle; let it finish so it cannot race a test.
beforeAll(async () => {
    await new Promise<void>((resolve) => onNuxtReady(() => resolve()));
});

beforeEach(() => {
    siteRef.value = settings();
    pageType.value = 'home';
    resetConsent();
});

describe('consent', () => {
    it('stays out of the server render, so the HTML is the same for everyone', async () => {
        useCookie('np_consent').value = 'granted';

        const wrapper = await mountSuspended(ConsentBanner);
        const consent = useConsent();

        expect(wrapper.find('[data-test="consent-banner"]').exists()).toBe(false);
        expect(consent.pending.value).toBe(false);
        expect(consent.allowed.value).toBe(false);
    });

    it('asks once the stored choice has been read and nothing was stored', async () => {
        const wrapper = await mountSuspended(ConsentBanner);

        useConsentChoice().restore();
        await flushPromises();

        expect(wrapper.find('[data-test="consent-banner"]').exists()).toBe(true);
        expect(useConsent().allowed.value).toBe(false);
    });

    it('remembers acceptance and lets third parties load', async () => {
        const wrapper = await mountSuspended(ConsentBanner);
        useConsentChoice().restore();
        await flushPromises();

        await wrapper.get('[data-test="consent-accept"]').trigger('click');
        await flushPromises();

        expect(useCookie('np_consent').value).toBe('granted');
        expect(wrapper.find('[data-test="consent-banner"]').exists()).toBe(false);
        expect(useConsent().allowed.value).toBe(true);
    });

    it('remembers a refusal and keeps third parties off', async () => {
        const wrapper = await mountSuspended(ConsentBanner);
        useConsentChoice().restore();
        await flushPromises();

        await wrapper.get('[data-test="consent-decline"]').trigger('click');
        await flushPromises();

        expect(useCookie('np_consent').value).toBe('denied');
        expect(wrapper.find('[data-test="consent-banner"]').exists()).toBe(false);
        expect(useConsent().allowed.value).toBe(false);
    });

    it('applies a choice stored on an earlier visit', async () => {
        useConsentChoice().decide('granted');
        useState('consent-choice').value = null;
        useState('consent-restored').value = false;

        expect(useConsent().allowed.value).toBe(false);

        useConsentChoice().restore();

        expect(useConsent().allowed.value).toBe(true);
        expect(useConsent().pending.value).toBe(false);
    });

    it('never asks when the newsroom does not require consent', async () => {
        siteRef.value = settings({ consent: { required: false } });

        const wrapper = await mountSuspended(ConsentBanner);
        useConsentChoice().restore();
        await flushPromises();

        expect(wrapper.find('[data-test="consent-banner"]').exists()).toBe(false);
        expect(useConsent().allowed.value).toBe(true);
    });
});

describe('AdSense', () => {
    it('loads only on the page types chosen in settings, after consent', () => {
        useConsentChoice().decide('granted');
        const adsense = useAdsense();

        expect(adsense.load.value).toBe(true);

        pageType.value = 'gallery';
        expect(adsense.available.value).toBe(false);
        expect(adsense.load.value).toBe(false);
        expect(adsense.slotFor('sidebar_top')).toBeNull();
    });

    it('does not load before consent', () => {
        useConsentChoice().restore();

        expect(useAdsense().available.value).toBe(false);
    });

    it('waits for a slot to ask when auto ads are off', () => {
        siteRef.value = settings({ adsense: { ...settings().adsense, auto_ads: false } });
        useConsentChoice().decide('granted');
        const adsense = useAdsense();

        expect(adsense.available.value).toBe(true);
        expect(adsense.load.value).toBe(false);

        adsense.requested.value = true;
        expect(adsense.load.value).toBe(true);
        expect(adsense.slotFor('sidebar_top')).toBe('123');
    });
});

describe('Facebook page widget', () => {
    it('shows a link until the reader consents, then the embed', async () => {
        const wrapper = await mountSuspended(FacebookPage);

        expect(wrapper.find('iframe').exists()).toBe(false);
        expect(wrapper.find('a[href="https://www.facebook.com/newsportal"]').exists()).toBe(true);

        useConsentChoice().decide('granted');
        await flushPromises();

        expect(wrapper.find('iframe').attributes('src')).toContain('facebook.com/plugins/page.php');
    });
});
