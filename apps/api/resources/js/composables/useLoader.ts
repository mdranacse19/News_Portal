import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import type { LoaderSettings } from '@/types/content';

const DEFAULTS: LoaderSettings = {
    mode: 'both',
    topBar: true,
    spinner: 'ring',
};

/**
 * How this admin shows loading, as chosen in Appearance Studio → Loading.
 * Skeletons stand in for pages and lists; spinners are for actions (saving,
 * deleting). "Skeleton" leaves actions to the button label, "Spinner" shows a
 * spinner for everything.
 */
export function useLoader() {
    const page = usePage();
    const settings = computed<LoaderSettings>(() => ({
        ...DEFAULTS,
        ...page.props.loader,
    }));

    return {
        settings,
        /** Pages and lists load as skeletons. */
        areaSkeleton: computed(() => settings.value.mode !== 'spinner'),
        /** Saving and other actions show a spinner. */
        actionSpinner: computed(() => settings.value.mode !== 'skeleton'),
        spinnerStyle: computed(() => settings.value.spinner),
        topBar: computed(() => settings.value.topBar),
    };
}
