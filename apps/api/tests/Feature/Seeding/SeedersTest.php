<?php

use App\Models\Article;
use App\Models\Category;
use App\Models\Gallery;
use App\Models\HomepageSection;
use App\Models\MediaFile;
use App\Models\SeoDefault;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoContentSeeder;
use Database\Seeders\SeoDefaultSeeder;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * Run a seeder in-process (db:seed has its own production prompt and hides exceptions).
 *
 * @param  class-string<Seeder>  $class
 */
function runSeeder(string $class): void
{
    app($class)->setContainer(app())->run();
}

beforeEach(function () {
    Storage::fake('public');
    config(['news.cache.ttl' => 0, 'news.api_rate_limit' => 10_000]);
});

test('the category seeder creates the agreed structure with both languages', function () {
    $this->seed(CategorySeeder::class);

    expect(Category::query()->count())->toBe(count(CategorySeeder::CATEGORIES));

    $this->getJson('/api/v1/categories?locale=en')
        ->assertOk()
        ->assertJsonPath('data.0.name', 'News')
        ->assertJsonPath('data.8.name', 'Opinion');

    $this->getJson('/api/v1/categories?locale=bn')
        ->assertOk()
        ->assertJsonPath('data.1.name', 'বাংলাদেশ');
});

test('seo defaults give the home page a description and keep later edits', function () {
    $this->seed(SeoDefaultSeeder::class);

    $this->getJson('/api/v1/home?locale=en')
        ->assertOk()
        ->assertJsonPath('meta.seo.description', fn (?string $description) => filled($description));

    SeoDefault::query()->where('locale', 'en')->update(['default_description' => 'Edited by the newsroom.']);
    $this->seed(SeoDefaultSeeder::class);

    expect(SeoDefault::query()->where('locale', 'en')->value('default_description'))->toBe('Edited by the newsroom.')
        ->and(SeoDefault::query()->count())->toBe(2);
});

test('the category seeder can be re-run without duplicates or losing editor renames', function () {
    $this->seed(CategorySeeder::class);

    $world = Category::query()->whereHas('translations', fn ($q) => $q->where('slug', 'world'))->firstOrFail();
    $world->translations()->where('locale', 'bn')->update(['name' => 'আন্তর্জাতিক']);

    $this->seed(CategorySeeder::class);

    expect(Category::query()->count())->toBe(9)
        ->and($world->translations()->where('locale', 'bn')->value('name'))->toBe('আন্তর্জাতিক');
});

test('demo content gives every category stories in both languages', function () {
    $this->seed(DemoContentSeeder::class);

    expect(Article::query()->published()->count())->toBe(18);

    foreach (Category::query()->get() as $category) {
        expect(Article::query()->where('category_id', $category->id)->count())->toBeGreaterThanOrEqual(2);
    }

    foreach (Article::query()->with('translations')->get() as $article) {
        expect($article->translations->pluck('locale')->sort()->values()->all())->toBe(['bn', 'en'])
            ->and($article->featured_media_id)->not->toBeNull()
            ->and($article->reading_time)->toBeGreaterThan(0);
    }

    expect(MediaFile::query()->count())->toBe(18)
        ->and(MediaFile::query()->whereNotNull('variants')->get()->every(fn (MediaFile $m) => count($m->variants) > 0))->toBeTrue();
});

test('the public API serves the demo newsroom end to end', function () {
    $this->seed(DemoContentSeeder::class);

    $home = $this->getJson('/api/v1/home?locale=bn')->assertOk();

    expect($home->json('data.latest'))->not->toBeEmpty()
        ->and($home->json('data.sections'))->not->toBeEmpty();

    $slug = Article::query()->published()->first()->translations()->where('locale', 'en')->value('slug');

    $this->getJson("/api/v1/articles/{$slug}?locale=en")
        ->assertOk()
        ->assertJsonPath('data.title', fn (string $title) => $title !== '');

    $this->getJson('/api/v1/galleries?locale=en')->assertOk()->assertJsonCount(3, 'data');
    $this->getJson('/api/v1/search?q=budget&locale=en')->assertOk();
});

test('demo content can run twice and does not duplicate articles', function () {
    $this->seed(DemoContentSeeder::class);
    $this->seed(DemoContentSeeder::class);

    expect(Article::query()->count())->toBe(18)
        ->and(Gallery::query()->count())->toBe(3)
        ->and(HomepageSection::query()->count())->toBe(7);
});

test('demo content refuses to run in production', function () {
    $this->app->detectEnvironment(fn () => 'production');

    expect(fn () => runSeeder(DemoContentSeeder::class))->toThrow(RuntimeException::class);
    expect(Article::query()->count())->toBe(0);
});

test('a production database seed creates the structure but no demo users or stories', function () {
    $this->app->detectEnvironment(fn () => 'production');

    runSeeder(DatabaseSeeder::class);

    expect(Category::query()->count())->toBe(9)
        ->and(Article::query()->count())->toBe(0)
        ->and(User::query()->count())->toBe(0);
});

test('a local database seed adds staff accounts and demo stories', function () {
    $this->seed(DatabaseSeeder::class);

    expect(User::query()->where('email', 'editor@newsportal.test')->exists())->toBeTrue()
        ->and(Article::query()->count())->toBe(18);
});
