<?php

use App\Enums\AdPlacement;
use App\Models\Advertisement;
use App\Models\Banner;
use App\Models\ContactMessage;
use App\Models\MediaFile;

function contactPayload(array $overrides = []): array
{
    return [
        'name' => 'Rahim Uddin',
        'email' => 'rahim@example.com',
        'phone' => '+880 1711-000000',
        'subject' => 'News tip',
        'message' => 'There is a story worth covering in my area.',
        'locale' => 'bn',
        ...$overrides,
    ];
}

test('a contact message is stored for the newsroom', function () {
    $this->postJson('/api/v1/contact', contactPayload(['name' => '<b>Rahim</b> Uddin']))
        ->assertCreated()
        ->assertJsonPath('message', 'ধন্যবাদ! আপনার বার্তা আমাদের কাছে পৌঁছেছে।');

    $message = ContactMessage::query()->sole();

    expect($message)
        ->name->toBe('Rahim Uddin')
        ->email->toBe('rahim@example.com')
        ->locale->toBe('bn')
        ->status->toBe('new')
        ->ip->toBe('127.0.0.1');
});

test('contact messages are validated', function () {
    $this->postJson('/api/v1/contact', contactPayload(['email' => 'not-an-email', 'message' => 'short', 'phone' => 'call me']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['email', 'message', 'phone']);

    expect(ContactMessage::query()->count())->toBe(0);
});

test('the honeypot drops bot submissions quietly', function () {
    $this->postJson('/api/v1/contact', contactPayload(['website' => 'http://spam.example']))->assertCreated();

    expect(ContactMessage::query()->count())->toBe(0);
});

test('contact submissions are rate limited per visitor', function () {
    config(['news.contact_rate_limit.per_minute' => 2]);

    $this->postJson('/api/v1/contact', contactPayload())->assertCreated();
    $this->postJson('/api/v1/contact', contactPayload())->assertCreated();
    $this->postJson('/api/v1/contact', contactPayload())->assertTooManyRequests();

    expect(ContactMessage::query()->count())->toBe(2);
});

test('ads are served per placement, locale and device', function () {
    $image = MediaFile::factory()->create();
    Advertisement::query()->create(['name' => 'Bank', 'placement' => AdPlacement::SIDEBAR_TOP, 'type' => 'image', 'media_file_id' => $image->id, 'link_url' => 'https://bank.example', 'priority' => 1]);
    Advertisement::query()->create(['name' => 'Telecom', 'placement' => AdPlacement::SIDEBAR_TOP, 'type' => 'html', 'html_code' => '<div>Ad</div>', 'priority' => 5, 'device' => 'desktop']);
    Advertisement::query()->create(['name' => 'AdSense', 'placement' => AdPlacement::SIDEBAR_TOP, 'type' => 'adsense', 'adsense_slot' => '1234567890', 'device' => 'mobile']);
    Advertisement::query()->create(['name' => 'Future', 'placement' => AdPlacement::SIDEBAR_TOP, 'type' => 'html', 'html_code' => '<i></i>', 'starts_at' => now()->addDay()]);
    Advertisement::query()->create(['name' => 'Paused', 'placement' => AdPlacement::SIDEBAR_TOP, 'type' => 'html', 'html_code' => '<i></i>', 'is_active' => false]);
    Advertisement::query()->create(['name' => 'English', 'placement' => AdPlacement::SIDEBAR_TOP, 'type' => 'html', 'html_code' => '<i></i>', 'locale' => 'en']);
    Banner::query()->create(['placement' => AdPlacement::SIDEBAR_TOP, 'title' => 'Subscribe', 'media_file_id' => $image->id]);

    $this->getJson('/api/v1/ads/sidebar_top?locale=bn')
        ->assertOk()
        ->assertJsonPath('data.placement', 'sidebar_top')
        ->assertJsonPath('data.banners.0.title', 'Subscribe')
        ->assertJsonCount(3, 'data.ads')
        ->assertJsonPath('data.ads.0.name', 'Telecom')
        ->assertJsonPath('data.ads.0.html', '<div>Ad</div>')
        ->assertJsonPath('data.ads.0.image', null)
        ->assertJsonPath('data.ads.1.name', 'Bank')
        ->assertJsonPath('data.ads.1.link_url', 'https://bank.example')
        ->assertJsonPath('data.ads.2.adsense_slot', '1234567890');

    expect(collect($this->getJson('/api/v1/ads/sidebar_top?locale=bn&device=mobile')->json('data.ads'))->pluck('name')->all())
        ->toBe(['Bank', 'AdSense']);
    expect(collect($this->getJson('/api/v1/ads/sidebar_top?locale=en')->json('data.ads'))->pluck('name'))
        ->toContain('English');

    $this->getJson('/api/v1/ads/nowhere')->assertNotFound();
    $this->getJson('/api/v1/ads/sidebar_top?device=watch')->assertUnprocessable();
});
