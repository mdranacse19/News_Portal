<?php

use App\Enums\ArticleStatus;
use App\Enums\HomepageSectionType;
use App\Models\Advertisement;
use App\Models\Article;
use App\Models\Author;
use App\Models\Banner;
use App\Models\BreakingNews;
use App\Models\Category;
use App\Models\ContactMessage;
use App\Models\Gallery;
use App\Models\HomepageSection;
use App\Models\MediaFile;
use App\Models\Setting;
use App\Models\Tag;
use App\Services\DemoNews\DemoImageFactory;
use App\Services\DemoNews\DemoNewsCatalog;
use App\Services\DemoNews\DemoNewsGenerator;
use App\Services\DemoNews\DemoNewsRegistry;
use Database\Seeders\CategorySeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
    config(['news.cache.ttl' => 0, 'news.api_rate_limit' => 10_000]);
    Http::preventStrayRequests();
});

/**
 * @return array<string, int>
 */
function demoCounts(): array
{
    return [
        'articles' => Article::withTrashed()->count(),
        'authors' => Author::query()->count(),
        'tags' => Tag::query()->count(),
        'categories' => Category::query()->count(),
        'media' => MediaFile::query()->count(),
        'galleries' => Gallery::query()->count(),
        'banners' => Banner::query()->count(),
        'ads' => Advertisement::query()->count(),
        'breaking' => BreakingNews::query()->count(),
        'sections' => HomepageSection::query()->count(),
        'messages' => ContactMessage::query()->count(),
    ];
}

function categoryBySlug(string $slug): Category
{
    return Category::query()->whereTranslatedSlug($slug, 'en')->firstOrFail();
}

test('the default run builds a complete bilingual newsroom that the public API serves', function () {
    $this->artisan('news:seed-demo')->assertSuccessful();

    $articles = Article::query()->with(['translations', 'tags'])->get();

    expect($articles)->toHaveCount(count(DemoNewsCatalog::STORIES))
        ->and($articles->count())->toBeGreaterThanOrEqual(20);

    foreach ($articles as $article) {
        expect($article->translations->pluck('locale')->sort()->values()->all())->toBe(['bn', 'en'])
            ->and($article->featured_media_id)->not->toBeNull()
            ->and($article->author_id)->not->toBeNull()
            ->and($article->tags)->not->toBeEmpty()
            ->and($article->reading_time)->toBeGreaterThan(0);

        foreach ($article->translations as $translation) {
            expect($translation->kicker)->not->toBeEmpty()
                ->and($translation->summary)->not->toBeEmpty()
                ->and($translation->seo_title)->not->toBeEmpty()
                ->and($translation->seo_description)->not->toBeEmpty()
                ->and($translation->body)->toContain('<p>');
        }
    }

    foreach (['bangladesh', 'world', 'politics', 'sports', 'business', 'technology', 'education', 'health', 'entertainment', 'environment', 'lifestyle'] as $slug) {
        $category = categoryBySlug($slug);
        expect(Article::query()->whereIn('category_id', [$category->id, ...$category->descendantIds()])->count())
            ->toBeGreaterThanOrEqual(2, "{$slug} needs stories");
    }

    expect(categoryBySlug('politics')->parent_id)->toBe(categoryBySlug('bangladesh')->id)
        ->and(Article::query()->where('status', ArticleStatus::SCHEDULED)->whereNotNull('publish_at')->count())->toBe(2)
        ->and(Article::query()->where('status', ArticleStatus::DRAFT)->count())->toBe(1)
        ->and(Article::query()->where('status', ArticleStatus::REVIEW)->count())->toBe(1)
        ->and(Article::query()->where('status', ArticleStatus::ARCHIVED)->count())->toBe(1)
        ->and(Article::query()->where('is_featured', true)->count())->toBeGreaterThanOrEqual(5)
        ->and(Article::query()->whereNotNull('video_id')->count())->toBe(1)
        ->and(Author::query()->where('email', 'like', '%@'.DemoNewsGenerator::AUTHOR_EMAIL_DOMAIN)->whereNotNull('photo_media_id')->count())->toBe(count(DemoNewsCatalog::AUTHORS))
        ->and(BreakingNews::query()->whereNotNull('article_id')->count())->toBe(3)
        ->and(BreakingNews::query()->whereNull('article_id')->count())->toBe(2)
        ->and(Gallery::query()->count())->toBe(3)
        ->and(Banner::query()->count())->toBe(4)
        ->and(Advertisement::query()->count())->toBe(5)
        ->and(Advertisement::query()->where('impressions', '>', 0)->count())->toBe(5)
        ->and(HomepageSection::query()->count())->toBe(14)
        ->and(ContactMessage::query()->count())->toBe(count(DemoNewsCatalog::MESSAGES))
        ->and(MediaFile::query()->where('credit', DemoImageFactory::ART_CREDIT)->count())->toBe(MediaFile::query()->count());

    $registry = new DemoNewsRegistry;
    expect($registry->count('articles'))->toBe(count(DemoNewsCatalog::STORIES))
        ->and($registry->count('media'))->toBe(MediaFile::query()->count());

    $home = $this->getJson('/api/v1/home?locale=en')->assertOk();

    expect($home->json('data.latest'))->not->toBeEmpty()
        ->and($home->json('data.popular.0.title'))->toBe('Tigers seal ODI series with a game to spare in Chattogram')
        ->and($home->json('data.sections'))->not->toBeEmpty()
        ->and($home->json('data.breaking'))->not->toBeEmpty();

    $this->getJson('/api/v1/categories/politics?locale=en')->assertOk()->assertJsonPath('articles.data.0.title', fn (string $title) => $title !== '');
    $this->getJson('/api/v1/articles/hsc-results-published-pass-rate-rises-girls-ahead-again?locale=en')->assertOk();
    $this->getJson('/api/v1/authors/sabbir-ahmed?locale=en')->assertOk();
    $this->getJson('/api/v1/tags/dengue?locale=en')->assertOk();
    $this->getJson('/api/v1/galleries?locale=en')->assertOk()->assertJsonCount(3, 'data');
    $this->getJson('/api/v1/ads/home_middle?locale=en')->assertOk();
    $this->getJson('/api/v1/search?q=dengue&locale=en')->assertOk();

    $this->getJson('/api/v1/articles/upazila-councils-to-hold-open-budget-hearings-for-the-first-time?locale=en')->assertNotFound();
});

