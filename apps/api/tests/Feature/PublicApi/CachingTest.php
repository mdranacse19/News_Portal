<?php

use App\Models\Article;
use App\Models\Category;
use App\Models\User;
use App\Services\Content\ArticleService;
use Illuminate\Support\Facades\DB;

/**
 * Insert a published article without model events, so nothing purges the cache.
 */
function silentlyPublishedArticle(): Article
{
    return Article::withoutEvents(fn () => Article::factory()->published()->create());
}

test('public payloads are cached until published content changes', function () {
    Article::factory()->published()->create();

    $this->getJson('/api/v1/articles?locale=en')->assertJsonCount(1, 'data');

    silentlyPublishedArticle();
    $this->getJson('/api/v1/articles?locale=en')->assertJsonCount(1, 'data');

    Article::factory()->published()->create();
    $this->getJson('/api/v1/articles?locale=en')->assertJsonCount(3, 'data');
});

test('saving a draft leaves the cache alone', function () {
    $published = Article::factory()->published()->create();
    $this->getJson('/api/v1/home?locale=en')->assertJsonCount(1, 'data.latest');

    silentlyPublishedArticle();
    Article::factory()->create(['category_id' => $published->category_id])->update(['is_featured' => true]);

    $this->getJson('/api/v1/home?locale=en')->assertJsonCount(1, 'data.latest');
});

test('editing an article through the newsroom refreshes its page after commit', function () {
    $article = Article::factory()->published()->create();
    $slug = $article->translation('en')->slug;
    $this->getJson("/api/v1/articles/{$slug}?locale=en")->assertJsonPath('data.kicker', null);

    $editor = User::factory()->create();
    app(ArticleService::class)->save($article, [
        'category_id' => $article->category_id,
        'status' => 'published',
    ], [
        'en' => ['title' => $article->translation('en')->title, 'slug' => $slug, 'kicker' => 'Live', 'body' => '<p>Updated</p>'],
        'bn' => ['title' => $article->translation('bn')->title, 'slug' => $article->translation('bn')->slug],
    ], $editor);

    $this->getJson("/api/v1/articles/{$slug}?locale=en")
        ->assertJsonPath('data.kicker', 'Live')
        ->assertJsonPath('data.body', '<p>Updated</p>');
});

test('unpublishing an article removes it immediately', function () {
    $article = Article::factory()->published()->create();
    $slug = $article->translation('en')->slug;
    $this->getJson("/api/v1/articles/{$slug}?locale=en")->assertOk();

    $article->update(['status' => 'draft']);

    $this->getJson("/api/v1/articles/{$slug}?locale=en")->assertNotFound();
    $this->getJson('/api/v1/articles?locale=en')->assertJsonCount(0, 'data');
});

test('renaming a category refreshes every payload', function () {
    $category = Category::factory()->named(['bn' => 'খেলা', 'en' => 'Sport'])->create();
    Article::factory()->published()->create(['category_id' => $category->id]);
    $this->getJson('/api/v1/articles?locale=en')->assertJsonPath('data.0.category.name', 'Sport');

    $category->translations()->where('locale', 'en')->first()->update(['name' => 'Sports']);

    $this->getJson('/api/v1/articles?locale=en')->assertJsonPath('data.0.category.name', 'Sports');
});

test('the purge waits for the transaction to commit', function () {
    Article::factory()->published()->create();
    $this->getJson('/api/v1/articles?locale=en')->assertJsonCount(1, 'data');

    DB::transaction(function () {
        Article::factory()->published()->create();
        $this->getJson('/api/v1/articles?locale=en')->assertJsonCount(1, 'data');
    });

    $this->getJson('/api/v1/articles?locale=en')->assertJsonCount(2, 'data');
});

test('public responses carry cache headers and answer conditional requests', function () {
    Article::factory()->published()->create();

    $response = $this->get('/api/v1/home?locale=en')->assertOk();
    $etag = $response->headers->get('ETag');
    $cacheControl = (string) $response->headers->get('Cache-Control');

    expect($etag)->not->toBeEmpty()
        ->and($cacheControl)->toContain('public', 'max-age=60', 's-maxage=300', 'stale-while-revalidate=600');

    $this->get('/api/v1/home?locale=en', ['If-None-Match' => $etag])->assertStatus(304);
});

test('the nuxt origin may call the api from the browser', function () {
    $this->options('/api/v1/home', [], [
        'Origin' => 'http://localhost:3000',
        'Access-Control-Request-Method' => 'GET',
    ])->assertNoContent()->assertHeader('Access-Control-Allow-Origin', 'http://localhost:3000');

    $foreign = $this->getJson('/api/v1/locales', ['Origin' => 'https://evil.example'])->assertOk();

    expect($foreign->headers->get('Access-Control-Allow-Origin'))->not->toBe('https://evil.example')->not->toBe('*');
});

test('the api is rate limited per ip except for the nuxt server', function () {
    config(['news.api_rate_limit' => 2, 'news.api_server_key' => 'ssr-secret']);

    $this->getJson('/api/v1/locales')->assertOk();
    $this->getJson('/api/v1/locales')->assertOk();
    $this->getJson('/api/v1/locales')->assertTooManyRequests();

    $this->getJson('/api/v1/locales', ['X-Server-Key' => 'ssr-secret'])->assertOk();
    $this->getJson('/api/v1/locales', ['X-Server-Key' => 'wrong'])->assertTooManyRequests();
});
