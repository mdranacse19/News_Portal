import { router } from '@inertiajs/vue3';
import { onBeforeUnmount, onMounted, toValue, watch } from 'vue';
import type { MaybeRefOrGetter } from 'vue';

const DEFAULT_MESSAGE =
    'You have unsaved changes. Leave this page and lose them?';

/**
 * Warn before leaving a page with unsaved edits: in-app links (Inertia) and
 * closing or reloading the tab. Submits, partial reloads and same-page
 * filter changes are not interrupted.
 */
export function useUnsavedChanges(
    dirty: MaybeRefOrGetter<boolean>,
    message: string = DEFAULT_MESSAGE,
) {
    let stopListening: (() => void) | null = null;

    function onBeforeUnload(event: BeforeUnloadEvent): void {
        if (toValue(dirty)) {
            event.preventDefault();
        }
    }

    onMounted(() => {
        window.addEventListener('beforeunload', onBeforeUnload);
        stopListening = router.on('before', (event) => {
            const visit = event.detail.visit;

            if (
                !toValue(dirty) ||
                visit.method !== 'get' ||
                visit.prefetch ||
                visit.only.length > 0 ||
                visit.url.pathname === window.location.pathname
            ) {
                return;
            }

            if (!window.confirm(message)) {
                event.preventDefault();
            }
        });
    });

    onBeforeUnmount(() => {
        window.removeEventListener('beforeunload', onBeforeUnload);
        stopListening?.();
    });

    /** For in-page actions that would throw edits away (e.g. switching language). */
    function confirmDiscard(): boolean {
        return !toValue(dirty) || window.confirm(message);
    }

    return { confirmDiscard };
}

type GuardedForm = {
    isDirty: boolean;
    processing: boolean;
    wasSuccessful: boolean;
    defaults(): unknown;
};

/**
 * `useUnsavedChanges` for Inertia forms that stay on the page after saving:
 * a successful save becomes the new baseline, so only later edits count.
 */
export function useFormGuard(...forms: GuardedForm[]) {
    for (const form of forms) {
        watch(
            () => form.processing,
            (now, before) => {
                if (before && !now && form.wasSuccessful) {
                    form.defaults();
                }
            },
        );
    }

    return useUnsavedChanges(() =>
        forms.some((form) => form.isDirty && !form.processing),
    );
}
