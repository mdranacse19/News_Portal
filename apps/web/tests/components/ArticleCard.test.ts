import { mountSuspended } from '@nuxt/test-utils/runtime';
import { describe, expect, it } from 'vitest';
import ArticleCard from '~/components/news/ArticleCard.vue';
import { card } from '../fixtures/api';

describe('ArticleCard', () => {
    it('links the headline to the story and shows its section', async () => {
        const wrapper = await mountSuspended(ArticleCard, { props: { article: card }, route: '/bn' });
        const link = wrapper.get('h3 a');

        expect(link.text()).toBe(card.title);
        expect(decodeURIComponent(link.attributes('href')!)).toBe(card.url);
        expect(wrapper.text()).toContain('জাতীয়');
        expect(wrapper.find('img').attributes('loading')).toBe('lazy');
    });

    it('renders the lead variant eagerly with a summary and the requested heading level', async () => {
        const wrapper = await mountSuspended(ArticleCard, {
            props: { article: card, variant: 'lead', priority: true, level: 2 },
            route: '/bn',
        });

        expect(wrapper.find('h2').exists()).toBe(true);
        expect(wrapper.text()).toContain(card.summary!);
        expect(wrapper.get('img').attributes('fetchpriority')).toBe('high');
        expect(wrapper.get('img').attributes('srcset')).toContain('1600w');
    });

    it('prefers the kicker over the section and flags video stories', async () => {
        const wrapper = await mountSuspended(ArticleCard, {
            props: { article: { ...card, kicker: 'বিশেষ', has_video: true } },
            route: '/bn',
        });

        expect(wrapper.text()).toContain('বিশেষ');
        expect(wrapper.find('[aria-label="ভিডিও"]').exists()).toBe(true);
    });

    it('renders the compact variant without an image', async () => {
        const wrapper = await mountSuspended(ArticleCard, { props: { article: card, variant: 'compact' }, route: '/bn' });

        expect(wrapper.find('img').exists()).toBe(false);
    });
});
