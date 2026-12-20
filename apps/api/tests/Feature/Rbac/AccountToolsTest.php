<?php

use App\Models\Author;
use App\Models\MediaFile;
use App\Models\Role;
use App\Models\User;
use App\Notifications\StaffInvitation;
use App\Services\RoleService;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Activitylog\Models\Activity;

test('admins invite new staff by email and can give them a byline at once', function () {
    Notification::fake();
    $admin = makeUser(RoleService::ADMIN);

    $this->actingAs($admin)
        ->post(route('users.store'), [
            'name' => 'Nadia Rahman',
            'email' => 'nadia@example.test',
            'role_id' => Role::findByName(RoleService::REPORTER)->id,
            'is_active' => true,
            'send_invite' => true,
            'create_author' => true,
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('users.index'));

    $user = User::query()->where('email', 'nadia@example.test')->sole();

    Notification::assertSentTo($user, StaffInvitation::class);
    expect(Author::query()->where('user_id', $user->id)->sole()->translated('name'))->toBe('Nadia Rahman');
});

test('without an invitation a password is still required', function () {
    $this->actingAs(makeUser(RoleService::ADMIN))
        ->post(route('users.store'), [
            'name' => 'No Password',
            'email' => 'nopass@example.test',
            'role_id' => Role::findByName(RoleService::REPORTER)->id,
            'send_invite' => false,
        ])
        ->assertSessionHasErrors('password');
});

test('admins reset a colleague’s lost two-factor sign-in but not their own', function () {
    $admin = makeUser(RoleService::ADMIN);
    $editor = makeUser(RoleService::EDITOR);
    $editor->forceFill([
        'two_factor_secret' => encrypt('secret'),
        'two_factor_recovery_codes' => encrypt('[]'),
        'two_factor_confirmed_at' => now(),
    ])->save();

    $this->actingAs($admin)
        ->post(route('users.two-factor.reset', $editor))
        ->assertRedirect();

    expect($editor->fresh()->two_factor_secret)->toBeNull()
        ->and($editor->fresh()->two_factor_confirmed_at)->toBeNull()
        ->and(Activity::query()->where('event', 'two_factor_reset')->where('subject_id', $editor->id)->exists())->toBeTrue();

    $this->actingAs($admin)
        ->post(route('users.two-factor.reset', $admin))
        ->assertForbidden();
});

test('admins can email a password link and create a byline later', function () {
    Notification::fake();
    $admin = makeUser(RoleService::ADMIN);
    $reporter = makeUser(RoleService::REPORTER, ['name' => 'Karim Uddin']);

    $this->actingAs($admin)->post(route('users.invite', $reporter))->assertRedirect();
    Notification::assertSentTo($reporter, StaffInvitation::class);

    $this->actingAs($admin)->post(route('users.author', $reporter))->assertRedirect();
    $author = Author::query()->where('user_id', $reporter->id)->sole();

    $this->actingAs($admin)
        ->get(route('users.edit', $reporter))
        ->assertInertia(fn (Assert $page) => $page
            ->where('user.author.id', $author->id)
            ->where('user.has_second_factor', false));
});

test('reporters edit details of their own uploads only', function () {
    $reporter = makeUser(RoleService::REPORTER);
    $own = MediaFile::factory()->create(['uploaded_by' => $reporter->id]);
    $other = MediaFile::factory()->create(['uploaded_by' => makeUser(RoleService::REPORTER)->id]);

    $this->actingAs($reporter)
        ->put(route('media.update', $own), ['credit' => 'Photo: Staff', 'alt' => ['en' => 'Flooded road']])
        ->assertSessionHasNoErrors();

    expect($own->fresh()->credit)->toBe('Photo: Staff');

    $this->actingAs($reporter)
        ->put(route('media.update', $other), ['credit' => 'Mine now'])
        ->assertForbidden();
});

test('the activity log names translated items without lazy loading', function () {
    $editor = makeUser(RoleService::EDITOR);

    $this->actingAs($editor)
        ->post(route('breaking-news.store'), [
            'article_id' => null,
            'external_url' => 'https://example.com/live',
            'open_in_new_tab' => false,
            'severity' => 'breaking',
            'is_active' => true,
            'ttl_hours' => 2,
            'headlines' => [
                'bn' => ['headline' => 'জরুরি'],
                'en' => ['headline' => 'Urgent update'],
            ],
        ])
        ->assertSessionHasNoErrors();

    $this->actingAs($editor)
        ->get(route('activity.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('entries.data', fn ($entries) => collect($entries)->pluck('subject')->filter()->isNotEmpty()));
});

test('editors read the activity log without developer console entries', function () {
    activity('developer')->log('Ran SQL');
    activity('users')->event('two_factor_reset')->log('Reset two-factor sign-in');

    $this->actingAs(makeUser(RoleService::EDITOR))
        ->get(route('activity.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard/activity/Index')
            ->where('entries.data', fn ($entries) => collect($entries)->pluck('description')->doesntContain('Ran SQL')
                && collect($entries)->pluck('description')->contains('Reset two-factor sign-in')));

    $this->actingAs(makeUser(RoleService::REPORTER))
        ->get(route('activity.index'))
        ->assertForbidden();
});
