<?php

namespace App\Services\Content;

use App\Enums\ArticleStatus;
use App\Models\Article;
use App\Models\ArticleNote;
use App\Models\ArticlePendingChange;
use App\Models\User;
use App\Notifications\ArticleActivity;
use App\Support\Slug;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/**
 * The review loop around a story: who is told what when it is submitted,
 * sent back, scheduled or published, review notes, and changes to approved
 * stories that wait for an editor.
 */
class EditorialWorkflow
{
    /**
     * Someone without publish rights saving a live or scheduled story: the
     * edit waits for approval instead of changing what readers see.
     */
    public function needsApproval(Article $article, User $actor): bool
    {
        return $article->exists && $article->isApproved() && ! $actor->can('publish', Article::class);
    }

    /**
     * @param  array<string, mixed>  $data  validated ArticleRequest data
     * @param  array<string, array<string, mixed>>  $translations
     */
    public function propose(Article $article, array $data, array $translations, User $actor, ?string $note = null): ArticlePendingChange
    {
        $isNew = ! $article->pendingChange()->exists();

        $change = $article->pendingChange()->updateOrCreate([], [
            'user_id' => $actor->id,
            'payload' => [
                'data' => Arr::except($data, ['translations', 'review_note', 'apply_pending']),
                'translations' => $translations,
            ],
        ]);

        if ($isNew || filled($note)) {
            $this->log($article, $actor, ArticleNote::CHANGES_PROPOSED, $note);
            $this->send(
                $this->publishers($actor),
                $article,
                "{$actor->name} suggested changes to “{$this->title($article)}”",
                $note,
                $actor,
            );
        }

        return $change;
    }

    /**
     * Put the waiting changes live. Status, schedule and the featured and
     * breaking flags stay as the desk set them.
     */
    public function apply(Article $article, User $actor): void
    {
        $change = $article->pendingChange()->firstOrFail();

        DB::transaction(function () use ($article, $change, $actor): void {
            $data = [
                ...$change->payload['data'],
                'status' => $article->status->value,
                'publish_at' => $article->publish_at?->toIso8601String(),
                'is_featured' => $article->is_featured,
                'is_breaking' => $article->is_breaking,
            ];

            app(ArticleService::class)->save($article, $data, $this->uniqueSlugs($article, $change->payload['translations']), $actor);
        });

        $this->markApplied($article, $actor);
    }

    /**
     * An editor saved the story with the suggested changes loaded (possibly
     * after adjusting them): the suggestion is done.
     */
    public function markApplied(Article $article, User $actor): void
    {
        $change = $article->pendingChange()->first();

        if ($change === null) {
            return;
        }

        $change->delete();
        $this->log($article, $actor, ArticleNote::CHANGES_APPLIED);

        if ($change->user_id !== null && $change->user_id !== $actor->id) {
            $this->send(
                User::query()->whereKey($change->user_id)->get(),
                $article,
                "Your changes to “{$this->title($article)}” were approved and are live",
                null,
                $actor,
            );
        }
    }

    public function discard(Article $article, User $actor, ?string $note = null): void
    {
        $change = $article->pendingChange()->firstOrFail();
        $change->delete();

        $this->log($article, $actor, ArticleNote::CHANGES_DISCARDED, $note);

        if ($change->user_id !== null && $change->user_id !== $actor->id) {
            $this->send(
                User::query()->whereKey($change->user_id)->get(),
                $article,
                "Your changes to “{$this->title($article)}” were not applied",
                $note,
                $actor,
            );
        }
    }

