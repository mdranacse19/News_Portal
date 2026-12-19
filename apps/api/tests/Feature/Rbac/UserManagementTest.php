<?php

use App\Models\Role;
use App\Models\User;
use App\Services\RoleService;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
    $this->seed(RoleSeeder::class);
});

function roleId(string $name): int
{
    return Role::findByName($name)->id;
}

test('admins list users without seeing developer accounts', function () {
    $admin = makeUser(RoleService::ADMIN);
    makeDeveloper();
    makeUser(RoleService::EDITOR, ['name' => 'Desk Editor']);

    $this->actingAs($admin)
        ->get(route('users.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard/users/Index')
            ->has('users.data', 2)
            ->where('users.data.0.name', 'Desk Editor')
            ->where('users.data.0.can.impersonate', false));
});

test('users can be searched by name or email', function () {
    $admin = makeUser(RoleService::ADMIN);
    makeUser(RoleService::EDITOR, ['name' => 'Rahim Uddin', 'email' => 'rahim@example.test']);
    makeUser(RoleService::EDITOR, ['name' => 'Karim', 'email' => 'karim@example.test']);

    $this->actingAs($admin)
        ->get(route('users.index', ['search' => 'rahim']))
        ->assertInertia(fn (Assert $page) => $page->has('users.data', 1)->where('filters.search', 'rahim'));
});

test('an admin creates a verified staff account with a role', function () {
    $this->actingAs(makeUser(RoleService::ADMIN))
        ->post(route('users.store'), [
            'name' => 'New Reporter',
            'email' => 'reporter.new@example.test',
            'phone' => '01700000000',
            'role_id' => roleId(RoleService::REPORTER),
            'is_active' => true,
            'password' => 'Secret@12345',
            'password_confirmation' => 'Secret@12345',
        ])
        ->assertRedirect(route('users.index'))
        ->assertInertiaFlash('toast.type', 'success');

    $user = User::query()->where('email', 'reporter.new@example.test')->firstOrFail();

    expect($user->hasRole(RoleService::REPORTER))->toBeTrue()
        ->and($user->email_verified_at)->not->toBeNull()
        ->and(Hash::check('Secret@12345', $user->password))->toBeTrue();
});

test('the Developer role cannot be assigned by admins', function () {
    $this->actingAs(makeUser(RoleService::ADMIN))
        ->post(route('users.store'), [
            'name' => 'Sneaky',
            'email' => 'sneaky@example.test',
            'role_id' => roleId(RoleService::DEVELOPER),
            'password' => 'Secret@12345',
            'password_confirmation' => 'Secret@12345',
        ])
        ->assertSessionHasErrors('role_id');
});

test('staff with user_create cannot hand out roles stronger than their own', function () {
    $role = Role::create(['name' => 'Desk Chief', 'guard_name' => 'web']);
    $role->givePermissionTo(['user_access', 'user_create', 'article_access', 'article_create', 'article_update']);
    $chief = makeUser('Desk Chief');

    $this->actingAs($chief)
        ->get(route('users.create'))
        ->assertInertia(fn (Assert $page) => $page->where('roles', fn ($roles) => collect($roles)->pluck('name')->values()->all() === ['Desk Chief']));

    foreach ([RoleService::ADMIN, RoleService::EDITOR] as $stronger) {
        $this->actingAs($chief)
            ->post(route('users.store'), [
                'name' => 'Escalation',
                'email' => strtolower($stronger).'@example.test',
                'role_id' => roleId($stronger),
                'password' => 'Secret@12345',
                'password_confirmation' => 'Secret@12345',
            ])
            ->assertSessionHasErrors('role_id');
    }
});

test('editors cannot manage admin accounts', function () {
    $role = Role::findByName(RoleService::EDITOR);
    $role->givePermissionTo(['user_access', 'user_update']);
    $editor = makeUser(RoleService::EDITOR);
    $admin = makeUser(RoleService::ADMIN);

    $this->actingAs($editor)->get(route('users.edit', $admin))->assertForbidden();
});

test('an admin updates a user and may change the password', function () {
    $admin = makeUser(RoleService::ADMIN);
    $user = makeUser(RoleService::REPORTER);

    $this->actingAs($admin)
        ->put(route('users.update', $user), [
            'name' => 'Promoted',
            'email' => $user->email,
            'role_id' => roleId(RoleService::EDITOR),
            'is_active' => false,
            'password' => 'Changed@12345',
            'password_confirmation' => 'Changed@12345',
        ])
        ->assertRedirect(route('users.index'));

    $user->refresh();

    expect($user->name)->toBe('Promoted')
        ->and($user->is_active)->toBeFalse()
        ->and($user->hasRole(RoleService::EDITOR))->toBeTrue()
        ->and(Hash::check('Changed@12345', $user->password))->toBeTrue();
});

test('nobody can deactivate, demote or remove their own account', function () {
    $developer = makeDeveloper();

    $this->actingAs($developer)
        ->put(route('users.update', $developer), [
            'name' => 'Still Me',
            'email' => $developer->email,
            'role_id' => roleId(RoleService::REPORTER),
            'is_active' => false,
        ])
        ->assertRedirect();

    $developer->refresh();
    expect($developer->is_active)->toBeTrue()
        ->and($developer->isDeveloper())->toBeTrue()
        ->and($developer->name)->toBe('Still Me');

    $this->actingAs($developer)->delete(route('users.destroy', $developer))->assertForbidden();
    expect($developer->fresh()->trashed())->toBeFalse();
});

test('users are soft deleted and can be restored', function () {
    $admin = makeUser(RoleService::ADMIN);
    $user = makeUser(RoleService::REPORTER);

    $this->actingAs($admin)->delete(route('users.destroy', $user))->assertRedirect();
    $this->assertSoftDeleted($user);

    $this->actingAs($admin)
        ->get(route('users.index', ['trashed' => 1]))
        ->assertInertia(fn (Assert $page) => $page
            ->has('users.data', 1)
            ->where('users.data.0.can.restore', true));

    $this->actingAs($admin)->post(route('users.restore', $user->id))->assertRedirect();
    expect($user->fresh()->trashed())->toBeFalse();
});

test('reporters cannot reach user management', function () {
    $this->actingAs(makeUser(RoleService::REPORTER))->get(route('users.index'))->assertForbidden();
});
