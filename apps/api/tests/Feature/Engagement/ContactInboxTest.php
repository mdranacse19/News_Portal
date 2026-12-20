<?php

use App\Models\ContactMessage;
use App\Models\Setting;
use App\Notifications\ContactMessageReceived;
use App\Services\RoleService;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

function contactMessage(array $overrides = []): ContactMessage
{
    return ContactMessage::query()->create([
        'name' => 'Karim',
        'email' => 'karim@example.com',
        'subject' => 'Correction',
        'message' => 'The date in yesterday\'s story is wrong.',
        'locale' => 'bn',
        ...$overrides,
    ]);
}

test('moderators read and triage reader messages', function () {
    $moderator = makeUser(RoleService::MODERATOR);
    $message = contactMessage();
    contactMessage(['subject' => 'Advertising', 'status' => 'archived']);

    $this->actingAs($moderator)
        ->get(route('contact-messages.index', ['status' => 'new']))
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard/contact-messages/Index')
            ->has('messages.data', 1)
            ->where('counts.new', 1)
            ->where('counts.archived', 1));

    $this->actingAs($moderator)
        ->get(route('contact-messages.show', $message))
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard/contact-messages/Show')
            ->where('message.status', 'read')
            ->where('message.handler', $moderator->name));

    expect($message->refresh())->status->toBe('read')->read_at->not->toBeNull();

    $this->actingAs($moderator)
        ->put(route('contact-messages.update', $message), ['status' => 'replied'])
        ->assertRedirect();

    expect($message->refresh()->status)->toBe('replied');

    $this->actingAs($moderator)
        ->put(route('contact-messages.update', $message), ['status' => 'spam'])
        ->assertSessionHasErrors('status');

    $this->actingAs($moderator)
        ->delete(route('contact-messages.destroy', $message))
        ->assertRedirect(route('contact-messages.index'));

    expect(ContactMessage::query()->count())->toBe(1);
});

test('the inbox searches name, email and subject', function () {
    contactMessage();
    contactMessage(['name' => 'Selina', 'email' => 'selina@example.com', 'subject' => 'Tip']);

    $this->actingAs(makeUser(RoleService::MODERATOR))
        ->get(route('contact-messages.index', ['search' => 'selina']))
        ->assertInertia(fn (Assert $page) => $page->has('messages.data', 1)->where('messages.data.0.name', 'Selina'));
});

test('viewing without update permission leaves a message unread', function () {
    $message = contactMessage();

    $this->actingAs(makeUserWithPermissions(['contact_message_access']))
        ->get(route('contact-messages.show', $message))
        ->assertOk();

    expect($message->refresh()->status)->toBe('new');

    $this->actingAs(makeUser(RoleService::REPORTER))->get(route('contact-messages.index'))->assertForbidden();
});

test('new contact messages are emailed to the notify address', function () {
    Notification::fake();
    Setting::put('general', 'notify_email', 'desk@example.com');

    $this->postJson('/api/v1/contact', [
        'name' => 'Rahim',
        'email' => 'rahim@example.com',
        'message' => 'There is a story worth covering here.',
        'locale' => 'bn',
    ])->assertCreated();

    Notification::assertSentOnDemand(
        ContactMessageReceived::class,
        fn (ContactMessageReceived $notification, array $channels, AnonymousNotifiable $notifiable) => $notifiable->routes['mail'] === 'desk@example.com'
            && $notification->toMail($notifiable)->replyTo[0][0] === 'rahim@example.com',
    );
});

test('the environment address is used when the notify setting is empty', function () {
    Notification::fake();
    config(['news.contact_notify_email' => 'fallback@example.com']);

    $this->postJson('/api/v1/contact', [
        'name' => 'Rahim',
        'email' => 'rahim@example.com',
        'message' => 'There is a story worth covering here.',
    ])->assertCreated();

    Notification::assertSentOnDemand(
        ContactMessageReceived::class,
        fn (ContactMessageReceived $notification, array $channels, AnonymousNotifiable $notifiable) => $notifiable->routes['mail'] === 'fallback@example.com',
    );
});

test('no email is sent when no notify address is set', function () {
    Notification::fake();
    config(['news.contact_notify_email' => null]);

    $this->postJson('/api/v1/contact', [
        'name' => 'Rahim',
        'email' => 'rahim@example.com',
        'message' => 'There is a story worth covering here.',
    ])->assertCreated();

    Notification::assertNothingSent();
});
