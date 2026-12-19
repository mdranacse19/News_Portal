export type ConsentChoice = 'granted' | 'denied';

const COOKIE = 'np_consent';

/**
 * Reader consent for analytics, AdSense, third-party ad code and social
 * embeds. When the newsroom does not require consent, everything is allowed.
 */
export function useConsent() {
    const site = useSite();
    const choice = useCookie<ConsentChoice | null>(COOKIE, {
        default: () => null,
        maxAge: 60 * 60 * 24 * 180,
        sameSite: 'lax',
        path: '/',
    });

    const required = computed(() => site.value?.consent.required ?? true);
    const allowed = computed(() => !required.value || choice.value === 'granted');
    const pending = computed(() => !!site.value && required.value && choice.value === null);

    function decide(value: ConsentChoice): void {
        choice.value = value;
    }

    return { choice, required, allowed, pending, decide };
}
