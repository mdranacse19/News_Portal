import type { PageType, SiteResponse, SiteSettings } from '~/types/api';

/**
 * Public site settings (social links, analytics, AdSense, consent), fetched
 * once per visit; they do not depend on the language.
 */
export function useSite() {
    const { $api } = useNuxtApp();
    const { data } = useAsyncData<SiteResponse>('site', () => $api<SiteResponse>('/site'), {
        dedupe: 'defer',
        getCachedData: (key, nuxtApp) => nuxtApp.payload.data[key] ?? nuxtApp.static.data[key],
    });

    return computed<SiteSettings | null>(() => data.value?.data ?? null);
}

/**
 * The site name from Appearance Studio, else the interface text `site.name`.
 * Every place that shows the name reads it from here so they never disagree.
 */
export function useSiteName() {
    const site = useSite();
    const { locale, t } = useI18n();

    return computed(() => site.value?.appearance?.theme.site_name?.[locale.value] || t('site.name'));
}

/** Page type of the current route, from `definePageMeta({ pageType })`. */
export function usePageType() {
    const route = useRoute();

    return computed<PageType>(() => route.meta.pageType ?? 'other');
}
