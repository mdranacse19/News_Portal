<?php

use App\Models\Article;
use App\Models\Author;
use App\Models\Category;
use App\Models\MediaFile;
use App\Models\Tag;

test('a published article is served by slug in its locale', function () {
    $article = Article::factory()->published()->create();
    $bn = $article->translation('bn');
    $en = $article->translation('en');

    $this->getJson("/api/v1/articles/{$bn->slug}?locale=bn")
        ->assertOk()
        ->assertJsonPath('data.id', $article->id)
        ->assertJsonPath('data.locale', 'bn')
        ->assertJsonPath('data.title', $bn->title)
        ->assertJsonPath('data.url', "/bn/article/{$bn->slug}")
        ->assertJsonPath('data.available_locales', ['bn', 'en'])
        ->assertJsonPath('data.alternates.en', "/en/article/{$en->slug}")
        ->assertJsonPath('meta.locale', 'bn');

    $this->getJson("/api/v1/articles/{$en->slug}?locale=en")->assertOk()->assertJsonPath('data.title', $en->title);

    $this->getJson("/api/v1/articles/{$bn->slug}?locale=en")->assertNotFound();
    $this->getJson('/api/v1/articles/does-not-exist?locale=en')->assertNotFound();
});

test('the locale defaults to Bengali', function () {
    $article = Article::factory()->published()->create();

    $this->getJson('/api/v1/articles/'.$article->translation('bn')->slug)
        ->assertOk()
        ->assertJsonPath('meta.locale', 'bn');
});

test('unpublished articles stay hidden but open with a preview token', function () {
    $draft = Article::factory()->create();
    $slug = $draft->translation('en')->slug;

    $this->getJson("/api/v1/articles/{$slug}?locale=en")->assertNotFound();

    $token = $draft->ensurePreviewToken();

    $this->getJson("/api/v1/preview/{$token}?locale=en")
        ->assertOk()
        ->assertHeader('Cache-Control', 'no-store, private')
        ->assertJsonPath('data.slug', $slug)
        ->assertJsonPath('data.status', 'draft')
        ->assertJsonPath('meta.preview', true)
        ->assertJsonPath('meta.seo.robots', 'noindex, nofollow');

    $this->getJson('/api/v1/preview/not-a-real-token')->assertNotFound();
});

