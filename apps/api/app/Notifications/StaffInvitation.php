<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Welcome email for a new staff account with a link to choose a password,
 * so admins never have to type or send one.
 */
class StaffInvitation extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly string $token,
        public readonly string $inviter,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $app = (string) config('app.name');
        $email = $notifiable instanceof User ? $notifiable->email : '';
        $role = $notifiable instanceof User ? $notifiable->getRoleNames()->first() : null;
        $minutes = (int) config('auth.passwords.users.expire', 60);

        return (new MailMessage)
            ->subject("You have been invited to {$app}")
            ->greeting('Welcome to the newsroom')
            ->line("{$this->inviter} created a {$app} dashboard account for you".($role ? " as {$role}." : '.'))
            ->line("Your sign-in email is **{$email}**. Choose a password to get started.")
            ->action('Choose your password', route('password.reset', ['token' => $this->token, 'email' => $email]))
            ->line("This link works for {$minutes} minutes. If it has expired, use “Forgot password” on the sign-in page or ask an admin to send a new invitation.");
    }
}
