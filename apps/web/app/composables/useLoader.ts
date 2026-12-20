import type { LoaderSettingsPayload } from '~/types/api';

const DEFAULTS: LoaderSettingsPayload = { mode: 'both', top_bar: true, spinner: 'ring' };

/**
 * How the site shows loading, as chosen in the admin (Appearance Studio → Loading).
 * Skeletons stand in for pages and lists; spinners are for actions (sending a
 * form). "Skeleton" leaves actions to the button label, "Spinner" shows a
 * spinner for everything.
 */
export function useLoader() {
    const site = useSite();
    const settings = computed<LoaderSettingsPayload>(() => ({ ...DEFAULTS, ...(site.value?.appearance?.loader ?? {}) }));

    return {
        settings,
        /** Pages, lists and images load as skeletons. */
        areaSkeleton: computed(() => settings.value.mode !== 'spinner'),
        /** Sending a form and similar actions show a spinner. */
        actionSpinner: computed(() => settings.value.mode !== 'skeleton'),
        spinnerStyle: computed(() => settings.value.spinner),
        topBar: computed(() => settings.value.top_bar),
    };
}
