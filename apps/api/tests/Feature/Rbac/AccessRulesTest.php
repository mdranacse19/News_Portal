<?php

use App\Enums\Permissions;
use App\Models\Role;
use App\Models\User;
use App\Services\RoleService;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;

test('seeders create the permission catalog, newsroom roles and demo accounts', function () {
    Storage::fake('public');

    $this->seed(DatabaseSeeder::class);

    expect(Permission::query()->pluck('name')->sort()->values()->all())->toBe(collect(Permissions::all())->sort()->values()->all())
        ->and(Role::query()->pluck('name')->all())->toContain(
            RoleService::DEVELOPER, RoleService::ADMIN, RoleService::EDITOR, RoleService::REPORTER, RoleService::MODERATOR,
        )
        ->and(Role::findByName(RoleService::ADMIN)->permissions)->toHaveCount(count(Permissions::all()))
        ->and(Role::findByName(RoleService::DEVELOPER)->permissions)->toHaveCount(0)
        ->and(User::query()->where('email', 'developer@newsportal.test')->first()?->isDeveloper())->toBeTrue();
});

test('seeding twice is safe and keeps custom changes on editable roles', function () {
    $this->seed([PermissionSeeder::class, RoleSeeder::class]);
    Role::findByName(RoleService::REPORTER)->syncPermissions(['article_access']);

    $this->seed([PermissionSeeder::class, RoleSeeder::class]);

    expect(Role::findByName(RoleService::REPORTER)->permissions->pluck('name')->all())->toBe(['article_access'])
        ->and(Role::query()->where('name', RoleService::ADMIN)->count())->toBe(1);
});

test('reporters get only their default abilities', function () {
    $reporter = makeUser(RoleService::REPORTER);

    expect($reporter->can('article_create'))->toBeTrue()
        ->and($reporter->can('article_publish'))->toBeFalse()
        ->and($reporter->can('user_access'))->toBeFalse();
});

test('shared props expose roles, permissions and the developer flag', function () {
    $this->seed([PermissionSeeder::class, RoleSeeder::class]);
    $editor = makeUser(RoleService::EDITOR);

    $this->actingAs($editor)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('auth.roles', [RoleService::EDITOR])
            ->where('auth.isDeveloper', false)
            ->where('auth.impersonation', null)
            ->where('auth.permissions', fn ($permissions) => collect($permissions)->contains('article_publish') && ! collect($permissions)->contains('user_access'))
            ->where('content.locales', ['bn', 'en'])
            ->where('stats.users', null));
});

test('inactive users cannot sign in', function () {
    $user = makeUser(RoleService::EDITOR, ['is_active' => false]);

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('a successful sign in records the last login time', function () {
    $user = makeUser(RoleService::EDITOR);

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect(route('dashboard'));

    expect($user->fresh()->last_login_at)->not->toBeNull();
});

test('a user deactivated mid-session is signed out on the next request', function () {
    $user = makeUser(RoleService::EDITOR);

    $this->actingAs($user)->get(route('dashboard'))->assertOk();

    $user->forceFill(['is_active' => false])->save();

    $this->actingAs($user->fresh())->get(route('dashboard'))->assertRedirect(route('login'));
    $this->assertGuest();
});
