<?php

use App\Models\Article;
use App\Models\Author;
use App\Models\Category;
use App\Models\Tag;
use App\Support\PublicUrl;

test('categories are served as a menu tree per locale', function () {
    $news = Category::factory()->named(['bn' => 'সংবাদ', 'en' => 'News'])->create(['sort_order' => 1]);
    Category::factory()->named(['bn' => 'রাজনীতি', 'en' => 'Politics'])->create(['parent_id' => $news->id]);
    Category::factory()->named(['bn' => 'খেলা', 'en' => 'Sport'])->create(['sort_order' => 2, 'is_active' => false]);
    $banglaOnly = Category::factory()->create(['sort_order' => 3]);
    $banglaOnly->translations()->where('locale', 'en')->delete();

    $this->getJson('/api/v1/categories?locale=en')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'News')
        ->assertJsonPath('data.0.url', '/en/category/news')
        ->assertJsonPath('data.0.children.0.name', 'Politics')
        ->assertJsonPath('data.0.children.0.children', [])
        ->assertJsonPath('meta.locale', 'en');

    $this->getJson('/api/v1/categories?locale=bn')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.slug', 'সংবাদ');
});

test('a category page lists its own and its subcategories articles', function () {
    $news = Category::factory()->named(['bn' => 'সংবাদ', 'en' => 'News'])->create();
    $politics = Category::factory()->named(['bn' => 'রাজনীতি', 'en' => 'Politics'])->create(['parent_id' => $news->id]);
    $direct = Article::factory()->published()->create(['category_id' => $news->id]);
    $nested = Article::factory()->published()->create(['category_id' => $politics->id]);
    Article::factory()->published()->create();
    $news->translations()->where('locale', 'en')->update(['seo_description' => 'All the news that matters.']);

    $response = $this->getJson('/api/v1/categories/news?locale=en')
        ->assertOk()
        ->assertJsonPath('data.name', 'News')
        ->assertJsonPath('data.children.0.name', 'Politics')
        ->assertJsonPath('data.alternates', ['bn' => '/category/সংবাদ', 'en' => '/en/category/news'])
        ->assertJsonPath('articles.pagination.total', 2)
        ->assertJsonPath('meta.breadcrumbs.1', ['name' => 'News', 'url' => '/en/category/news'])
        ->assertJsonPath('meta.seo.title', 'News | '.config('app.name'))
        ->assertJsonPath('meta.seo.description', 'All the news that matters.')
        ->assertJsonPath('meta.seo.robots', 'index, follow, max-image-preview:large');

    expect(collect($response->json('articles.data'))->pluck('id')->sort()->values()->all())->toBe([$direct->id, $nested->id]);

    $this->getJson('/api/v1/categories/politics?locale=en')
        ->assertOk()
        ->assertJsonPath('meta.breadcrumbs.1.name', 'News')
        ->assertJsonPath('meta.breadcrumbs.2.name', 'Politics');

    $this->getJson('/api/v1/categories/news?locale=en&page=2&per_page=1')
        ->assertOk()
        ->assertJsonPath('meta.seo.canonical', 'http://localhost:3000/en/category/news?page=2')
        ->assertJsonPath('meta.seo.robots', 'noindex, follow');
});

test('inactive or untranslated categories are not found', function () {
    Category::factory()->named(['bn' => 'খেলা', 'en' => 'Sport'])->create(['is_active' => false]);

    $this->getJson('/api/v1/categories/sport?locale=en')->assertNotFound();
    $this->getJson('/api/v1/categories/sport?locale=bn')->assertNotFound();
});

test('a tag page lists its articles', function () {
    $tag = Tag::factory()->create();
    $tagged = Article::factory()->published()->create();
    $tagged->tags()->attach($tag);
    Article::factory()->published()->create();
    $slug = $tag->translation('en')->slug;

    $this->getJson("/api/v1/tags/{$slug}?locale=en")
        ->assertOk()
        ->assertJsonPath('data.name', $tag->translation('en')->name)
        ->assertJsonPath('data.url', "/en/tag/{$slug}")
        ->assertJsonCount(1, 'articles.data')
        ->assertJsonPath('articles.data.0.id', $tagged->id);

    $this->getJson("/api/v1/tags/{$slug}?locale=bn")->assertNotFound();
});

test('an author page shows the profile and their articles', function () {
    $author = Author::factory()->create(['social' => ['x' => 'https://x.com/reporter', 'facebook' => null]]);
    $byAuthor = Article::factory()->published()->create(['author_id' => $author->id]);
    Article::factory()->published()->create();
    $slug = $author->translation('en')->slug;

    $this->getJson("/api/v1/authors/{$slug}?locale=en")
        ->assertOk()
        ->assertJsonPath('data.name', $author->translation('en')->name)
        ->assertJsonPath('data.designation', 'Staff Reporter')
        ->assertJsonPath('data.social', ['x' => 'https://x.com/reporter'])
        ->assertJsonPath('articles.data.0.id', $byAuthor->id)
        ->assertJsonCount(1, 'articles.data')
        ->assertJsonPath('meta.seo.og.type', 'profile');

    $author->update(['is_active' => false]);

    $this->getJson("/api/v1/authors/{$slug}?locale=en")->assertNotFound();
});

test('public paths omit the language prefix for the default language only', function () {
    expect(PublicUrl::home('bn'))->toBe('/')
        ->and(PublicUrl::home('en'))->toBe('/en')
        ->and(PublicUrl::article('bn', 'x'))->toBe('/article/x')
        ->and(PublicUrl::article('en', 'x'))->toBe('/en/article/x')
        ->and(PublicUrl::search('bn'))->toBe('/search')
        ->and(PublicUrl::search('en'))->toBe('/en/search')
        ->and(PublicUrl::preview('bn', 'tok'))->toBe('/preview/tok')
        ->and(PublicUrl::preview('en', 'tok'))->toBe('/en/preview/tok');
});
