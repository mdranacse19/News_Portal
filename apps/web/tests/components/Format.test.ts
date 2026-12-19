import { mountSuspended } from '@nuxt/test-utils/runtime';
import { describe, expect, it } from 'vitest';
import { defineComponent, h } from 'vue';

const NOW = Date.parse('2026-12-19T12:00:00+06:00');

const Probe = defineComponent({
    props: { iso: { type: String, required: true } },
    setup(props) {
        useNow().value = NOW;
        const format = useFormat();

        return () =>
            h('div', [
                h('span', { id: 'relative' }, format.relative(props.iso)),
                h('span', { id: 'date' }, format.date(props.iso)),
                h('span', { id: 'number' }, format.number(1234)),
            ]);
    },
});

describe('useFormat', () => {
    it('uses Bengali digits, relative times and the Dhaka time zone in the Bengali edition', async () => {
        const wrapper = await mountSuspended(Probe, { props: { iso: '2026-12-19T10:00:00+06:00' }, route: '/bn' });

        // ICU versions differ on ঘন্টা / ঘণ্টা.
        expect(wrapper.get('#relative').text()).toMatch(/^২ ঘ[নণ]্টা আগে$/);
        expect(wrapper.get('#number').text()).toBe('১,২৩৪');
        expect(wrapper.get('#date').text()).toContain('১৯ ডিসেম্বর, ২০২৬');
        expect(wrapper.get('#date').text()).toContain('১০:০০');
    });

    it('says "just now" for the last minute and falls back to the date after a week', async () => {
        const recent = await mountSuspended(Probe, { props: { iso: '2026-12-19T11:59:40+06:00' }, route: '/en' });
        expect(recent.get('#relative').text()).toBe('Just now');

        const old = await mountSuspended(Probe, { props: { iso: '2026-11-01T08:00:00+06:00' }, route: '/en' });
        expect(old.get('#relative').text()).toBe('November 1, 2026');
        expect(old.get('#number').text()).toBe('1,234');
    });
});
