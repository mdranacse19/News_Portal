<?php

use App\Http\Controllers\Api\V1\SitemapController;
use App\Models\Article;
use App\Models\Author;
use App\Models\Category;
use App\Models\Gallery;

test('the sitemap index counts article files', function () {
    Article::factory()->published()->count(2)->create();

    $this->getJson('/api/v1/sitemap')->assertOk()->assertJsonPath('data.article_files', 1);

    expect(SitemapController::ARTICLES_PER_FILE)->toBeGreaterThan(1000);
});

test('the article sitemap lists every published translation with its alternates', function () {
    $article = Article::factory()->published()->create();
    $englishOnly = Article::factory()->published()->englishOnly()->create();
    Article::factory()->create();

    $entries = collect($this->getJson('/api/v1/sitemap/articles')->assertOk()->json('data'));

    expect($entries)->toHaveCount(3)
        ->and($entries->pluck('path'))->toContain(
            '/bn/article/'.$article->translation('bn')->slug,
            '/en/article/'.$article->translation('en')->slug,
            '/en/article/'.$englishOnly->translation('en')->slug,
        );

    $bengali = $entries->firstWhere('path', '/bn/article/'.$article->translation('bn')->slug);

    expect($bengali['alternates'])->toBe([
        'bn' => '/bn/article/'.$article->translation('bn')->slug,
        'en' => '/en/article/'.$article->translation('en')->slug,
    ])->and($bengali['lastmod'])->not->toBeNull();

    $this->getJson('/api/v1/sitemap/articles?page=2')->assertOk()->assertJsonCount(0, 'data');
});

test('the pages sitemap covers homes, categories, galleries and active authors with stories', function () {
    Category::factory()->named(['bn' => 'খেলা', 'en' => 'Sport'])->create();
    Category::factory()->named(['bn' => 'পুরনো', 'en' => 'Old'])->create(['is_active' => false]);
    Gallery::factory()->published()->create();
    $author = Author::factory()->create();
    Article::factory()->published()->create(['author_id' => $author->id]);
    Author::factory()->create();

    $paths = collect($this->getJson('/api/v1/sitemap/pages')->assertOk()->json('data'))->pluck('path');

    expect($paths)->toContain('/bn', '/en', '/en/category/sport', '/bn/category/খেলা', '/en/author/'.$author->translation('en')->slug)
        ->not->toContain('/en/category/old')
        ->and($paths->filter(fn (string $path) => str_contains($path, '/gallery/')))->toHaveCount(2)
        ->and($paths->filter(fn (string $path) => str_contains($path, '/author/')))->toHaveCount(2);
});

test('the news sitemap only lists the last two days', function () {
    $fresh = Article::factory()->published()->create();
    Article::factory()->published()->create(['published_at' => now()->subDays(3)]);

    $entries = collect($this->getJson('/api/v1/sitemap/news')->assertOk()->json('data'));

    expect($entries)->toHaveCount(2)
        ->and($entries->pluck('title')->all())->toContain($fresh->translation('en')->title)
        ->and($entries->first())->toHaveKeys(['path', 'language', 'title', 'published_at']);
});
