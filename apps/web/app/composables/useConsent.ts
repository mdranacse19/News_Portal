export type ConsentChoice = 'granted' | 'denied';

const COOKIE = 'np_consent';

/**
 * The reader's stored choice. It is restored from the cookie in the browser
 * once the app has mounted and never while rendering on the server, so the
 * server HTML is identical for every visitor and can be cached by the CDN.
 */
export function useConsentChoice() {
    const cookie = useCookie<ConsentChoice | null>(COOKIE, {
        default: () => null,
        maxAge: 60 * 60 * 24 * 180,
        sameSite: 'lax',
        path: '/',
    });
    const choice = useState<ConsentChoice | null>('consent-choice', () => null);
    const restored = useState('consent-restored', () => false);

    function restore(): void {
        choice.value = cookie.value ?? null;
        restored.value = true;
    }

    function decide(value: ConsentChoice): void {
        const withdrawn = choice.value === 'granted' && value === 'denied';

        cookie.value = value;
        choice.value = value;
        restored.value = true;

        // Trackers already loaded cannot be unloaded; a fresh page drops them.
        if (withdrawn && import.meta.client) {
            window.location.reload();
        }
    }

    /** Clears the stored choice so the cookie banner asks again. */
    function reopen(): void {
        cookie.value = null;
        choice.value = null;
        restored.value = true;
    }

    return { choice, restored, restore, decide, reopen };
}

/**
 * Reader consent for analytics, AdSense, third-party ad code and social
 * embeds. When the newsroom does not require consent, everything is allowed.
 */
export function useConsent() {
    const site = useSite();
    const { choice, restored, decide, reopen } = useConsentChoice();

    const required = computed(() => site.value?.consent.required ?? true);
    const allowed = computed(() => !required.value || (restored.value && choice.value === 'granted'));
    const pending = computed(() => !!site.value && required.value && restored.value && choice.value === null);

    return { choice, required, allowed, pending, decide, reopen };
}

/** The published Site Page with a given key (e.g. privacy) in the current language. */
export function useSitePage(key: string) {
    const site = useSite();
    const { locale } = useI18n();

    return computed(() => site.value?.pages?.[locale.value]?.find((page) => page.key === key) ?? null);
}
