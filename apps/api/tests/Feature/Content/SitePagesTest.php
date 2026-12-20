<?php

use App\Models\Page;
use App\Services\RoleService;
use App\Support\DefaultPages;
use Inertia\Testing\AssertableInertia as Assert;

test('starter About, Privacy and Terms pages exist and are linked in the footer', function () {
    expect(Page::query()->pluck('key')->all())->toEqualCanonicalizing(['about', 'privacy', 'terms']);

    $this->getJson('/api/v1/site')
        ->assertOk()
        ->assertJsonPath('data.pages.en.1.key', 'privacy')
        ->assertJsonPath('data.pages.en.1.url', '/en/page/privacy')
        ->assertJsonPath('data.pages.bn.0.url', '/page/about');
});

test('a published page is served by slug with SEO and language alternates', function () {
    $this->getJson('/api/v1/pages/privacy?locale=en')
        ->assertOk()
        ->assertJsonPath('data.title', 'Privacy policy')
        ->assertJsonPath('data.alternates.bn', '/page/privacy')
        ->assertJsonPath('meta.seo.canonical', config('news.frontend_url').'/en/page/privacy');
});

test('hidden pages are not served or linked', function () {
    Page::query()->where('key', 'terms')->update(['is_active' => false]);

    $this->getJson('/api/v1/pages/terms?locale=en')->assertNotFound();
    $this->getJson('/api/v1/site')
        ->assertOk()
        ->assertJsonCount(2, 'data.pages.en');
});

test('admins edit page text, which is sanitised and clears the starter flag', function () {
    $page = Page::query()->where('key', 'about')->sole();
    $admin = makeUser(RoleService::ADMIN);

    $this->actingAs($admin)
        ->get(route('pages.index'))
        ->assertInertia(fn (Assert $inertia) => $inertia
            ->component('dashboard/pages/Index')
            ->where('pages.0.is_placeholder', true));

    $this->actingAs($admin)
        ->put(route('pages.update', $page), [
            'is_active' => true,
            'show_in_footer' => true,
            'sort_order' => 0,
            'translations' => [
                'en' => ['title' => 'About Khobor', 'slug' => 'about', 'body' => '<p>Our story</p><script>alert(1)</script>'],
                'bn' => ['title' => 'আমাদের কথা', 'slug' => 'about', 'body' => '<p>আমাদের গল্প</p>'],
            ],
        ])
        ->assertRedirect(route('pages.index'))
        ->assertSessionHasNoErrors();

    $body = $page->refresh()->translation('en')?->body;

    expect($body)->toContain('Our story')->not->toContain('<script')
        ->and(DefaultPages::isPlaceholder($body))->toBeFalse();
});

test('editors without the Site Pages permission cannot open them', function () {
    $this->actingAs(makeUser(RoleService::EDITOR))
        ->get(route('pages.index'))
        ->assertForbidden();
});

test('the sitemap lists site pages', function () {
    $this->getJson('/api/v1/sitemap/pages')
        ->assertOk()
        ->assertJsonFragment(['path' => '/en/page/terms']);
});
