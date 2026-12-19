<?php

namespace App\Notifications;

use App\Models\ContactMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

/**
 * Tells the newsroom inbox that a reader wrote in through the contact form.
 */
class ContactMessageReceived extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly ContactMessage $contact) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $subject = $this->contact->subject ?: Str::limit($this->contact->message, 60);

        return (new MailMessage)
            ->subject("New contact message: {$subject}")
            ->replyTo($this->contact->email, $this->contact->name)
            ->greeting('New message from the website')
            ->line("**From:** {$this->contact->name} <{$this->contact->email}>")
            ->lineIf(filled($this->contact->phone), "**Phone:** {$this->contact->phone}")
            ->lineIf(filled($this->contact->subject), "**Subject:** {$this->contact->subject}")
            ->line(Str::limit($this->contact->message, 1000))
            ->action('Open in the inbox', route('contact-messages.show', $this->contact));
    }
}
