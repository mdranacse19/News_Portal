<?php

namespace App\Notifications;

use App\Models\Article;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * A step in a story's review loop (submitted, sent back, published, note…),
 * shown under the bell and, unless the user opted out, emailed.
 */
class ArticleActivity extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly Article $article,
        public readonly string $message,
        public readonly ?string $note = null,
        public readonly ?string $actor = null,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        $mail = $notifiable instanceof User && $notifiable->email_notifications;

        return $mail ? ['database', 'mail'] : ['database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject($this->message)
            ->greeting($this->message)
            ->lineIf(filled($this->note), '“'.$this->note.'”'.($this->actor ? " — {$this->actor}" : ''))
            ->action('Open the story', route('articles.edit', $this->article))
            ->line('You can turn these emails off under Settings → Profile.');
    }

    /**
     * @return array{article_id: int, message: string, note: string|null, actor: string|null, url: string}
     */
    public function toArray(object $notifiable): array
    {
        return [
            'article_id' => $this->article->id,
            'message' => $this->message,
            'note' => $this->note,
            'actor' => $this->actor,
            'url' => route('articles.edit', $this->article, false),
        ];
    }
}
