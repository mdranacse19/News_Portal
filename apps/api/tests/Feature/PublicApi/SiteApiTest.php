<?php

use App\Enums\AdPlacement;
use App\Models\Advertisement;
use App\Support\SiteSettings;
use Illuminate\Support\Facades\Cache;

test('the site endpoint exposes only public settings', function () {
    SiteSettings::save('general', ['contact_email' => 'news@example.com', 'notify_email' => 'private@example.com']);
    SiteSettings::save('social', ['facebook_url' => 'https://facebook.com/khobor', 'facebook_page_embed' => true]);
    SiteSettings::save('analytics', ['ga4_id' => 'G-ABC1234']);

    $response = $this->getJson('/api/v1/site')
        ->assertOk()
        ->assertJsonPath('data.contact.email', 'news@example.com')
        ->assertJsonPath('data.social.facebook', 'https://facebook.com/khobor')
        ->assertJsonPath('data.social.facebook_page_embed', true)
        ->assertJsonPath('data.analytics.ga4_id', 'G-ABC1234')
        ->assertJsonPath('data.consent.required', true)
        ->assertJsonPath('data.adsense.enabled', false)
        ->assertJsonPath('data.adsense.publisher_id', null);

    expect($response->getContent())->not->toContain('private@example.com');
});

test('AdSense is exposed only when enabled with a publisher ID', function () {
    SiteSettings::save('adsense', ['enabled' => true, 'publisher_id' => 'ca-pub-1234567890123456', 'page_types' => ['article'], 'slots' => ['footer' => '1234567890']]);

    $this->getJson('/api/v1/site')
        ->assertJsonPath('data.adsense.enabled', true)
        ->assertJsonPath('data.adsense.page_types', ['article'])
        ->assertJsonPath('data.adsense.slots.footer', '1234567890');
});

test('the cached site payload survives a serializing cache store', function () {
    config([
        'cache.stores.array.serialize' => true,
        'cache.serializable_classes' => false,
        'news.cache.ttl' => 60,
    ]);
    Cache::forgetDriver('array');
    SiteSettings::save('adsense', ['enabled' => true, 'publisher_id' => 'ca-pub-1234567890123456']);

    $this->getJson('/api/v1/site')->assertOk();

    expect($this->getJson('/api/v1/site')->getContent())
        ->toContain('"slots":{}')
        ->not->toContain('Incomplete');
});

test('impressions and clicks are counted once per visitor window', function () {
    $ad = Advertisement::query()->create(['name' => 'Bank', 'placement' => AdPlacement::SIDEBAR_TOP, 'type' => 'html', 'html_code' => '<i></i>']);

    $this->postJson("/api/v1/ads/{$ad->id}/impression")->assertNoContent();
    $this->postJson("/api/v1/ads/{$ad->id}/impression")->assertNoContent();
    $this->postJson("/api/v1/ads/{$ad->id}/click")->assertNoContent();
    $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.9'])->postJson("/api/v1/ads/{$ad->id}/impression")->assertNoContent();

    expect($ad->refresh())->impressions->toBe(2)->clicks->toBe(1);
});

test('paused or missing ads are not counted', function () {
    $paused = Advertisement::query()->create(['name' => 'Off', 'placement' => AdPlacement::FOOTER, 'type' => 'html', 'html_code' => '<i></i>', 'is_active' => false]);

    $this->postJson("/api/v1/ads/{$paused->id}/impression")->assertNotFound();
    $this->postJson('/api/v1/ads/99999/click')->assertNotFound();
    $this->postJson('/api/v1/ads/abc/click')->assertNotFound();

    expect($paused->refresh()->impressions)->toBe(0);
});