test('running again creates nothing new', function () {
    $this->artisan('news:seed-demo', ['--count' => 3])->assertSuccessful();
    $first = demoCounts();

    $this->artisan('news:seed-demo', ['--count' => 3])->assertSuccessful();

    expect(demoCounts())->toBe($first);
});

test('--count adds district briefs on top of the hand-written stories', function () {
    $this->artisan('news:seed-demo', ['--count' => 40])->assertSuccessful();

    expect(Article::query()->count())->toBe(40);

    $slugs = DB::table('article_translations')->where('locale', 'en')->pluck('slug');
    expect($slugs->unique()->count())->toBe(40);

    $this->artisan('news:seed-demo', ['--count' => 5])->assertSuccessful();
    expect(Article::query()->count())->toBe(40);
});

test('--count must be a positive number', function () {
    $this->artisan('news:seed-demo', ['--count' => 'lots'])->assertFailed();
    expect(Article::query()->count())->toBe(0);
});

test('existing content is reused and never changed', function () {
    $this->seed(CategorySeeder::class);
    $world = categoryBySlug('world');
    $world->translations()->where('locale', 'bn')->update(['name' => 'আন্তর্জাতিক']);

    $clash = Article::factory()->published()->create();
    $clash->translations()->where('locale', 'en')->update([
        'title' => 'Dhaka metro rail to run until midnight from next month',
        'slug' => 'dhaka-metro-rail-to-run-until-midnight-from-next-month',
    ]);
    $clashTitle = $clash->translated('title', 'bn');

    $section = HomepageSection::query()->create([
        'type' => HomepageSectionType::LATEST, 'title' => ['bn' => 'সর্বশেষ', 'en' => 'Latest'],
        'settings' => ['limit' => 6, 'layout' => 'grid'], 'sort_order' => 1, 'is_active' => true,
    ]);

    $this->artisan('news:seed-demo', ['--count' => 3])->assertSuccessful();

    expect(Category::query()->whereTranslatedSlug('world', 'en')->count())->toBe(1)
        ->and($world->translations()->where('locale', 'bn')->value('name'))->toBe('আন্তর্জাতিক')
        ->and(Article::query()->count())->toBe(3)
        ->and($clash->fresh()->translated('title', 'bn'))->toBe($clashTitle)
        ->and($section->fresh()->sort_order)->toBe(1)
        ->and(HomepageSection::query()->pluck('type')->map->value->sort()->values()->all())->toBe(['featured', 'latest', 'video'])
        ->and((new DemoNewsRegistry)->has('categories', 'world'))->toBeFalse();
});

