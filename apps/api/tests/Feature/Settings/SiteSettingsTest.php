<?php

use App\Models\MediaFile;
use App\Models\SeoDefault;
use App\Services\PublicApi\SeoBuilder;
use App\Services\RoleService;
use App\Support\SiteSettings;
use Inertia\Testing\AssertableInertia as Assert;

test('admins see every settings tab with defaults', function () {
    $this->actingAs(makeUser(RoleService::ADMIN))
        ->get(route('site-settings.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard/settings/Index')
            ->where('groups', ['general', 'social', 'analytics', 'adsense', 'seo'])
            ->where('editable', ['general', 'social', 'analytics', 'adsense', 'seo'])
            ->where('values.analytics.require_consent', true)
            ->where('values.adsense.page_types', SiteSettings::PAGE_TYPES)
            ->has('values.seo.bn.site_name'));
});

test('tabs follow the user permissions', function () {
    $this->actingAs(makeUserWithPermissions(['analytics_access', 'seo_access', 'seo_update']))
        ->get(route('site-settings.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('groups', ['analytics', 'seo'])
            ->where('editable', ['seo'])
            ->missing('values.general'));

    $this->actingAs(makeUser(RoleService::EDITOR))->get(route('site-settings.index'))->assertForbidden();
    $this->actingAs(makeUserWithPermissions(['analytics_access']))
        ->put(route('site-settings.update', 'analytics'), ['ga4_id' => 'G-ABC1234'])
        ->assertForbidden();
});

test('settings are validated and saved per group', function () {
    $admin = makeUser(RoleService::ADMIN);

    $this->actingAs($admin)
        ->put(route('site-settings.update', 'analytics'), ['ga4_id' => 'UA-1234', 'gtm_id' => 'GTM-1', 'require_consent' => false])
        ->assertSessionHasErrors(['ga4_id', 'gtm_id']);

    $this->actingAs($admin)
        ->put(route('site-settings.update', 'analytics'), ['ga4_id' => 'G-ABC1234XY', 'gtm_id' => null, 'require_consent' => false])
        ->assertSessionHasNoErrors()
        ->assertInertiaFlash('toast.type', 'success');

    $this->actingAs($admin)
        ->put(route('site-settings.update', 'adsense'), ['enabled' => true, 'publisher_id' => null])
        ->assertSessionHasErrors('publisher_id');

    $this->actingAs($admin)
        ->put(route('site-settings.update', 'adsense'), [
            'enabled' => true,
            'publisher_id' => 'ca-pub-1234567890123456',
            'auto_ads' => true,
            'page_types' => ['home', 'article'],
            'slots' => ['sidebar_top' => '1234567890', 'footer' => null],
        ])
        ->assertSessionHasNoErrors();

    $this->actingAs($admin)
        ->put(route('site-settings.update', 'social'), ['facebook_url' => 'http://insecure.example'])
        ->assertSessionHasErrors('facebook_url');

    expect(SiteSettings::group('analytics'))->toMatchArray(['ga4_id' => 'G-ABC1234XY', 'require_consent' => false])
        ->and(SiteSettings::group('adsense')['slots'])->toBe(['sidebar_top' => '1234567890']);

    $this->actingAs($admin)->put(route('site-settings.update', 'secrets'), [])->assertNotFound();
});

test('SEO defaults are saved per language', function () {
    $image = MediaFile::factory()->create();

    $this->actingAs(makeUser(RoleService::ADMIN))
        ->put(route('site-settings.update', 'seo'), [
            'bn' => ['site_name' => 'খবর', 'title_separator' => ' | ', 'default_description' => 'সর্বশেষ খবর', 'og_image_id' => $image->id, 'twitter_handle' => 'khobor'],
            'en' => ['site_name' => 'Khobor', 'title_separator' => ' - ', 'twitter_handle' => null],
        ])
        ->assertSessionHasNoErrors();

    expect(SeoDefault::query()->where('locale', 'bn')->sole())
        ->site_name->toBe('খবর')
        ->og_image_id->toBe($image->id)
        ->twitter_handle->toBe('@khobor')
        ->and(SeoDefault::query()->where('locale', 'en')->value('title_separator'))->toBe('-');
});

test('page titles join the site name with a spaced separator', function () {
    SeoDefault::query()->create(['locale' => 'en', 'site_name' => 'Khobor', 'title_separator' => '-']);

    expect(app(SeoBuilder::class)->build('en', ['title' => 'Budget', 'path' => '/en/budget'])['title'])
        ->toBe('Budget - Khobor');
});

test('support hours and the chat link are validated and reach the public site endpoint', function () {
    $admin = makeUser(RoleService::ADMIN);

    $this->actingAs($admin)
        ->put(route('site-settings.update', 'general'), ['chat_url' => 'http://insecure.example', 'support_hours' => str_repeat('x', 121)])
        ->assertSessionHasErrors(['chat_url', 'support_hours']);

    $this->actingAs($admin)
        ->put(route('site-settings.update', 'general'), ['chat_url' => 'https://wa.me/8801000000000', 'support_hours' => 'Sat–Thu, 9am–6pm'])
        ->assertSessionHasNoErrors();

    $this->getJson('/api/v1/site')
        ->assertOk()
        ->assertJsonPath('data.contact.chat_url', 'https://wa.me/8801000000000')
        ->assertJsonPath('data.contact.hours', 'Sat–Thu, 9am–6pm');
});
