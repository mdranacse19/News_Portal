import { mountSuspended } from '@nuxt/test-utils/runtime';
import { describe, expect, it } from 'vitest';
import AdFrame from '~/components/news/AdFrame.vue';
import type { AdsResponse, Advertisement, Banner } from '~/types/api';
import { chooseAdFill } from '~/utils/ads';
import { splitAfterParagraph } from '~/utils/html';

const image = { url: 'https://cdn.test/ad.webp', thumb: '', card: '', hero: '', og: '', width: 728, height: 90, alt: '', caption: null, credit: null };

function ad(overrides: Partial<Advertisement>): Advertisement {
    return { id: 1, placement: 'sidebar_top', type: 'image', name: 'Ad', device: 'all', image, link_url: 'https://bank.test', html: null, adsense_slot: null, ...overrides };
}

const banner: Banner = { id: 9, placement: 'sidebar_top', title: 'Subscribe', image, link_url: null, open_in_new_tab: false };

function data(ads: Advertisement[], banners: Banner[] = []): AdsResponse['data'] {
    return { placement: 'sidebar_top', ads, banners };
}

const open = { thirdParty: true, adsense: true, fallbackSlot: null };
const closed = { thirdParty: false, adsense: false, fallbackSlot: '1234567890' };

describe('chooseAdFill', () => {
    it('shows the first usable direct ad', () => {
        const html = ad({ id: 2, type: 'html', html: '<b>Ad</b>', image: null, link_url: null });

        expect(chooseAdFill(data([html, ad({ id: 3 })]), open)).toEqual({ kind: 'ad', ad: html });
    });

    it('skips third-party code until the reader consents', () => {
        const html = ad({ id: 2, type: 'html', html: '<script></script>', image: null, link_url: null });
        const adsense = ad({ id: 4, type: 'adsense', adsense_slot: '987654321', image: null, link_url: null });
        const imageAd = ad({ id: 3 });

        expect(chooseAdFill(data([html, adsense, imageAd]), closed)).toEqual({ kind: 'ad', ad: imageAd });
        expect(chooseAdFill(data([html, adsense], [banner]), closed)).toEqual({ kind: 'banner', banner });
    });

    it('falls back to a banner, then the placement AdSense unit, then nothing', () => {
        expect(chooseAdFill(data([], [banner]), open)).toEqual({ kind: 'banner', banner });
        expect(chooseAdFill(data([]), { ...open, fallbackSlot: '1234567890' })).toEqual({ kind: 'adsense', slot: '1234567890' });
        expect(chooseAdFill(data([]), closed)).toBeNull();
        expect(chooseAdFill(null, open)).toBeNull();
    });
});

describe('splitAfterParagraph', () => {
    it('splits after the n-th top-level paragraph', () => {
        const html = '<p>One</p><p>Two</p><h2>Head</h2><p>Three</p><p>Four</p>';

        expect(splitAfterParagraph(html, 3)).toEqual({ before: '<p>One</p><p>Two</p><h2>Head</h2><p>Three</p>', after: '<p>Four</p>' });
    });

    it('ignores paragraphs inside quotes, lists and figures', () => {
        const html = '<p>One</p><blockquote><p>Quote</p><p>More</p></blockquote><figure><p>Cap</p></figure><p>Two</p><p>Three</p>';

        expect(splitAfterParagraph(html, 2).after).toBe('<p>Three</p>');
    });

    it('does not split short stories', () => {
        const html = '<p>One</p><p>Two</p>';

        expect(splitAfterParagraph(html, 2)).toEqual({ before: html, after: '' });
        expect(splitAfterParagraph(html, 3)).toEqual({ before: html, after: '' });
    });
});

describe('AdFrame', () => {
    it('runs ad code in a sandbox without same-origin access', async () => {
        const wrapper = await mountSuspended(AdFrame, { props: { id: 5, html: '<div id="creative">Ad</div>', title: 'Advertisement' } });
        const frame = wrapper.get('iframe');

        expect(frame.attributes('sandbox')).toBe('allow-scripts allow-popups allow-popups-to-escape-sandbox');
        expect(frame.attributes('sandbox')).not.toContain('allow-same-origin');
        expect(frame.attributes('srcdoc')).toContain('<div id="creative">Ad</div>');
        expect(frame.attributes('srcdoc')).toContain('npAd:5');
    });

    it('resizes to the height its own frame reports', async () => {
        const wrapper = await mountSuspended(AdFrame, {
            props: { id: 6, html: '<p>Ad</p>', title: 'Advertisement' },
            attachTo: document.body,
        });
        const frame = wrapper.get('iframe').element as HTMLIFrameElement;

        expect(frame.contentWindow).toBeTruthy();

        window.dispatchEvent(new MessageEvent('message', { data: { npAd: 6, height: 250 }, source: frame.contentWindow }));
        // Messages from other windows, or for another ad, are ignored.
        window.dispatchEvent(new MessageEvent('message', { data: { npAd: 6, height: 9999 }, source: null }));
        window.dispatchEvent(new MessageEvent('message', { data: { npAd: 7, height: 400 }, source: frame.contentWindow }));
        await wrapper.vm.$nextTick();

        expect(frame.style.height).toBe('250px');
        wrapper.unmount();
    });
});
