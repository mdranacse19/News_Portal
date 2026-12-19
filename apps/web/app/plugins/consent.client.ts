/**
 * Reads the stored consent choice once the page has fully hydrated, so the
 * first client render matches the cacheable server HTML.
 */
export default defineNuxtPlugin((nuxtApp) => {
    onNuxtReady(() => {
        nuxtApp.runWithContext(() => useConsentChoice().restore());
    });
});
