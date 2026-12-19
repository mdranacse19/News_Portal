import { mountSuspended } from '@nuxt/test-utils/runtime';
import { describe, expect, it } from 'vitest';
import LocaleSwitcher from '~/components/LocaleSwitcher.vue';

describe('LocaleSwitcher', () => {
    it('offers only the locale that is not currently active', async () => {
        const wrapper = await mountSuspended(LocaleSwitcher, {
            route: '/bn',
        });

        const links = wrapper.findAll('[data-test="locale-switch"]');

        expect(links).toHaveLength(1);
        expect(links[0]!.text()).toBe('English');
        expect(links[0]!.attributes('href')).toBe('/en');
    });
});
