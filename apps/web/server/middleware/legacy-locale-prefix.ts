/**
 * The default language is served without a prefix. Old links that still carry
 * its code (e.g. `/bn/...`) are sent to the single canonical address with a
 * permanent redirect.
 *
 * This is done here and not in `routeRules`: the wildcard redirect writes the
 * decoded path (Bengali slugs) into the Location header, which Node rejects.
 */
export default defineEventHandler((event) => {
    const raw = event.path;
    const prefix = `/${defaultLocaleCode()}`;

    if (raw === prefix || raw.startsWith(`${prefix}/`) || raw.startsWith(`${prefix}?`)) {
        const rest = raw.slice(prefix.length);
        const target = rest === '' || rest.startsWith('?') ? `/${rest}` : rest;

        // Encode only what a header cannot carry; existing %XX sequences stay as they are.
        const safe = target.replace(/[^\x21-\x7E]/g, (character) => encodeURIComponent(character));

        return sendRedirect(event, safe, 301);
    }
});
