<?php

namespace App\Services\Content;

use App\Enums\ArticleStatus;
use App\Enums\VideoProvider;
use App\Models\Article;
use App\Models\ArticleRevision;
use App\Models\ArticleTranslation;
use App\Models\BreakingNews;
use App\Models\Tag;
use App\Models\User;
use App\Support\Locales;
use App\Support\Slug;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Stevebauman\Purify\Facades\Purify;

class ArticleService
{
    /** Revisions kept per article; older ones are pruned. */
    public const REVISION_LIMIT = 30;

    /** Average reading speed (words per minute) for Bengali and English news copy. */
    private const WORDS_PER_MINUTE = 200;

    /**
     * @param  array<string, mixed>  $data  validated ArticleRequest data
     * @param  array<string, array<string, mixed>>  $translations  from translationsFor()
     */
    public function save(Article $article, array $data, array $translations, User $actor): Article
    {
        return DB::transaction(function () use ($article, $data, $translations, $actor): Article {
            if ($article->exists) {
                $this->snapshot($article, $actor);
            }

            $video = filled($data['video_url'] ?? null) ? VideoProvider::parse((string) $data['video_url']) : null;

            $article->fill([
                'category_id' => $data['category_id'],
                'author_id' => $data['author_id'] ?? null,
                'featured_media_id' => $data['featured_media_id'] ?? null,
                'video_url' => $video ? $data['video_url'] : null,
                'video_provider' => $video['provider'] ?? null,
                'video_id' => $video['id'] ?? null,
                'video_media_id' => $data['video_media_id'] ?? null,
            ]);

            if ($actor->can('article_feature')) {
                $article->is_featured = (bool) ($data['is_featured'] ?? false);
            }

            if ($actor->can('article_feature') || $actor->can('breaking_news_update')) {
                $article->is_breaking = (bool) ($data['is_breaking'] ?? false);
            }

            $publishAt = isset($data['publish_at']) ? Date::parse((string) $data['publish_at']) : null;
            $this->applyStatus($article, ArticleStatus::from((string) $data['status']), $publishAt);

            if (! $article->exists) {
                $article->created_by = $actor->id;
            }

            $article->updated_by = $actor->id;
            $article->save();

            $article->syncTranslations($this->cleanTranslations($translations), 'title');
            $article->reading_time = $this->readingTime($article->load('translations'));
            $article->saveQuietly();
            $this->syncBreakingRecord($article, $actor);

            $article->tags()->sync([
                ...array_map('intval', (array) ($data['tag_ids'] ?? [])),
                ...$this->createTags((array) ($data['new_tags'] ?? [])),
            ]);

            return $article;
        });
    }

    public function applyStatus(Article $article, ArticleStatus $status, ?CarbonInterface $publishAt = null): void
    {
        $article->status = $status;

        match ($status) {
            ArticleStatus::PUBLISHED => $article->forceFill([
                'published_at' => $article->published_at ?? now(),
                'publish_at' => null,
            ]),
            ArticleStatus::SCHEDULED => $article->forceFill([
                'publish_at' => $publishAt,
                'published_at' => null,
            ]),
            // Keep the first publication date so republishing doesn't re-date the story.
            ArticleStatus::DRAFT, ArticleStatus::REVIEW => $article->forceFill(['publish_at' => null]),
            ArticleStatus::ARCHIVED => $article->forceFill(['publish_at' => null]),
        };
    }

    public const BULK_ACTIONS = ['publish', 'unpublish', 'feature', 'unfeature', 'breaking', 'unbreaking', 'category', 'delete'];

    /**
     * Apply a list action to many articles. Articles the actor may not touch,
     * or that cannot take the action in their current status, are skipped.
     *
     * @param  list<int>  $ids
     * @return array{done: int, skipped: int}
     */
    public function bulk(string $action, array $ids, User $actor, ?int $categoryId = null): array
    {
        $done = 0;
        $skipped = 0;

        $articles = Article::query()->whereKey($ids)->get();
        $skipped += count($ids) - $articles->count();

        foreach ($articles as $article) {
            $applied = DB::transaction(fn (): bool => $this->bulkOne($action, $article, $actor, $categoryId));
            $applied ? $done++ : $skipped++;
        }

        return ['done' => $done, 'skipped' => $skipped];
    }

