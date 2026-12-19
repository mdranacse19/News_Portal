<?php

use App\Services\Developer\ImpersonationService;
use App\Services\RoleService;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Spatie\Activitylog\Models\Activity;

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
    $this->seed(RoleSeeder::class);

    $this->developer = makeDeveloper();
    $this->withSession(['auth.password_confirmed_at' => time()]);
});

test('account switching does not require password confirmation', function () {
    $target = makeUser(RoleService::EDITOR);

    $this->flushSession();

    $this->actingAs($this->developer)
        ->post(route('developer.impersonate', $target))
        ->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs($target);
});

test('a developer can switch into a user and return', function () {
    $target = makeUser(RoleService::EDITOR);

    $this->actingAs($this->developer)
        ->post(route('developer.impersonate', $target))
        ->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs($target);
    expect(session(ImpersonationService::SESSION_KEY)['impersonator_id'])->toBe($this->developer->id);

    $this->get(route('profile.edit'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('auth.impersonation.impersonator.id', $this->developer->id)
            ->where('auth.isDeveloper', false)
            ->where('auth.roles', [RoleService::EDITOR]));

    $this->post(route('impersonation.leave'))->assertRedirect(route('users.index'));

    $this->assertAuthenticatedAs($this->developer);
    expect(session()->has(ImpersonationService::SESSION_KEY))->toBeFalse();

    expect(Activity::query()->where('log_name', 'developer')->where('event', 'impersonation.start')->exists())->toBeTrue()
        ->and(Activity::query()->where('log_name', 'developer')->where('event', 'impersonation.stop')->exists())->toBeTrue();
});

test('a developer cannot switch into another developer or an inactive user', function () {
    $otherDeveloper = makeDeveloper();

    $this->actingAs($this->developer)
        ->post(route('developer.impersonate', $otherDeveloper))
        ->assertInertiaFlash('toast.type', 'error');
    $this->assertAuthenticatedAs($this->developer);

    $inactive = makeUser(RoleService::EDITOR, ['is_active' => false]);

    $this->actingAs($this->developer)
        ->post(route('developer.impersonate', $inactive))
        ->assertInertiaFlash('toast.type', 'error');
    $this->assertAuthenticatedAs($this->developer);
});

test('non developers cannot switch accounts', function () {
    $user = makeUser(RoleService::ADMIN);
    $target = makeUser(RoleService::EDITOR);

    $this->actingAs($user)
        ->post(route('developer.impersonate', $target))
        ->assertNotFound();
});

test('the console and nested switching are unavailable while switched in', function () {
    $target = makeUser(RoleService::EDITOR);
    $this->actingAs($this->developer)->post(route('developer.impersonate', $target));

    $this->get(route('developer.index'))->assertNotFound();
    $this->post(route('developer.impersonate', makeUser(RoleService::REPORTER)))->assertNotFound();
});

test('password changes are blocked while switched in', function () {
    $target = makeUser(RoleService::EDITOR);
    $this->actingAs($this->developer)->post(route('developer.impersonate', $target));

    $this->from(route('security.edit'))
        ->put(route('user-password.update'), [
            'current_password' => 'password',
            'password' => 'NewPass@12345',
            'password_confirmation' => 'NewPass@12345',
        ])
        ->assertRedirect(route('security.edit'))
        ->assertInertiaFlash('toast.type', 'error');
});

test('log out while switched in returns to the developer', function () {
    $target = makeUser(RoleService::EDITOR);
    $this->actingAs($this->developer)->post(route('developer.impersonate', $target));

    $this->post(route('logout'))->assertRedirect(route('users.index'));

    $this->assertAuthenticatedAs($this->developer);
});

test('an expired switch returns to the developer', function () {
    $target = makeUser(RoleService::EDITOR);
    $this->actingAs($this->developer)->post(route('developer.impersonate', $target));

    $this->travel(config('developer.impersonation.ttl_minutes') + 1)->minutes();

    $this->get(route('dashboard'))->assertRedirect(route('users.index'));

    $this->assertAuthenticatedAs($this->developer);
});

test('profile edits are blocked while switched in', function () {
    $target = makeUser(RoleService::EDITOR);
    $this->actingAs($this->developer)->post(route('developer.impersonate', $target));

    $this->from(route('profile.edit'))
        ->patch(route('profile.update'), ['name' => 'Renamed', 'email' => $target->email])
        ->assertRedirect(route('profile.edit'))
        ->assertInertiaFlash('toast.type', 'error');

    expect($target->fresh()->name)->toBe($target->name);
});

test('write requests made while switched in are recorded in the developer log', function () {
    $target = makeUser(RoleService::ADMIN);
    $editor = makeUser(RoleService::EDITOR);
    $this->actingAs($this->developer)->post(route('developer.impersonate', $target));

    $this->put(route('users.update', $editor), [
        'name' => 'Renamed Editor',
        'email' => $editor->email,
        'role_id' => $editor->roles->first()->id,
        'is_active' => true,
    ])->assertRedirect();

    $entry = Activity::query()->where('log_name', 'developer')->where('event', 'impersonation.request')->latest('id')->first();

    expect($entry)->not->toBeNull()
        ->and($entry->causer_id)->toBe($this->developer->id)
        ->and($entry->getProperty('details')['route'])->toBe('users.update');
});

test('developers see the switch flag data on the users list', function () {
    $this->actingAs($this->developer)
        ->get(route('users.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('auth.isDeveloper', true));
});
