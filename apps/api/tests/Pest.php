<?php

use App\Models\Role;
use App\Models\User;
use App\Services\RoleService;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature', 'Unit');

/**
 * A user holding the Developer role, with confirmed two-factor by default.
 */
function makeDeveloper(bool $twoFactor = true): User
{
    $factory = User::factory()->withRole(RoleService::DEVELOPER);

    return ($twoFactor ? $factory->withTwoFactor() : $factory)->create();
}

/**
 * @param  array<string, mixed>  $attributes
 */
function makeUser(?string $role = null, array $attributes = []): User
{
    $factory = User::factory();

    return ($role ? $factory->withRole($role) : $factory)->create($attributes);
}

/**
 * A user whose only role grants exactly these permissions.
 *
 * @param  list<string>  $permissions
 */
function makeUserWithPermissions(array $permissions): User
{
    if (! Role::query()->exists()) {
        app(PermissionSeeder::class)->run();
        app(RoleSeeder::class)->run(app(RoleService::class));
    }

    $role = Role::query()->create(['name' => 'Custom '.Str::random(6), 'guard_name' => 'web']);
    $role->syncPermissions($permissions);

    return tap(User::factory()->create())->assignRole($role);
}
