<?php

use App\Services\RoleService;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    config(['security.two_factor.enforced' => true, 'security.two_factor.roles' => ['Developer', 'Admin']]);
});

test('admins without a second factor are sent to the security settings', function () {
    $this->actingAs(makeUser(RoleService::ADMIN))
        ->get(route('dashboard'))
        ->assertRedirect(route('security.edit'))
        ->assertInertiaFlash('toast.type', 'warning');

    $this->actingAs(makeDeveloper(twoFactor: false))
        ->get(route('articles.index'))
        ->assertRedirect(route('security.edit'));
});

test('json requests get a 403 instead of a redirect', function () {
    $this->actingAs(makeUser(RoleService::ADMIN))
        ->getJson(route('media.index'))
        ->assertForbidden();
});

test('a confirmed authenticator app or a passkey unlocks the dashboard', function () {
    $this->actingAs(makeDeveloper())
        ->get(route('dashboard'))
        ->assertOk();

    $admin = makeUser(RoleService::ADMIN);
    DB::table('passkeys')->insert([
        'user_id' => $admin->id,
        'name' => 'Laptop',
        'credential_id' => 'cred-1',
        'credential' => '{}',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertOk();
});

test('other roles are not forced to enrol', function () {
    $this->actingAs(makeUser(RoleService::EDITOR))
        ->get(route('dashboard'))
        ->assertOk();
});

test('enforcement can be switched off', function () {
    config(['security.two_factor.enforced' => false]);

    $this->actingAs(makeUser(RoleService::ADMIN))
        ->get(route('dashboard'))
        ->assertOk();
});

test('the security page explains why the user was sent there', function () {
    $this->actingAs(makeUser(RoleService::ADMIN))
        ->withSession(['auth.password_confirmed_at' => time()])
        ->get(route('security.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('settings/Security')
            ->where('secondFactorRequired', true));

    $this->actingAs(makeUser(RoleService::EDITOR))
        ->withSession(['auth.password_confirmed_at' => time()])
        ->get(route('security.edit'))
        ->assertInertia(fn (Assert $page) => $page->where('secondFactorRequired', false));
});
