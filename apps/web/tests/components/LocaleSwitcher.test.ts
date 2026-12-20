import { mountSuspended } from '@nuxt/test-utils/runtime';
import { afterEach, describe, expect, it } from 'vitest';
import { nextTick } from 'vue';
import LocaleSwitcher from '~/components/LocaleSwitcher.vue';

describe('LocaleSwitcher', () => {
    afterEach(() => {
        useAlternates().value = null;
    });

    it('offers only the locale that is not currently active', async () => {
        const wrapper = await mountSuspended(LocaleSwitcher, { route: '/' });
        const links = wrapper.findAll('[data-test="locale-switch"]');

        expect(links).toHaveLength(1);
        expect(links[0]!.text()).toBe('English');
        expect(links[0]!.attributes('href')).toBe('/en');
        expect(links[0]!.attributes('hreflang')).toBe('en-US');
    });

    it('links to the translated page when the page publishes alternates', async () => {
        useAlternates().value = { bn: '/article/বৃষ্টি', en: '/en/article/rain' };

        const wrapper = await mountSuspended(LocaleSwitcher, { route: '/' });
        await nextTick();

        expect(wrapper.get('[data-test="locale-switch"]').attributes('href')).toBe('/en/article/rain');
    });

    it('greys out a language the page is not translated into instead of leaving the page', async () => {
        useAlternates().value = { bn: '/article/বৃষ্টি' };

        const wrapper = await mountSuspended(LocaleSwitcher, { route: '/' });
        await nextTick();

        expect(wrapper.find('[data-test="locale-switch"]').exists()).toBe(false);
        expect(wrapper.get('[data-test="locale-switch-missing"]').attributes('aria-disabled')).toBe('true');
    });
});