    private function bulkOne(string $action, Article $article, User $actor, ?int $categoryId): bool
    {
        if ($action === 'delete') {
            return $actor->can('delete', $article) && (bool) $article->delete();
        }

        if (! $actor->can('update', $article)) {
            return false;
        }

        $before = $article->status;

        switch ($action) {
            case 'publish':
                if (! $actor->can('article_publish') || $article->status === ArticleStatus::PUBLISHED
                    || ! $article->status->canTransitionTo(ArticleStatus::PUBLISHED)) {
                    return false;
                }
                $this->applyStatus($article, ArticleStatus::PUBLISHED);
                break;

            case 'unpublish':
                if (! $actor->can('article_publish')
                    || ! in_array($article->status, [ArticleStatus::PUBLISHED, ArticleStatus::SCHEDULED], true)) {
                    return false;
                }
                $this->applyStatus($article, ArticleStatus::DRAFT);
                break;

            case 'feature':
            case 'unfeature':
                if (! $actor->can('article_feature')) {
                    return false;
                }
                $article->is_featured = $action === 'feature';
                break;

            case 'breaking':
            case 'unbreaking':
                if (! $actor->can('article_feature') && ! $actor->can('breaking_news_update')) {
                    return false;
                }
                $article->is_breaking = $action === 'breaking';
                break;

            case 'category':
                if ($categoryId === null) {
                    return false;
                }
                $article->category_id = $categoryId;
                break;

            default:
                return false;
        }

        $article->updated_by = $actor->id;
        $saved = $article->save();

        if ($saved && in_array($action, ['breaking', 'unbreaking', 'unpublish'], true)) {
            $this->syncBreakingRecord($article, $actor);
        }

        if ($saved && in_array($action, ['publish', 'unpublish'], true)) {
            app(EditorialWorkflow::class)->saved($article, $before, $actor);
        }

        return $saved;
    }

    /**
     * Keep any managed BreakingNews row aligned with the article's `is_breaking` flag.
     */
    private function syncBreakingRecord(Article $article, User $actor): void
    {
        $existing = BreakingNews::query()->where('article_id', $article->id)->first();

        if (! $article->is_breaking || ! $article->isPublished()) {
            if ($existing !== null && $existing->is_active) {
                $existing->update(['is_active' => false, 'updated_by' => $actor->id]);
            }

            return;
        }

        if ($existing === null) {
            BreakingNews::query()->create([
                'article_id' => $article->id,
                'severity' => 'breaking',
                'is_active' => true,
                'sort_order' => (int) BreakingNews::query()->min('sort_order') - 1,
                'starts_at' => now(),
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
            ]);

            return;
        }

        if (! $existing->is_active || $existing->isExpired()) {
            $existing->update([
                'is_active' => true,
                'starts_at' => now(),
                'expires_at' => now()->addHours(12),
                'updated_by' => $actor->id,
            ]);
        }
    }

    /**
     * Publish every scheduled article whose time has come.
     */
    public function publishDue(): int
    {
        $count = 0;

        Article::query()->dueForPublishing()->each(function (Article $article) use (&$count): void {
            $article->status = ArticleStatus::PUBLISHED;
            $article->published_at = $article->publish_at ?? now();
            $article->publish_at = null;
            $article->save();
            app(EditorialWorkflow::class)->saved($article, ArticleStatus::SCHEDULED, null);
            $count++;
        });

        return $count;
    }

    /**
     * Store the current state before it is overwritten.
     */
    public function snapshot(Article $article, ?User $actor): ArticleRevision
    {
        $article->loadMissing(['translations', 'tags']);

        $revision = $article->revisions()->create([
            'user_id' => $actor?->id,
            'snapshot' => [
                'status' => $article->status->value,
                'category_id' => $article->category_id,
                'author_id' => $article->author_id,
                'featured_media_id' => $article->featured_media_id,
                'video_url' => $article->video_url,
                'video_media_id' => $article->video_media_id,
                'is_featured' => $article->is_featured,
                'is_breaking' => $article->is_breaking,
                'tag_ids' => $article->tags->modelKeys(),
                'translations' => $article->translationsForForm(ArticleTranslation::FIELDS),
            ],
        ]);

        $stale = $article->revisions()->skip(self::REVISION_LIMIT)->take(PHP_INT_MAX)->pluck('id');

        if ($stale->isNotEmpty()) {
            ArticleRevision::query()->whereKey($stale)->delete();
        }

        return $revision;
    }