test('--purge removes only demo rows and keeps anything real content now uses', function () {
    $this->seed(CategorySeeder::class);
    $realArticle = Article::factory()->published()->create(['category_id' => categoryBySlug('news')->id]);
    $before = demoCounts();

    $this->artisan('news:seed-demo', ['--count' => 3])->assertSuccessful();

    expect(Gallery::query()->count())->toBe(2);

    $usedTag = Tag::query()->whereTranslatedSlug('cricket', 'en')->firstOrFail();
    $realArticle->tags()->attach($usedTag);

    $this->artisan('news:seed-demo', ['--purge' => true, '--force' => true])->assertSuccessful();

    expect(Article::withTrashed()->pluck('id')->all())->toBe([$realArticle->id])
        ->and(Tag::query()->pluck('id')->all())->toBe([$usedTag->id])
        ->and(Category::query()->count())->toBe($before['categories'])
        ->and(MediaFile::query()->count())->toBe(0)
        ->and(Storage::disk('public')->allFiles('media'))->toBe([])
        ->and(Author::query()->count())->toBe($before['authors'])
        ->and(Banner::query()->count() + Advertisement::query()->count() + Gallery::withTrashed()->count())->toBe(0)
        ->and(BreakingNews::query()->count() + HomepageSection::query()->count() + ContactMessage::query()->count())->toBe(0)
        ->and((new DemoNewsRegistry)->all('tags'))->toBe(['cricket' => $usedTag->id]);

    $realArticle->tags()->detach();
    $this->artisan('news:seed-demo', ['--purge' => true, '--force' => true])->assertSuccessful();

    expect(Tag::query()->count())->toBe(0)
        ->and(Setting::query()->where('group', DemoNewsRegistry::GROUP)->exists())->toBeFalse();
});

test('it refuses to run in production without --force', function () {
    $this->app->detectEnvironment(fn () => 'production');

    $this->artisan('news:seed-demo')->assertFailed();

    expect(Article::query()->count())->toBe(0);
});

test('--fetch adds attributed headlines from RSS feeds and skips broken feeds', function () {
    $rss = <<<'XML'
        <?xml version="1.0" encoding="UTF-8"?>
        <rss version="2.0"><channel><title>Example wire</title>
          <item><title>Monsoon forecast revised for South Asia</title><link>https://news.example.org/monsoon</link>
            <description><![CDATA[<p>Forecasters now expect an <b>early</b> onset.</p>]]></description><pubDate>Fri, 18 Dec 2026 08:00:00 GMT</pubDate></item>
          <item><title>ঢাকায় বইমেলার প্রস্তুতি শুরু</title><link>https://news.example.org/boimela</link>
            <description>মেলার স্টল বরাদ্দ শুরু হয়েছে।</description><pubDate>Fri, 18 Dec 2026 06:00:00 GMT</pubDate></item>
        </channel></rss>
        XML;

    Http::fake([
        'feeds.example.org/good.xml' => Http::response($rss, 200, ['Content-Type' => 'application/rss+xml']),
        'feeds.example.org/broken.xml' => Http::response('not found', 404),
    ]);

    $this->artisan('news:seed-demo', [
        '--count' => 1,
        '--fetch' => true,
        '--feed' => ['https://feeds.example.org/good.xml', 'https://feeds.example.org/broken.xml'],
    ])->assertSuccessful();

    $english = Article::query()->whereHas('translations', fn ($q) => $q->where('slug', 'monsoon-forecast-revised-for-south-asia'))->with('translations')->firstOrFail();
    $translation = $english->translations->sole();

    expect($translation->locale)->toBe('en')
        ->and($translation->summary)->toBe('Forecasters now expect an early onset.')
        ->and($translation->body)->toContain('href="https://news.example.org/monsoon"')
        ->and($translation->kicker)->toBe('feeds.example.org')
        ->and($english->status)->toBe(ArticleStatus::PUBLISHED)
        ->and($english->published_at->toDateString())->toBe('2026-12-18');

    $bengali = Article::query()->whereHas('translations', fn ($q) => $q->where('locale', 'bn')->where('title', 'ঢাকায় বইমেলার প্রস্তুতি শুরু'))->firstOrFail();
    expect($bengali->translations()->count())->toBe(1);

    $this->artisan('news:seed-demo', ['--count' => 1, '--fetch' => true, '--feed' => ['https://feeds.example.org/good.xml']])->assertSuccessful();
    expect(Article::query()->count())->toBe(3);
});

test('--photos downloads stock photos and falls back to generated art', function () {
    $jpeg = (function (): string {
        $image = imagecreatetruecolor(320, 180);

        for ($x = 0; $x < 320; $x++) {
            imageline($image, $x, 0, $x, 179, (int) imagecolorallocate($image, $x % 256, (3 * $x) % 256, 200));
        }

        ob_start();
        imagejpeg($image);

        return (string) ob_get_clean();
    })();

    Http::fake([
        'picsum.photos/seed/metro-rail-midnight/*' => Http::response($jpeg, 200, ['Content-Type' => 'image/jpeg']),
        'picsum.photos/*' => Http::response('', 503),
    ]);

    $this->artisan('news:seed-demo', ['--count' => 2, '--photos' => true])->assertSuccessful();

    $credits = Article::query()->with(['featuredMedia', 'translations'])->get()->mapWithKeys(fn (Article $article) => [$article->translated('slug', 'en') => $article->featuredMedia?->credit]);

    expect($credits['dhaka-metro-rail-to-run-until-midnight-from-next-month'])->toBe(DemoImageFactory::PHOTO_CREDIT)
        ->and($credits['flash-floods-cut-off-dozens-of-villages-in-sunamganj'])->toBe(DemoImageFactory::ART_CREDIT);
});
