<?php

use App\Models\Article;
use App\Models\Author;
use App\Models\Category;
use App\Models\Tag;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    config(['news.cache.ttl' => 0, 'news.api_rate_limit' => 10_000]);
});

/**
 * Stories with a category, byline and tags, like real content.
 */
function seedNewsroom(int $articles, ?Category $category = null): Category
{
    $category ??= Category::factory()->named(['bn' => 'জাতীয়', 'en' => 'National'])->create();
    $authors = Author::query()->get()->whenEmpty(fn () => Author::factory()->count(3)->create());
    $tags = Tag::query()->get()->whenEmpty(fn () => Tag::factory()->count(4)->create());

    Article::factory()->published()->count($articles)->create(['category_id' => $category->id])
        ->each(function (Article $article, int $index) use ($authors, $tags): void {
            $article->forceFill(['author_id' => $authors[$index % $authors->count()]->id])->saveQuietly();
            $article->tags()->attach($tags->random(2)->pluck('id'));
        });

    return $category;
}

function queriesFor(string $url): int
{
    DB::flushQueryLog();
    DB::enableQueryLog();
    test()->getJson($url)->assertOk();
    $count = count(DB::getQueryLog());
    DB::disableQueryLog();

    return $count;
}

/**
 * An endpoint must not cost more queries for 18 stories than for 3:
 * anything that grows with the data is an N+1.
 */
dataset('endpoints', [
    'home' => fn () => '/api/v1/home?locale=en',
    'article list' => fn () => '/api/v1/articles?locale=en&per_page=20',
    'category page' => fn () => '/api/v1/categories/national?locale=en&per_page=20',
    'search' => fn () => '/api/v1/search?locale=en&q=ab',
    'sitemap articles' => fn () => '/api/v1/sitemap/articles?page=1',
    'news sitemap' => fn () => '/api/v1/sitemap/news',
]);

test('public endpoints do not run a query per story', function (string $url) {
    $category = seedNewsroom(3);
    queriesFor($url); // first hit also loads memoised lookups (SEO defaults, settings)
    $small = queriesFor($url);

    seedNewsroom(15, $category);
    $large = queriesFor($url);

    // Sparse newsrooms may run a few top-up queries; more stories must never add any.
    expect($large)->toBeLessThanOrEqual($small);
})->with('endpoints');

test('an article page has a fixed query budget', function () {
    seedNewsroom(12);
    $slug = Article::query()->first()->translation('en')->slug;

    expect(queriesFor("/api/v1/articles/{$slug}?locale=en"))->toBeLessThanOrEqual(25);
});

test('the home page has a fixed query budget', function () {
    seedNewsroom(12);

    expect(queriesFor('/api/v1/home?locale=en'))->toBeLessThanOrEqual(30);
});

test('list endpoints refuse a page size above the cap', function () {
    seedNewsroom(3);
    $max = config('news.max_per_page');

    $this->getJson('/api/v1/articles?locale=en&per_page='.($max + 1))->assertUnprocessable();
    $this->getJson("/api/v1/articles?locale=en&per_page={$max}")->assertOk();
});
