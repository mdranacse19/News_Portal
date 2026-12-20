import { mountSuspended } from '@nuxt/test-utils/runtime';
import { describe, expect, it, vi } from 'vitest';
import PageSkeleton from '~/components/loader/PageSkeleton.vue';
import Spinner from '~/components/loader/Spinner.vue';
import { card } from '../fixtures/api';
import NewsImage from '~/components/news/Image.vue';

describe('loaders', () => {
    it('draws the chosen spinner style and announces it to screen readers', async () => {
        const dots = await mountSuspended(Spinner, { props: { variant: 'dots' }, route: '/' });

        expect(dots.classes()).toContain('ld-spinner--dots');
        expect(dots.findAll('i')).toHaveLength(3);
        expect(dots.attributes('role')).toBe('status');
        expect(dots.get('.sr-only').text()).not.toBe('');

        const ring = await mountSuspended(Spinner, { props: { variant: 'ring', size: 'lg' }, route: '/' });

        expect(ring.classes()).toEqual(expect.arrayContaining(['ld-spinner--ring', 'ld-spinner--lg']));
        expect(ring.findAll('i')).toHaveLength(0);
    });

    it('uses ring and a skeleton + spinner mix when the admin has not chosen yet', async () => {
        const loader = await mountSuspended(
            defineComponent({
                setup() {
                    const l = useLoader();

                    return () => h('div', { 'data-mode': l.settings.value.mode, 'data-spinner': l.spinnerStyle.value, 'data-area': String(l.areaSkeleton.value), 'data-action': String(l.actionSpinner.value) });
                },
            }),
            { route: '/' },
        );

        expect(loader.attributes()).toMatchObject({ 'data-mode': 'both', 'data-spinner': 'ring', 'data-area': 'true', 'data-action': 'true' });
    });

    it.each(['home', 'article', 'list', 'text'] as const)('shows a hidden %s page skeleton', async (kind) => {
        const wrapper = await mountSuspended(PageSkeleton, { props: { kind }, route: '/' });

        expect(wrapper.attributes('aria-hidden')).toBe('true');
        expect(wrapper.findAll('.ld-skeleton').length).toBeGreaterThan(3);
    });

    it('lets a picture shimmer until it has loaded', async () => {
        // A picture that is still downloading when the page comes alive.
        const downloading = vi.spyOn(HTMLImageElement.prototype, 'complete', 'get').mockReturnValue(false);
        const wrapper = await mountSuspended(NewsImage, { props: { image: card.image }, route: '/' });

        expect(wrapper.find('img').exists()).toBe(true);
        expect(wrapper.classes()).toContain('ld-skeleton');

        await wrapper.get('img').trigger('load');

        expect(wrapper.classes()).not.toContain('ld-skeleton');
        downloading.mockRestore();
    });
});
