<?php

use App\Models\Article;
use App\Models\MediaFile;
use App\Models\Setting;
use App\Services\RoleService;
use App\Support\AppearanceSettings;
use Inertia\Testing\AssertableInertia as Assert;

test('appearance studio requires appearance permissions', function () {
    $this->actingAs(makeUser(RoleService::MODERATOR))
        ->get(route('appearance.index'))
        ->assertForbidden();

    $this->actingAs(makeUserWithPermissions(['appearance_access']))
        ->get(route('appearance.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard/appearance/Index')
            ->where('editable', false)
            ->has('presets'));

    $this->actingAs(makeUserWithPermissions(['appearance_access']))
        ->put(route('appearance.update', 'theme'), ['brand_color' => '#0F4C81'])
        ->assertForbidden();
});

test('theme, navigation, and homepage appearance settings reach the public APIs', function () {
    $admin = makeUser(RoleService::ADMIN);
    $logo = MediaFile::factory()->create();
    $older = Article::factory()->published()->featured()->create(['published_at' => now()->subDay()]);
    $newer = Article::factory()->published()->featured()->create(['published_at' => now()]);

    $this->actingAs($admin)
        ->put(route('appearance.update', 'theme'), [
            'brand_color' => 'not-a-hex',
        ])
        ->assertSessionHasErrors('brand_color');

    $this->actingAs($admin)
        ->put(route('appearance.update', 'theme'), [
            'brand_color' => '#0F4C81',
            'brand_dark_color' => '#0A355C',
            'brand_tint_color' => '#EBF3FA',
            'footer_bg_color' => '#0B1320',
            'logo_light_id' => $logo->id,
            'logo_dark_id' => null,
            'favicon_id' => null,
            'site_name' => ['bn' => 'দৈনিক প্রবাহ', 'en' => 'Daily Probaho'],
            'tagline' => ['bn' => 'সত্যের সন্ধানে', 'en' => 'In pursuit of truth'],
        ])
        ->assertSessionHasNoErrors();

    $this->actingAs($admin)
        ->put(route('appearance.update', 'navigation'), [
            'masthead_layout' => 'centered',
            'sticky_nav' => true,
            'show_date_bar' => true,
            'show_trending_bar' => true,
            'header_links' => [
                ['url' => 'https://epaper.example.com', 'new_tab' => true, 'label' => ['bn' => 'ই-পেপার', 'en' => 'E-Paper']],
            ],
            'footer_about' => ['bn' => 'আমাদের পরিচিতি', 'en' => 'About our newsroom'],
            'footer_copyright' => ['bn' => null, 'en' => '© 2026 Daily Probaho'],
            'footer_links' => [
                ['url' => '/privacy', 'new_tab' => false, 'label' => ['bn' => 'গোপনীয়তা নীতি', 'en' => 'Privacy Policy']],
            ],
        ])
        ->assertSessionHasNoErrors();

    $this->actingAs($admin)
        ->put(route('appearance.update', 'homepage'), [
            'hero_layout' => 'magazine',
            'pinned_lead_article_id' => $older->id,
            'show_latest' => true,
            'show_popular' => false,
            'show_trending_strip' => true,
        ])
        ->assertSessionHasNoErrors();

    $this->getJson('/api/v1/site')
        ->assertOk()
        ->assertJsonPath('data.appearance.theme.brand_color', '#0F4C81')
        ->assertJsonPath('data.appearance.theme.site_name.en', 'Daily Probaho')
        ->assertJsonPath('data.appearance.navigation.masthead_layout', 'centered')
        ->assertJsonPath('data.appearance.navigation.header_links.0.label.en', 'E-Paper')
        ->assertJsonPath('data.appearance.homepage.hero_layout', 'magazine');

    $this->getJson('/api/v1/home')
        ->assertOk()
        ->assertJsonPath('data.featured.0.id', $older->id)
        ->assertJsonPath('data.featured.1.id', $newer->id)
        ->assertJsonPath('data.layout.hero_layout', 'magazine')
        ->assertJsonPath('data.layout.show_popular', false);
});

test('loading style defaults to skeletons for pages and spinners for actions', function () {
    $this->getJson('/api/v1/site')
        ->assertOk()
        ->assertJsonPath('data.appearance.loader', ['mode' => 'both', 'top_bar' => true, 'spinner' => 'ring']);

    $this->actingAs(makeUser(RoleService::EDITOR))
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('loader', ['mode' => 'both', 'topBar' => true, 'spinner' => 'ring']));
});

test('the loading style is chosen separately for the website and the admin', function () {
    $admin = makeUser(RoleService::ADMIN);

    $this->actingAs($admin)
        ->put(route('appearance.update', 'loader'), [
            'public_mode' => 'sparkles',
            'public_top_bar' => true,
            'admin_mode' => 'spinner',
            'admin_top_bar' => false,
            'spinner_style' => 'ring',
        ])
        ->assertSessionHasErrors('public_mode');

    $this->actingAs($admin)
        ->put(route('appearance.update', 'loader'), [
            'public_mode' => 'skeleton',
            'public_top_bar' => false,
            'admin_mode' => 'spinner',
            'admin_top_bar' => true,
            'spinner_style' => 'dots',
        ])
        ->assertSessionHasNoErrors();

    $this->getJson('/api/v1/site')
        ->assertJsonPath('data.appearance.loader', ['mode' => 'skeleton', 'top_bar' => false, 'spinner' => 'dots']);

    $this->actingAs($admin)
        ->get(route('appearance.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('values.loader.public_mode', 'skeleton')
            ->where('values.loader.admin_mode', 'spinner')
            ->where('loader', ['mode' => 'spinner', 'topBar' => true, 'spinner' => 'dots']));
});

test('an unknown stored loading style falls back to the default', function () {
    Setting::put('appearance_loader', 'public_mode', 'bogus');
    Setting::put('appearance_loader', 'spinner_style', 'bogus');

    expect(AppearanceSettings::loader())->toMatchArray(['public_mode' => 'both', 'spinner_style' => 'ring']);
});
