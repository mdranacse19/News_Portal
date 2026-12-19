/**
 * Baseline security headers for every public response. The CSP only covers
 * directives that cannot break AdSense / GTM (they load scripts from many
 * Google origins, so script-src is left to the ad networks).
 */
export default defineEventHandler((event) => {
    const { public: config } = useRuntimeConfig(event);
    const secure = String(config.siteUrl).startsWith('https://');

    const csp = ["base-uri 'self'", "object-src 'none'", "frame-ancestors 'self'", "form-action 'self'"];

    if (secure) {
        csp.push('upgrade-insecure-requests');
    }

    setResponseHeaders(event, {
        'Content-Security-Policy': csp.join('; '),
        'X-Content-Type-Options': 'nosniff',
        'X-Frame-Options': 'SAMEORIGIN',
        'Referrer-Policy': 'strict-origin-when-cross-origin',
        'Permissions-Policy': 'camera=(), microphone=(), geolocation=(), payment=(), usb=()',
        // Share dialogs and ad clicks open popups that must keep working.
        'Cross-Origin-Opener-Policy': 'same-origin-allow-popups',
        ...(secure ? { 'Strict-Transport-Security': 'max-age=31536000; includeSubDomains' } : {}),
    });
});
