/**
 * Reads the stored consent choice once the page has hydrated, so the first
 * client render matches the cacheable server HTML.
 */
export default defineNuxtPlugin((nuxtApp) => {
    nuxtApp.hook('app:mounted', () => {
        nuxtApp.runWithContext(() => useConsentChoice().restore());
    });
});
