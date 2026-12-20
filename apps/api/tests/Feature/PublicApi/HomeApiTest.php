<?php

use App\Enums\AdPlacement;
use App\Enums\HomepageSectionType;
use App\Models\Article;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Gallery;
use App\Models\HomepageSection;

test('the homepage bundles breaking, featured, latest and popular stories', function () {
    $breaking = Article::factory()->published()->breaking()->create(['view_count' => 10]);
    $featured = Article::factory()->published()->featured()->create();
    $plain = Article::factory()->published()->create(['view_count' => 50]);
    $old = Article::factory()->published()->create(['published_at' => now()->subDays(30), 'view_count' => 500]);
    Article::factory()->featured()->create();

    $response = $this->getJson('/api/v1/home?locale=en')->assertOk();

    expect(collect($response->json('data.breaking'))->pluck('id')->all())->toBe([$breaking->id])
        ->and(collect($response->json('data.featured'))->pluck('id')->all())->toBe([$featured->id])
        ->and(collect($response->json('data.latest'))->pluck('id'))->not->toContain($featured->id)
        ->and(collect($response->json('data.latest'))->pluck('id'))->toContain($plain->id, $breaking->id, $old->id)
        ->and(collect($response->json('data.popular'))->pluck('id')->take(2)->all())->toBe([$plain->id, $breaking->id])
        ->and(collect($response->json('data.popular'))->pluck('id')->last())->toBe($old->id);

    $response
        ->assertJsonPath('meta.locale', 'en')
        ->assertJsonPath('meta.seo.canonical', 'http://localhost:3000/en')
        ->assertJsonPath('meta.seo.og.type', 'website');
});

test('homepage sections render in order and empty ones are skipped', function () {
    $sport = Category::factory()->named(['bn' => 'খেলা', 'en' => 'Sport'])->create();
    $cricket = Category::factory()->named(['bn' => 'ক্রিকেট', 'en' => 'Cricket'])->create(['parent_id' => $sport->id]);
    $story = Article::factory()->published()->create(['category_id' => $cricket->id]);
    $gallery = Gallery::factory()->published()->create();

    HomepageSection::query()->create(['type' => HomepageSectionType::PHOTO_GALLERY, 'title' => ['bn' => 'ছবি', 'en' => 'Pictures'], 'sort_order' => 2]);
    HomepageSection::query()->create(['type' => HomepageSectionType::CATEGORY, 'category_id' => $sport->id, 'settings' => ['limit' => 4, 'layout' => 'grid'], 'sort_order' => 1]);
    HomepageSection::query()->create(['type' => HomepageSectionType::VIDEO, 'title' => ['en' => 'Watch'], 'sort_order' => 3]);
    HomepageSection::query()->create(['type' => HomepageSectionType::LATEST, 'is_active' => false]);

    $this->getJson('/api/v1/home?locale=en')
        ->assertOk()
        ->assertJsonCount(2, 'data.sections')
        ->assertJsonPath('data.sections.0.type', 'category')
        ->assertJsonPath('data.sections.0.title', 'Sport')
        ->assertJsonPath('data.sections.0.layout', 'grid')
        ->assertJsonPath('data.sections.0.category.url', '/en/category/sport')
        ->assertJsonPath('data.sections.0.item_type', 'article')
        ->assertJsonPath('data.sections.0.items.0.id', $story->id)
        ->assertJsonPath('data.sections.1.title', 'Pictures')
        ->assertJsonPath('data.sections.1.item_type', 'gallery')
        ->assertJsonPath('data.sections.1.items.0.id', $gallery->id);
});

test('the homepage includes live banners grouped by placement', function () {
    Banner::query()->create(['placement' => AdPlacement::HOME_TOP, 'title' => 'Election special', 'link_url' => 'https://example.com']);
    Banner::query()->create(['placement' => AdPlacement::HOME_TOP, 'title' => 'Bangla only', 'locale' => 'bn']);
    Banner::query()->create(['placement' => AdPlacement::HOME_MIDDLE, 'title' => 'Expired', 'ends_at' => now()->subDay()]);
    Banner::query()->create(['placement' => AdPlacement::ARTICLE_TOP, 'title' => 'Article only']);

    $this->getJson('/api/v1/home?locale=en')
        ->assertOk()
        ->assertJsonPath('data.banners.home_top.0.title', 'Election special')
        ->assertJsonCount(1, 'data.banners.home_top')
        ->assertJsonMissingPath('data.banners.home_middle')
        ->assertJsonMissingPath('data.banners.article_top');

    $this->getJson('/api/v1/home?locale=bn')->assertJsonCount(2, 'data.banners.home_top');
});

test('locales are listed with the default first', function () {
    $this->getJson('/api/v1/locales')
        ->assertOk()
        ->assertJsonPath('data.0.code', 'bn')
        ->assertJsonPath('data.0.name', 'বাংলা')
        ->assertJsonPath('data.0.language', 'bn-BD')
        ->assertJsonPath('data.0.dir', 'ltr')
        ->assertJsonPath('data.0.is_default', true)
        ->assertJsonPath('data.1.code', 'en')
        ->assertJsonPath('meta.default', 'bn');
});

test('a section titled only in Bangla shows its built-in label on English pages', function () {
    Article::factory()->published()->create();
    HomepageSection::query()->create(['type' => HomepageSectionType::LATEST, 'title' => ['bn' => 'সর্বশেষ'], 'sort_order' => 1]);

    $this->getJson('/api/v1/home?locale=en')
        ->assertOk()
        ->assertJsonPath('data.sections.0.title', 'Latest');

    $this->getJson('/api/v1/home?locale=bn')
        ->assertOk()
        ->assertJsonPath('data.sections.0.title', 'সর্বশেষ');
});
