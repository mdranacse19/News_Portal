/**
 * Per-navigation state: clear the previous page's language alternates and
 * refresh the clock used for "5 minutes ago" labels.
 */
export default defineNuxtPlugin((nuxtApp) => {
    const alternates = useAlternates();
    const now = useNow();

    useRouter().beforeEach((to, from) => {
        if (to.path !== from.path) {
            alternates.value = null;
        }
    });

    if (import.meta.client) {
        nuxtApp.hook('page:finish', () => {
            now.value = Date.now();
        });
    }
});
