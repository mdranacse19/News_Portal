// @vitest-environment node
import { $fetch, fetch, setup } from '@nuxt/test-utils/e2e';
import { describe, expect, it } from 'vitest';

describe('public shell (SSR)', async () => {
    await setup({ server: true, browser: false });

    it('redirects the bare domain to the Bengali edition', async () => {
        const response = await fetch('/', { redirect: 'manual' });

        expect([301, 302, 307, 308]).toContain(response.status);
        expect(response.headers.get('location')).toBe('/bn');
    });

    it('server-renders the Bengali masthead with an English switch', async () => {
        const html = await $fetch<string>('/bn');

        expect(html).toContain('lang="bn-BD"');
        expect(html).toContain('নিউজ পোর্টাল');
        expect(html).toContain('href="/en"');
    });

    it('server-renders the English edition with hreflang alternates', async () => {
        const html = await $fetch<string>('/en');

        expect(html).toContain('lang="en-US"');
        expect(html).toContain('News Portal');
        expect(html).toMatch(/hreflang="bn-BD"/);
    });
});