    /**
     * Record and announce a status change (or a note left while saving).
     */
    public function saved(Article $article, ?ArticleStatus $before, ?User $actor, ?string $note = null): void
    {
        $status = $article->status;
        $title = $this->title($article);
        $by = $actor ? " by {$actor->name}" : '';

        if ($before === $status || ($before === null && $status === ArticleStatus::DRAFT)) {
            if (filled($note) && $actor !== null) {
                $this->addNote($article, $actor, (string) $note);
            }

            return;
        }

        [$kind, $recipients, $message] = match (true) {
            $status === ArticleStatus::REVIEW => [ArticleNote::SUBMITTED, $this->publishers($actor),
                ($actor->name ?? 'Someone')." sent “{$title}” for review"],
            $status === ArticleStatus::DRAFT && $before === ArticleStatus::REVIEW => [ArticleNote::SENT_BACK,
                $this->creator($article, $actor), "“{$title}” was sent back to you{$by}"],
            $status === ArticleStatus::PUBLISHED => [ArticleNote::PUBLISHED, $this->creator($article, $actor),
                $actor ? "“{$title}” was published{$by}" : "“{$title}” went live as scheduled"],
            $status === ArticleStatus::SCHEDULED => [ArticleNote::SCHEDULED, $this->creator($article, $actor),
                "“{$title}” is scheduled to go live on ".$article->publish_at?->format('j M Y, H:i')],
            $before === ArticleStatus::PUBLISHED => [ArticleNote::UNPUBLISHED, $this->creator($article, $actor),
                "“{$title}” was taken off the public site{$by}"],
            default => [null, new Collection, ''],
        };

        if ($kind === null) {
            if (filled($note) && $actor !== null) {
                $this->addNote($article, $actor, (string) $note);
            }

            return;
        }

        $this->log($article, $actor, $kind, $note);
        $this->send($recipients, $article, $message, $note, $actor);
    }

    public function addNote(Article $article, User $actor, string $body): ArticleNote
    {
        $note = $this->log($article, $actor, ArticleNote::NOTE, $body);

        $ids = $article->notes()->whereNotNull('user_id')->distinct()->pluck('user_id')
            ->push($article->created_by, $article->pendingChange()->value('user_id'))
            ->filter()
            ->reject(fn (int $id): bool => $id === $actor->id)
            ->unique();

        $this->send(
            User::query()->whereKey($ids->all())->where('is_active', true)->get(),
            $article,
            "{$actor->name} left a note on “{$this->title($article)}”",
            $body,
            $actor,
        );

        return $note;
    }

    private function log(Article $article, ?User $actor, string $kind, ?string $body = null): ArticleNote
    {
        return $article->notes()->create([
            'user_id' => $actor?->id,
            'kind' => $kind,
            'body' => filled($body) ? trim((string) $body) : null,
        ]);
    }

    /**
     * @param  Collection<int, User>  $recipients
     */
    private function send(Collection $recipients, Article $article, string $message, ?string $note, ?User $actor): void
    {
        if ($recipients->isEmpty()) {
            return;
        }

        Notification::send($recipients, new ArticleActivity($article, $message, filled($note) ? trim((string) $note) : null, $actor?->name));
    }

    /**
     * Active staff who may publish, i.e. who act on review requests.
     *
     * @return Collection<int, User>
     */
    private function publishers(?User $except): Collection
    {
        return User::permission('article_publish')
            ->where('is_active', true)
            ->when($except, fn ($query) => $query->whereKeyNot($except->id))
            ->get();
    }

    /**
     * @return Collection<int, User>
     */
    private function creator(Article $article, ?User $actor): Collection
    {
        if ($article->created_by === null || $article->created_by === $actor?->id) {
            return new Collection;
        }

        return User::query()->whereKey($article->created_by)->where('is_active', true)->get();
    }

    private function title(Article $article): string
    {
        $article->load('translations');

        return (string) ($article->translated('title') ?? "Story #{$article->id}");
    }

    /**
     * @param  array<string, array<string, mixed>>  $translations
     * @return array<string, array<string, mixed>>
     */
    private function uniqueSlugs(Article $article, array $translations): array
    {
        foreach ($translations as $locale => $row) {
            if (filled($row['title'] ?? null)) {
                $translations[$locale]['slug'] = Slug::unique(
                    (string) (($row['slug'] ?? null) ?: $row['title']),
                    'article_translations',
                    $locale,
                    'article_id',
                    $article->id,
                );
            }
        }

        return $translations;
    }
}
