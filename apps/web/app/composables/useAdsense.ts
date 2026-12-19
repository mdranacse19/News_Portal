/**
 * Whether the AdSense library may load on this page: enabled in settings,
 * allowed for the page type and by consent, and either auto ads are on or a
 * slot on the page asked for it.
 */
export function useAdsense() {
    const site = useSite();
    const pageType = usePageType();
    const { allowed } = useConsent();
    const requested = useState('adsense-requested', () => false);

    const config = computed(() => site.value?.adsense);
    const available = computed(
        () => !!config.value?.enabled && !!config.value.publisher_id && config.value.page_types.includes(pageType.value) && allowed.value,
    );
    const load = computed(() => available.value && (config.value!.auto_ads || requested.value));

    function slotFor(placement: string): string | null {
        return available.value ? (config.value?.slots[placement] ?? null) : null;
    }

    return { config, available, load, requested, slotFor };
}