test('the article page carries byline, tags, media, breadcrumbs and seo', function () {
    $parent = Category::factory()->named(['bn' => 'খেলা', 'en' => 'Sport'])->create();
    $category = Category::factory()->named(['bn' => 'ক্রিকেট', 'en' => 'Cricket'])->create(['parent_id' => $parent->id]);
    $author = Author::factory()->create();
    $tag = Tag::factory()->create();
    $image = MediaFile::factory()->create(['variants' => ['og' => 'media/test/og.webp', 'card' => 'media/test/card.webp']]);

    $article = Article::factory()->published()->create([
        'category_id' => $category->id,
        'author_id' => $author->id,
        'featured_media_id' => $image->id,
        'video_url' => 'https://youtu.be/dQw4w9WgXcQ',
        'video_provider' => 'youtube',
        'video_id' => 'dQw4w9WgXcQ',
    ]);
    $article->tags()->attach($tag);
    $en = $article->translation('en');
    $en->update(['seo_title' => 'Custom SEO title', 'summary' => 'A short summary of the story.']);

    $response = $this->getJson("/api/v1/articles/{$en->slug}?locale=en")->assertOk();

    $response
        ->assertJsonPath('data.category.name', 'Cricket')
        ->assertJsonPath('data.category.url', '/en/category/cricket')
        ->assertJsonPath('data.author.name', $author->translation('en')->name)
        ->assertJsonPath('data.author.designation', 'Staff Reporter')
        ->assertJsonPath('data.tags.0.name', $tag->translation('en')->name)
        ->assertJsonPath('data.image.alt', 'Image description')
        ->assertJsonPath('data.has_video', true)
        ->assertJsonPath('data.video.provider', 'youtube')
        ->assertJsonPath('data.video.embed_url', 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ')
        ->assertJsonPath('meta.breadcrumbs.0', ['name' => 'Home', 'url' => '/en'])
        ->assertJsonPath('meta.breadcrumbs.1.name', 'Sport')
        ->assertJsonPath('meta.breadcrumbs.2.name', 'Cricket')
        ->assertJsonPath('meta.seo.title', 'Custom SEO title | '.config('app.name'))
        ->assertJsonPath('meta.seo.description', 'A short summary of the story.')
        ->assertJsonPath('meta.seo.canonical', 'http://localhost:3000/en/article/'.$en->slug)
        ->assertJsonPath('meta.seo.og.type', 'article')
        ->assertJsonPath('meta.seo.og.locale', 'en_US')
        ->assertJsonPath('meta.seo.og.locale_alternate', ['bn_BD'])
        ->assertJsonPath('meta.seo.og.image.width', 1200)
        ->assertJsonPath('meta.seo.og.image.height', 630)
        ->assertJsonPath('meta.seo.twitter.card', 'summary_large_image')
        ->assertJsonPath('meta.seo.article.section', 'Cricket')
        ->assertJsonPath('meta.seo.article.tags', [$tag->translation('en')->name]);

    $hreflang = collect($response->json('meta.seo.hreflang'))->pluck('href', 'hreflang');

    expect($hreflang->keys()->all())->toBe(['bn-BD', 'en-US', 'x-default'])
        ->and($hreflang['en-US'])->toBe('http://localhost:3000/en/article/'.$en->slug)
        ->and($hreflang['bn-BD'])->toBe('http://localhost:3000/bn/article/'.rawurlencode($article->translation('bn')->slug))
        ->and($hreflang['x-default'])->toBe($hreflang['bn-BD']);
});

test('bengali text is sent unescaped', function () {
    $article = Article::factory()->published()->create();
    $title = $article->translation('bn')->title;

    $content = $this->get('/api/v1/articles/'.$article->translation('bn')->slug.'?locale=bn')->getContent();

    expect($content)->toContain($title)->not->toContain('\\u09');
});

test('an article written only in english is missing from bengali lists', function () {
    $english = Article::factory()->published()->englishOnly()->create();
    Article::factory()->published()->create();

    $this->getJson('/api/v1/articles?locale=bn')->assertOk()->assertJsonCount(1, 'data');
    $this->getJson('/api/v1/articles?locale=en')->assertOk()->assertJsonCount(2, 'data');

    $response = $this->getJson('/api/v1/articles/'.$english->translation('en')->slug.'?locale=en')
        ->assertOk()
        ->assertJsonPath('data.available_locales', ['en']);

    expect(collect($response->json('meta.seo.hreflang'))->pluck('hreflang')->all())->toBe(['en-US', 'x-default']);
});

test('article lists filter by category, tag, author and flags', function () {
    $sport = Category::factory()->named(['bn' => 'খেলা', 'en' => 'Sport'])->create();
    $cricket = Category::factory()->named(['bn' => 'ক্রিকেট', 'en' => 'Cricket'])->create(['parent_id' => $sport->id]);
    $tag = Tag::factory()->create();
    $author = Author::factory()->create();

    $inSport = Article::factory()->published()->create(['category_id' => $sport->id]);
    $inCricket = Article::factory()->published()->featured()->create(['category_id' => $cricket->id, 'author_id' => $author->id]);
    $other = Article::factory()->published()->breaking()->create();
    $other->tags()->attach($tag);
    Article::factory()->create(['category_id' => $sport->id]);

    $ids = fn (string $query) => collect($this->getJson('/api/v1/articles?locale=en&'.$query)->assertOk()->json('data'))->pluck('id')->sort()->values()->all();

    expect($ids('category=sport'))->toBe([$inSport->id, $inCricket->id])
        ->and($ids('category=cricket'))->toBe([$inCricket->id])
        ->and($ids('category=unknown'))->toBe([])
        ->and($ids('tag='.$tag->translation('en')->slug))->toBe([$other->id])
        ->and($ids('author='.$author->translation('en')->slug))->toBe([$inCricket->id])
        ->and($ids('featured=1'))->toBe([$inCricket->id])
        ->and($ids('breaking=1'))->toBe([$other->id])
        ->and($ids("exclude={$inSport->id},{$other->id}"))->toBe([$inCricket->id]);
});

test('article lists are paginated newest first', function () {
    $old = Article::factory()->published()->create(['published_at' => now()->subDays(2)]);
    $new = Article::factory()->published()->create(['published_at' => now()->subMinutes(5)]);
    Article::factory()->published()->create(['published_at' => now()->subDay()]);

    $this->getJson('/api/v1/articles?locale=en&per_page=2')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.id', $new->id)
        ->assertJsonPath('meta.pagination', ['current_page' => 1, 'last_page' => 2, 'per_page' => 2, 'total' => 3]);

    $this->getJson('/api/v1/articles?locale=en&per_page=2&page=2')
        ->assertOk()
        ->assertJsonPath('data.0.id', $old->id);

    $this->getJson('/api/v1/articles?per_page=500')->assertUnprocessable()->assertJsonValidationErrors('per_page');
    $this->getJson('/api/v1/articles?exclude=1;drop')->assertUnprocessable()->assertJsonValidationErrors('exclude');
});

test('cards leave out the article body', function () {
    Article::factory()->published()->create();

    $card = $this->getJson('/api/v1/articles?locale=en')->assertOk()->json('data.0');

    expect($card)->toHaveKeys(['id', 'title', 'slug', 'url', 'summary', 'category', 'image', 'published_at'])
        ->not->toHaveKey('body');
});

test('related articles prefer the same category', function () {
    $category = Category::factory()->create();
    $article = Article::factory()->published()->create(['category_id' => $category->id]);
    $sibling = Article::factory()->published()->create(['category_id' => $category->id, 'published_at' => now()->subDays(3)]);
    $latest = Article::factory()->published()->create();

    $related = collect($this->getJson('/api/v1/articles/'.$article->translation('en')->slug.'?locale=en')->json('related'))->pluck('id')->all();

    expect($related)->toBe([$sibling->id, $latest->id]);
});

test('reads are counted once per visitor without touching the article', function () {
    $article = Article::factory()->published()->create(['updated_at' => now()->subDay()]);
    $updatedAt = $article->fresh()->updated_at;

    $this->postJson("/api/v1/articles/{$article->id}/view")->assertNoContent();
    $this->postJson("/api/v1/articles/{$article->id}/view")->assertNoContent();
    $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.9'])->postJson("/api/v1/articles/{$article->id}/view")->assertNoContent();

    expect($article->fresh())
        ->view_count->toBe(2)
        ->updated_at->toEqual($updatedAt);

    $draft = Article::factory()->create();
    $this->postJson("/api/v1/articles/{$draft->id}/view")->assertNotFound();
});
