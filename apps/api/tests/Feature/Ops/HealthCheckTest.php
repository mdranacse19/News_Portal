<?php

use App\Services\Health\HealthChecker;
use App\Services\RoleService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    config(['security.health_token' => 'monitor-secret']);
});

test('the liveness probe is public and minimal', function () {
    $this->get('/up')->assertOk();
});

test('the detailed report hides itself from everyone without the token', function () {
    $this->getJson('/health')->assertNotFound();
    $this->getJson('/health', ['Authorization' => 'Bearer wrong'])->assertNotFound();

    $this->actingAs(makeUser(RoleService::ADMIN))->getJson('/health')->assertNotFound();
});

test('an empty token setting never lets an empty bearer through', function () {
    config(['security.health_token' => '']);

    $this->getJson('/health', ['Authorization' => 'Bearer '])->assertNotFound();
    $this->getJson('/health', ['X-Health-Token' => ''])->assertNotFound();
});

test('a monitor with the token gets the full report', function () {
    Cache::forever(HealthChecker::SCHEDULER_HEARTBEAT, now()->timestamp);

    $response = $this->getJson('/health', ['Authorization' => 'Bearer monitor-secret'])
        ->assertOk()
        ->assertHeader('Cache-Control', 'no-store, private')
        ->assertJsonStructure(['status', 'checked_at', 'checks' => ['database', 'cache', 'storage', 'queue', 'scheduler', 'backup']]);

    expect($response->json('checks.database.status'))->toBe('ok')
        ->and($response->json('checks.cache.status'))->toBe('ok')
        ->and($response->json('checks.storage.status'))->toBe('ok')
        ->and($response->json('checks.scheduler.status'))->toBe('ok');

    $this->getJson('/health', ['X-Health-Token' => 'monitor-secret'])->assertOk();
});

test('a signed-in developer can read it too', function () {
    $this->actingAs(makeDeveloper())->getJson('/health')->assertOk();
});

test('a synchronous queue and a silent scheduler are warnings, not outages', function () {
    config(['queue.default' => 'sync']);
    Cache::forget(HealthChecker::SCHEDULER_HEARTBEAT);

    $response = $this->getJson('/health', ['X-Health-Token' => 'monitor-secret'])->assertOk();

    expect($response->json('status'))->toBe('warn')
        ->and($response->json('checks.queue.status'))->toBe('warn')
        ->and($response->json('checks.scheduler.status'))->toBe('warn');

    Cache::forever(HealthChecker::SCHEDULER_HEARTBEAT, now()->subMinutes(10)->timestamp);

    $this->getJson('/health', ['X-Health-Token' => 'monitor-secret'])
        ->assertJsonPath('checks.scheduler.status', 'warn');
});

test('a broken dependency turns the report into a 503', function () {
    config(['cache.default' => 'null']);

    $this->getJson('/health', ['X-Health-Token' => 'monitor-secret'])
        ->assertStatus(503)
        ->assertJsonPath('status', 'fail')
        ->assertJsonPath('checks.cache.status', 'fail');
});

test('stale scheduled backups are flagged', function () {
    config(['developer.backup.daily' => true, 'backup.backup.destination.disks' => ['local'], 'backup.backup.name' => 'news-portal']);
    Storage::fake('local');

    $this->getJson('/health', ['X-Health-Token' => 'monitor-secret'])
        ->assertJsonPath('checks.backup.status', 'warn')
        ->assertJsonPath('checks.backup.detail', 'No backup exists yet.');
});
