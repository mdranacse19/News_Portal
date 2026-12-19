<?php

use App\Models\Article;
use App\Models\Category;

test('a published article is served by locale and slug', function () {
    $article = Article::factory()->published()->create();
    $bn = $article->translation('bn');
    $en = $article->translation('en');

    $this->getJson("/api/v1/articles/bn/{$bn->slug}")
        ->assertOk()
        ->assertJsonPath('data.id', $article->id)
        ->assertJsonPath('data.locale', 'bn')
        ->assertJsonPath('data.title', $bn->title)
        ->assertJsonPath('data.available_locales', ['bn', 'en']);

    $this->getJson("/api/v1/articles/en/{$en->slug}")
        ->assertOk()
        ->assertJsonPath('data.title', $en->title);

    $this->getJson("/api/v1/articles/en/{$bn->slug}")->assertNotFound();
    $this->getJson("/api/v1/articles/fr/{$en->slug}")->assertNotFound();
});

test('unpublished articles are hidden from the api but open with a preview token', function () {
    $draft = Article::factory()->create();
    $slug = $draft->translation('en')->slug;

    $this->getJson("/api/v1/articles/en/{$slug}")->assertNotFound();

    $token = $draft->ensurePreviewToken();

    $this->getJson("/api/v1/preview/{$token}?locale=en")
        ->assertOk()
        ->assertJsonPath('data.slug', $slug)
        ->assertJsonPath('data.status', 'draft')
        ->assertJsonPath('meta.preview', true);

    $this->getJson('/api/v1/preview/not-a-real-token')->assertNotFound();
});

test('categories are listed per locale', function () {
    Category::factory()->named(['bn' => 'রাজনীতি', 'en' => 'Politics'])->create(['sort_order' => 1]);
    Category::factory()->named(['bn' => 'খেলা', 'en' => 'Sport'])->create(['sort_order' => 2, 'is_active' => false]);

    $this->getJson('/api/v1/categories?locale=bn')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'রাজনীতি')
        ->assertJsonPath('data.0.slug', 'রাজনীতি')
        ->assertJsonPath('meta.locale', 'bn');
});
