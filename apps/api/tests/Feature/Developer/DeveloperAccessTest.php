<?php

use App\Models\Role;
use App\Services\RoleService;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
    $this->seed(RoleSeeder::class);
    $this->withSession(['auth.password_confirmed_at' => time()]);
});

test('the platform role is named Developer and bypasses every gate', function () {
    expect(RoleService::SUPER_ADMIN)->toBe('Developer')
        ->and(Role::query()->where('name', 'Developer')->exists())->toBeTrue();

    $developer = makeDeveloper();

    expect($developer->isDeveloper())->toBeTrue()
        ->and($developer->isSuperAdmin())->toBeTrue()
        ->and($developer->can('article_publish'))->toBeTrue()
        ->and($developer->can('role_delete'))->toBeTrue();
});

test('guests are sent to login', function () {
    $this->get(route('developer.index'))->assertRedirect(route('login'));
    $this->assertGuest();
});

test('non developers get a 404 for every console route', function () {
    $user = makeUser(RoleService::ADMIN);

    $this->actingAs($user)->get(route('developer.index'))->assertNotFound();
    $this->actingAs($user)->getJson(route('developer.overview'))->assertNotFound();
    $this->actingAs($user)->postJson(route('developer.sql'), ['sql' => 'SELECT 1'])->assertNotFound();
    $this->actingAs($user)->postJson(route('developer.artisan'), ['command' => 'about'])->assertNotFound();
});

test('developers can open the console', function () {
    $this->actingAs(makeDeveloper())
        ->get(route('developer.index'))
        ->assertOk()
        ->assertHeader('Cache-Control', 'no-store, private')
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard/developer/Console')
            ->has('tools')
            ->where('auth.isDeveloper', true));
});

test('developers need confirmed two factor authentication when required', function () {
    config(['developer.require_two_factor' => true]);

    $this->actingAs(makeDeveloper(twoFactor: false))
        ->get(route('developer.index'))
        ->assertForbidden();
});

test('developers can open the console without two factor when it is not required', function () {
    config(['developer.require_two_factor' => false]);

    $this->actingAs(makeDeveloper(twoFactor: false))
        ->get(route('developer.index'))
        ->assertOk();
});

test('developers need to reconfirm their password', function () {
    $this->flushSession();

    $this->actingAs(makeDeveloper())
        ->get(route('developer.index'))
        ->assertRedirect(route('password.confirm'));
});

test('the console can be turned off', function () {
    config(['developer.console_enabled' => false]);

    $this->actingAs(makeDeveloper())->get(route('developer.index'))->assertNotFound();
});

test('overview returns a system snapshot without secrets', function () {
    $response = $this->actingAs(makeDeveloper())
        ->getJson(route('developer.overview'))
        ->assertOk()
        ->assertJsonStructure(['app' => ['env', 'php', 'laravel'], 'database', 'queue', 'cache', 'tools']);

    expect($response->getContent())->not->toContain((string) config('database.connections.mysql.password') ?: 'never-matches-'.uniqid());
});
