<?php

use App\Models\Role;
use App\Services\RoleService;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
    $this->seed(RoleSeeder::class);
});

test('roles index lists roles with user counts and hides restricted roles from admins', function () {
    $admin = makeUser(RoleService::ADMIN);

    $this->actingAs($admin)
        ->get(route('roles.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard/roles/Index')
            ->where('roles.data', fn ($roles) => collect($roles)->pluck('name')->diff([RoleService::DEVELOPER, RoleService::ADMIN])->count() === count($roles))
            ->has('roles.data.0.users_count'));
});

test('developers see the Developer role read-only', function () {
    $this->actingAs(makeDeveloper())
        ->get(route('roles.edit', Role::findByName(RoleService::DEVELOPER)))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard/roles/Edit')
            ->where('readOnly', true)
            ->where('role.name_editable', false));
});

test('users without role access are forbidden', function () {
    $this->actingAs(makeUser(RoleService::REPORTER))
        ->get(route('roles.index'))
        ->assertForbidden();
});

test('admins cannot open the Developer or Admin role', function () {
    $admin = makeUser(RoleService::ADMIN);

    $this->actingAs($admin)->get(route('roles.edit', Role::findByName(RoleService::DEVELOPER)))->assertNotFound();
    $this->actingAs($admin)->get(route('roles.edit', Role::findByName(RoleService::ADMIN)))->assertNotFound();
});

test('a role can be created from a tree selection', function () {
    $this->actingAs(makeUser(RoleService::ADMIN))
        ->post(route('roles.store'), [
            'roleName' => 'Sports Desk',
            'description' => 'Sports editors',
            'permissions' => [
                'content' => ['checked' => false, 'partialChecked' => true],
                'article' => ['checked' => false, 'partialChecked' => true],
                'article_access' => ['checked' => true, 'partialChecked' => false],
                'article_create' => ['checked' => true, 'partialChecked' => false],
            ],
        ])
        ->assertRedirect(route('roles.index'))
        ->assertInertiaFlash('toast.type', 'success');

    $role = Role::findByName('Sports Desk');

    expect($role->permissions->pluck('name')->sort()->values()->all())->toBe(['article_access', 'article_create'])
        ->and($role->description)->toBe('Sports editors');
});

test('a role needs at least one real permission and a unique name', function () {
    $admin = makeUser(RoleService::ADMIN);

    $this->actingAs($admin)
        ->post(route('roles.store'), ['roleName' => '', 'permissions' => ['content' => ['checked' => true]]])
        ->assertSessionHasErrors(['roleName', 'permissions']);

    $this->actingAs($admin)
        ->post(route('roles.store'), ['roleName' => RoleService::EDITOR, 'permissions' => ['article_access' => ['checked' => true]]])
        ->assertSessionHasErrors('roleName');

    $this->actingAs($admin)
        ->post(route('roles.store'), ['roleName' => 'Hacker', 'permissions' => ['root_everything' => ['checked' => true]]])
        ->assertSessionHasErrors('permissions');
});

test('editing a role syncs permissions and shows partial selection', function () {
    $role = Role::findByName(RoleService::REPORTER);

    $this->actingAs(makeUser(RoleService::ADMIN))
        ->get(route('roles.edit', $role))
        ->assertInertia(fn (Assert $page) => $page
            ->where('rolePermissions.article.partialChecked', true)
            ->where('rolePermissions.article_create.checked', true));

    $this->actingAs(makeUser(RoleService::ADMIN))
        ->put(route('roles.update', $role), [
            'roleName' => RoleService::REPORTER,
            'permissions' => ['article_access' => ['checked' => true]],
        ])
        ->assertRedirect(route('roles.index'));

    expect($role->fresh()->permissions->pluck('name')->all())->toBe(['article_access']);
});

test('the Developer role cannot be changed', function () {
    $role = Role::findByName(RoleService::DEVELOPER);

    $this->actingAs(makeDeveloper())
        ->put(route('roles.update', $role), [
            'roleName' => 'Root',
            'permissions' => ['article_access' => ['checked' => true]],
        ])
        ->assertInertiaFlash('toast.type', 'error');

    expect($role->fresh()->name)->toBe(RoleService::DEVELOPER);
});

test('roles with users cannot be deleted, empty custom roles can', function () {
    $admin = makeUser(RoleService::ADMIN);
    makeUser(RoleService::EDITOR);

    $this->actingAs($admin)
        ->delete(route('roles.destroy', Role::findByName(RoleService::EDITOR)))
        ->assertInertiaFlash('toast.type', 'error');
    expect(Role::query()->where('name', RoleService::EDITOR)->exists())->toBeTrue();

    $custom = Role::create(['name' => 'Temp', 'guard_name' => 'web']);
    $this->actingAs($admin)
        ->delete(route('roles.destroy', $custom))
        ->assertInertiaFlash('toast.type', 'success');
    $this->assertSoftDeleted($custom);
});

test('non developers only see permissions they hold in the tree', function () {
    $role = Role::create(['name' => 'Role Manager', 'guard_name' => 'web']);
    $role->givePermissionTo(['role_access', 'role_create', 'article_access']);
    $manager = makeUser('Role Manager');

    $this->actingAs($manager)
        ->get(route('roles.create'))
        ->assertInertia(fn (Assert $page) => $page->where('allPermissions', function ($tree) {
            $modules = collect($tree)->flatMap(fn ($group) => collect($group['children'] ?? [$group])->pluck('key'))->all();

            return $modules === ['article', 'role'];
        }));
});

test('a non developer cannot keep or grant permissions beyond their own', function () {
    $role = Role::create(['name' => 'Role Manager', 'guard_name' => 'web']);
    $role->givePermissionTo(['role_access', 'role_create', 'role_update', 'article_access']);
    $manager = makeUser('Role Manager');

    $target = Role::create(['name' => 'Desk', 'guard_name' => 'web']);
    $target->givePermissionTo(['article_access', 'user_delete']);

    $this->actingAs($manager)
        ->put(route('roles.update', $target), [
            'roleName' => 'Desk',
            'permissions' => ['article_access' => ['checked' => true], 'setting_update' => ['checked' => true]],
        ])
        ->assertRedirect();

    // setting_update is dropped (not held), user_delete is kept (hidden from the manager).
    expect($target->fresh()->permissions->pluck('name')->sort()->values()->all())
        ->toBe(['article_access', 'user_delete']);
});
