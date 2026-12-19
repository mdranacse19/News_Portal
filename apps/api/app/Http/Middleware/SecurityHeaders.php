<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Baseline security headers on every response, plus a nonce-based Content
 * Security Policy on HTML pages (the Inertia admin). Inline scripts must
 * carry the nonce from Vite::cspNonce().
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $csp = $this->cspApplies($request);
        $nonce = $csp ? Vite::useCspNonce() : null;

        $response = $next($request);

        $headers = $response->headers;
        $headers->set('X-Content-Type-Options', 'nosniff');
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $headers->set('X-Frame-Options', 'SAMEORIGIN', false);
        $headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(), usb=(), interest-cohort=()');
        $headers->set('Cross-Origin-Opener-Policy', 'same-origin');

        $hsts = (int) config('security.hsts_max_age', 0);

        if ($hsts > 0 && $request->isSecure()) {
            $headers->set('Strict-Transport-Security', "max-age={$hsts}; includeSubDomains");
        }

        if ($nonce !== null && str_contains((string) $headers->get('Content-Type'), 'text/html')) {
            $name = config('security.csp.report_only')
                ? 'Content-Security-Policy-Report-Only'
                : 'Content-Security-Policy';

            $headers->set($name, $this->policy($request, $nonce));
        }

        return $response;
    }

    private function cspApplies(Request $request): bool
    {
        if (! config('security.csp.enabled') || $request->is('api/*')) {
            return false;
        }

        return ! $request->is(...(array) config('security.csp.except', []));
    }

    private function policy(Request $request, string $nonce): string
    {
        $assets = [...$this->assetOrigin(), ...$this->viteDevServer()];
        $frames = array_filter([
            ...(array) config('security.csp.frame_src', []),
            (string) config('news.frontend_url'),
        ]);

        $directives = [
            'default-src' => ["'self'"],
            'script-src' => ["'self'", "'nonce-{$nonce}'", ...$assets],
            // PrimeVue and Vue transitions inject <style> at runtime.
            'style-src' => ["'self'", "'unsafe-inline'", ...$assets],
            'img-src' => ["'self'", 'data:', 'blob:', 'https:', ...$assets],
            'media-src' => ["'self'", 'blob:', 'https:'],
            'font-src' => ["'self'", 'data:', ...$assets],
            'connect-src' => ["'self'", ...$assets, ...array_map(fn (string $origin) => preg_replace('/^http/', 'ws', $origin), $this->viteDevServer())],
            'frame-src' => ["'self'", ...$frames],
            'frame-ancestors' => ["'self'"],
            'form-action' => ["'self'"],
            'base-uri' => ["'self'"],
            'object-src' => ["'none'"],
        ];

        $policy = collect($directives)
            ->map(fn (array $sources, string $name) => $name.' '.implode(' ', array_unique($sources)))
            ->implode('; ');

        return $request->isSecure() ? $policy.'; upgrade-insecure-requests' : $policy;
    }

    /**
     * Built assets are linked through ASSET_URL / APP_URL, which may differ from
     * the host the admin is opened on.
     *
     * @return list<string>
     */
    private function assetOrigin(): array
    {
        return $this->origin((string) (config('app.asset_url') ?: config('app.url')));
    }

    /**
     * Origin of the Vite dev server while `npm run dev` is running.
     *
     * @return list<string>
     */
    private function viteDevServer(): array
    {
        return Vite::isRunningHot()
            ? $this->origin(trim((string) file_get_contents(Vite::hotFile())))
            : [];
    }

    /**
     * @return list<string>
     */
    private function origin(string $url): array
    {
        $parts = parse_url($url);

        if (! is_array($parts) || ! isset($parts['scheme'], $parts['host'])) {
            return [];
        }

        return [$parts['scheme'].'://'.$parts['host'].(isset($parts['port']) ? ':'.$parts['port'] : '')];
    }
}