    /**
     * Bring back the text, media and taxonomy of a revision. The workflow
     * status is left as it is.
     */
    public function restoreRevision(Article $article, ArticleRevision $revision, User $actor): void
    {
        DB::transaction(function () use ($article, $revision, $actor): void {
            $this->snapshot($article, $actor);
            $state = $revision->snapshot;

            $video = filled($state['video_url'] ?? null) ? VideoProvider::parse((string) $state['video_url']) : null;

            $article->fill([
                'category_id' => $state['category_id'] ?? $article->category_id,
                'author_id' => $state['author_id'] ?? null,
                'featured_media_id' => $state['featured_media_id'] ?? null,
                'video_url' => $video ? $state['video_url'] : null,
                'video_provider' => $video['provider'] ?? null,
                'video_id' => $video['id'] ?? null,
                'video_media_id' => $state['video_media_id'] ?? null,
            ]);
            $article->updated_by = $actor->id;
            $article->save();

            /** @var array<string, array<string, mixed>> $translations */
            $translations = $state['translations'] ?? [];

            foreach ($translations as $locale => $row) {
                if (filled($row['title'] ?? null)) {
                    $translations[$locale]['slug'] = Slug::unique((string) ($row['slug'] ?: $row['title']), 'article_translations', $locale, 'article_id', $article->id);
                }
            }

            $article->syncTranslations($translations, 'title');
            $article->tags()->sync(array_map('intval', (array) ($state['tag_ids'] ?? [])));
            $article->reading_time = $this->readingTime($article->load('translations'));
            $article->saveQuietly();
        });
    }

    /**
     * @param  array<string, array<string, mixed>>  $translations
     * @return array<string, array<string, mixed>>
     */
    private function cleanTranslations(array $translations): array
    {
        foreach ($translations as $locale => $row) {
            if (array_key_exists('body', $row) && $row['body'] !== null) {
                $translations[$locale]['body'] = Purify::config('article')->clean((string) $row['body']);
            }

            foreach (['summary', 'kicker', 'seo_title', 'seo_description'] as $plain) {
                if (isset($row[$plain])) {
                    $translations[$locale][$plain] = trim(strip_tags((string) $row[$plain])) ?: null;
                }
            }
        }

        return $translations;
    }

    public function readingTime(Article $article): int
    {
        $words = 0;

        foreach (Locales::all() as $locale) {
            $body = (string) $article->translation($locale, false)?->getAttribute('body');
            $text = trim(html_entity_decode(strip_tags($body)));
            $words = max($words, $text === '' ? 0 : count(preg_split('/\s+/u', $text) ?: []));
        }

        return max(1, (int) ceil($words / self::WORDS_PER_MINUTE));
    }

    /**
     * Find or create tags typed in the editor (matched by name in any locale).
     *
     * @param  array<int, mixed>  $names
     * @return list<int>
     */
    private function createTags(array $names): array
    {
        $ids = [];

        foreach ($names as $name) {
            $name = trim((string) $name);

            if ($name === '') {
                continue;
            }

            $existing = Tag::withTrashed()->whereHas('translations', fn ($query) => $query->where('name', $name))->first();

            if ($existing) {
                if ($existing->trashed()) {
                    $existing->restore();
                }

                $ids[] = $existing->id;

                continue;
            }

            $locale = Locales::guessFromText($name);

            $tag = Tag::query()->create();
            $tag->translations()->create([
                'locale' => $locale,
                'name' => $name,
                'slug' => Slug::unique($name, 'tag_translations', $locale, 'tag_id'),
            ]);
            $ids[] = $tag->id;
        }

        return $ids;
    }
}
