<?php

use App\Enums\ArticleStatus;
use App\Models\Article;
use App\Models\Setting;
use App\Services\Health\HealthChecker;
use App\Services\RoleService;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;

function alertIds(Assert $page): array
{
    return collect($page->toArray()['props']['systemAlerts'])->pluck('id')->all();
}

test('editors are warned when scheduled stories are overdue because the scheduler stopped', function () {
    Article::factory()->create([
        'status' => ArticleStatus::SCHEDULED,
        'publish_at' => now()->subMinutes(20),
    ]);

    $this->actingAs(makeUser(RoleService::EDITOR))
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('systemAlerts.0.id', 'scheduler')
            ->where('systemAlerts.0.level', 'error')
            ->where('systemAlerts.0.title', '1 scheduled story is overdue'));
});

test('no scheduler alert while the scheduler is running and nothing is overdue', function () {
    Cache::forever(HealthChecker::SCHEDULER_HEARTBEAT, now()->timestamp);

    $this->actingAs(makeUser(RoleService::EDITOR))
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => expect(alertIds($page))->not->toContain('scheduler'));
});

test('admins are told when contact messages are not emailed to anyone', function () {
    config(['news.contact_notify_email' => null]);
    Cache::forever(HealthChecker::SCHEDULER_HEARTBEAT, now()->timestamp);

    $this->actingAs(makeUser(RoleService::ADMIN))
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => expect(alertIds($page))->toContain('notify-email'));

    $this->actingAs(makeUser(RoleService::EDITOR))
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => expect(alertIds($page))->not->toContain('notify-email'));

    Setting::put('general', 'notify_email', 'desk@example.com');

    $this->actingAs(makeUser(RoleService::ADMIN))
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => expect(alertIds($page))->not->toContain('notify-email'));
});

test('editors can refresh the public site and reporters cannot', function () {
    config([
        'news.frontend_purge' => true,
        'news.api_server_key' => 'secret-key',
        'news.frontend_url' => 'https://site.test',
    ]);
    Http::fake(['https://site.test/_cache/purge' => Http::response(['purged' => 3])]);

    $this->actingAs(makeUser(RoleService::REPORTER))
        ->post(route('public-cache.clear'))
        ->assertForbidden();

    $this->actingAs(makeUser(RoleService::EDITOR))
        ->post(route('public-cache.clear'))
        ->assertRedirect()
        ->assertInertiaFlash('toast.type', 'success');

    Http::assertSent(fn (HttpRequest $request) => $request->url() === 'https://site.test/_cache/purge'
        && $request->header('X-Server-Key') === ['secret-key']);
});
