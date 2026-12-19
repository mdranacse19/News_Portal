import { mountSuspended } from '@nuxt/test-utils/runtime';
import { describe, expect, it } from 'vitest';
import ShareBar from '~/components/news/ShareBar.vue';

const url = 'https://news.test/bn/article/%E0%A6%AC%E0%A7%83%E0%A6%B7%E0%A7%8D%E0%A6%9F%E0%A6%BF';
const title = 'বৃষ্টি & বন্যা';

describe('ShareBar', () => {
    it('builds Facebook, X and WhatsApp links with the encoded URL and title', async () => {
        const wrapper = await mountSuspended(ShareBar, { props: { url, title }, route: '/bn' });

        expect(wrapper.get('[data-test="share-facebook"]').attributes('href')).toBe(
            `https://www.facebook.com/sharer/sharer.php?u=${encodeURIComponent(url)}`,
        );
        expect(wrapper.get('[data-test="share-x"]').attributes('href')).toBe(
            `https://x.com/intent/post?url=${encodeURIComponent(url)}&text=${encodeURIComponent(title)}`,
        );
        expect(wrapper.get('[data-test="share-whatsapp"]').attributes('href')).toBe(
            `https://wa.me/?text=${encodeURIComponent(`${title} ${url}`)}`,
        );
        expect(wrapper.get('[data-test="share-facebook"]').attributes('rel')).toBe('noopener noreferrer');
    });

    it('offers the device share sheet only where the browser supports it', async () => {
        const original = navigator.share;
        Object.defineProperty(navigator, 'share', { value: undefined, configurable: true });

        const without = await mountSuspended(ShareBar, { props: { url, title }, route: '/bn' });
        expect(without.find('[data-test="share-native"]').exists()).toBe(false);

        Object.defineProperty(navigator, 'share', { value: () => Promise.resolve(), configurable: true });

        const supported = await mountSuspended(ShareBar, { props: { url, title }, route: '/bn' });
        expect(supported.find('[data-test="share-native"]').exists()).toBe(true);

        Object.defineProperty(navigator, 'share', { value: original, configurable: true });
    });

    it('confirms when the link is copied', async () => {
        let copied = '';
        Object.defineProperty(navigator, 'clipboard', {
            value: { writeText: (text: string) => Promise.resolve(void (copied = text)) },
            configurable: true,
        });

        const wrapper = await mountSuspended(ShareBar, { props: { url, title }, route: '/bn' });
        await wrapper.get('[data-test="share-copy"]').trigger('click');
        await new Promise((resolve) => setTimeout(resolve, 0));

        expect(copied).toBe(url);
        expect(wrapper.get('[role="status"]').text()).toBe('লিংক কপি হয়েছে');
    });
});
