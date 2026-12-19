<?php

use App\Models\User;
use App\Services\RoleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
