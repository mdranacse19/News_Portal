<?php

test('admin pages get a nonce-based content security policy', function () {
    $response = $this->get(route('login'))->assertOk();

    $csp = (string) $response->headers->get('Content-Security-Policy');
    preg_match("/'nonce-([^']+)'/", $csp, $match);

    expect($match[1] ?? null)->not->toBeNull()
        ->and($csp)->toContain("default-src 'self'")
        ->toContain("object-src 'none'")
        ->toContain("frame-ancestors 'self'")
        ->toContain("base-uri 'self'")
        ->not->toContain("script-src 'self' 'unsafe-inline'")
        // The inline theme script carries the same nonce.
        ->and($response->getContent())->toContain('<script nonce="'.$match[1].'">');

    $response->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeader('Cross-Origin-Opener-Policy', 'same-origin')
        ->assertHeaderMissing('Strict-Transport-Security');
});

test('every request gets a fresh nonce', function () {
    $first = $this->get(route('login'))->headers->get('Content-Security-Policy');
    $second = $this->get(route('login'))->headers->get('Content-Security-Policy');

    expect($first)->not->toBe($second);
});

test('the policy can run report-only or be disabled', function () {
    config(['security.csp.report_only' => true]);

    $this->get(route('login'))
        ->assertHeaderMissing('Content-Security-Policy')
        ->assertHeader('Content-Security-Policy-Report-Only');

    config(['security.csp.enabled' => false]);

    $this->get(route('login'))
        ->assertHeaderMissing('Content-Security-Policy')
        ->assertHeaderMissing('Content-Security-Policy-Report-Only')
        ->assertHeader('X-Content-Type-Options', 'nosniff');
});

test('api responses get the baseline headers but no page policy', function () {
    $this->getJson('/api/v1/locales')
        ->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeaderMissing('Content-Security-Policy');
});

test('hsts is only sent over https', function () {
    $this->get('https://localhost/login')
        ->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');

    expect($this->get('https://localhost/login')->headers->get('Content-Security-Policy'))
        ->toContain('upgrade-insecure-requests');
});
