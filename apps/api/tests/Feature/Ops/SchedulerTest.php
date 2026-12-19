<?php

use App\Jobs\WarmPublicCache;
use App\Models\Article;
use App\Services\PublicApi\PublicCacheWarmer;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;

/**
 * @return list<Event>
 */
function scheduled(string $needle): array
{
    return array_values(array_filter(
        app(Schedule::class)->events(),
        fn (Event $event) => str_contains((string) $event->command, $needle),
    ));
}

test('the newsroom jobs are on the schedule', function () {
    foreach (['articles:publish-scheduled', 'cache:warm-public', 'cache:prune-stale-tags'] as $command) {
        expect(scheduled($command))->toHaveCount(1, $command);
    }

    expect(collect(app(Schedule::class)->events())->contains(fn (Event $event) => $event->description === 'health-heartbeat'))->toBeTrue();
});

test('nightly database backups follow the developer setting', function () {
    $backup = scheduled('backup:run');
    $clean = scheduled('backup:clean');

    expect($backup)->toHaveCount(1)->and($clean)->toHaveCount(1)
        ->and($backup[0]->expression)->toBe('0 2 * * *')
        ->and($backup[0]->command)->toContain('--only-db');

    config(['developer.backup.daily' => false]);
    expect($backup[0]->filtersPass($this->app))->toBeFalse()
        ->and($clean[0]->filtersPass($this->app))->toBeFalse();

    config(['developer.backup.daily' => true]);
    expect($backup[0]->filtersPass($this->app))->toBeTrue()
        ->and($clean[0]->filtersPass($this->app))->toBeTrue();
});

test('warming fills the cache, so the next reader costs no queries', function () {
    config(['news.cache.ttl' => 300]);
    Article::factory()->published()->count(3)->create();

    expect(app(PublicCacheWarmer::class)->warm())->toBe(count(app(PublicCacheWarmer::class)->targets()));

    DB::enableQueryLog();
    $this->getJson('/api/v1/home?locale=bn')->assertOk();
    $this->getJson('/api/v1/site')->assertOk();
    $this->getJson('/api/v1/sitemap/news')->assertOk();

    expect(DB::getQueryLog())->toBeEmpty();
});

test('the warm command reports what it filled', function () {
    config(['news.cache.ttl' => 300]);

    $this->artisan('cache:warm-public')
        ->expectsOutputToContain('endpoints')
        ->assertSuccessful();
});

test('publishing queues a single warm-up when enabled', function () {
    config(['news.cache.ttl' => 300, 'news.cache.warm_after_purge' => true]);
    Queue::fake();

    Article::factory()->published()->create();

    Queue::assertPushed(WarmPublicCache::class);
});

test('no warm-up is queued by default', function () {
    config(['news.cache.ttl' => 300]);
    Queue::fake();

    Article::factory()->published()->create();

    Queue::assertNotPushed(WarmPublicCache::class);
});

test('the warm-up job is unique, so a burst of edits queues one', function () {
    expect(new WarmPublicCache)->toBeInstanceOf(ShouldBeUnique::class);

    Cache::flush();
});
