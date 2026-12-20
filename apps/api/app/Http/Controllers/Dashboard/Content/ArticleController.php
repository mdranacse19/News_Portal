<?php

namespace App\Http\Controllers\Dashboard\Content;

use App\Enums\ArticleStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\ArticleRequest;
use App\Models\Article;
use App\Models\ArticleNote;
use App\Models\ArticlePendingChange;
use App\Models\ArticleRevision;
use App\Models\ArticleTranslation;
use App\Models\Author;
use App\Models\Category;
use App\Models\MediaFile;
use App\Models\Tag;
use App\Models\User;
use App\Services\Content\ArticleService;
use App\Services\Content\EditorialWorkflow;
use App\Services\PublicApi\FrontendCache;
use App\Support\Locales;
use App\Support\PublicUrl;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class ArticleController extends Controller
{
    public function __construct(
        private readonly ArticleService $articles,
        private readonly EditorialWorkflow $workflow,
    ) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Article::class);

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::enum(ArticleStatus::class)],
            'category' => ['nullable', 'integer'],
            'author' => ['nullable', 'integer'],
            'flag' => ['nullable', Rule::in(['featured', 'breaking', 'pending'])],
            'mine' => ['nullable', 'boolean'],
            'trashed' => ['nullable', 'boolean'],
        ]);

        /** @var User $actor */
        $actor = $request->user();

        $articles = Article::query()
            ->with(['translations:id,article_id,locale,title,slug', 'category.translations', 'author.translations', 'featuredMedia'])
            ->when($filters['trashed'] ?? false, fn (Builder $query) => $query->onlyTrashed())
            ->when($filters['search'] ?? null, fn (Builder $query, string $term) => $query->searchTranslations($term, 'title'))
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($filters['category'] ?? null, fn (Builder $query, int|string $id) => $query->where('category_id', $id))
            ->when($filters['author'] ?? null, fn (Builder $query, int|string $id) => $query->where('author_id', $id))
            ->when(($filters['flag'] ?? null) === 'featured', fn (Builder $query) => $query->where('is_featured', true))
            ->when(($filters['flag'] ?? null) === 'breaking', fn (Builder $query) => $query->where('is_breaking', true))
            ->when(($filters['flag'] ?? null) === 'pending', fn (Builder $query) => $query->whereHas('pendingChange'))
            ->withExists('pendingChange')
            ->when($filters['mine'] ?? false, fn (Builder $query) => $query->where('created_by', $actor->id))
            ->latest('updated_at')
            ->latest('id')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Article $article): array => $this->listItem($article, $actor));

        return Inertia::render('dashboard/articles/Index', [
            'articles' => $articles,
            'filters' => [
                'search' => $filters['search'] ?? '',
                'status' => $filters['status'] ?? null,
                'category' => isset($filters['category']) ? (int) $filters['category'] : null,
                'author' => isset($filters['author']) ? (int) $filters['author'] : null,
                'flag' => $filters['flag'] ?? null,
                'mine' => (bool) ($filters['mine'] ?? false),
                'trashed' => (bool) ($filters['trashed'] ?? false),
            ],
            'statuses' => ArticleStatus::options(),
            'categories' => $this->categoryOptions(),
            'authors' => $this->authorOptions(),
            'can' => [
                'create' => $actor->can('create', Article::class),
                'publish' => $actor->can('publish', Article::class),
                'feature' => $actor->can('feature', Article::class),
                'delete' => $actor->can('article_delete'),
            ],
        ]);
    }

    public function create(Request $request): Response
    {
        Gate::authorize('create', Article::class);

        /** @var User $actor */
        $actor = $request->user();
        $ownAuthor = Author::query()->where('user_id', $actor->id)->value('id');

        return Inertia::render('dashboard/articles/Create', [
            ...$this->formOptions($actor, ArticleStatus::DRAFT),
            'defaults' => ['author_id' => $ownAuthor],
        ]);
    }

    public function store(ArticleRequest $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $article = $this->articles->save(
            new Article,
            $request->validated(),
            $request->translationsFor('article_translations', 'article_id', null, 'title'),
            $actor,
        );

        $this->workflow->saved($article, null, $actor, $request->validated('review_note'));
        $this->savedToast($article, null);

        return to_route('articles.edit', $article);
    }

    public function edit(Request $request, Article $article): Response
    {
        Gate::authorize('update', $article);

        /** @var User $actor */
        $actor = $request->user();
        $canPublish = $actor->can('publish', Article::class);
        $article->load(['translations', 'tags.translations', 'featuredMedia', 'videoMedia', 'creator:id,name']);
        $pending = $article->pendingChange()->with('user:id,name')->first();
        // Without publish rights you always continue the suggestion; editors opt in.
        $showProposed = $pending !== null && (! $canPublish || $request->boolean('proposed'));

        $revisions = $article->revisions()->with('user:id,name')->limit(15)->get()
            ->map(fn (ArticleRevision $revision): array => [
                'id' => $revision->id,
                'user' => $revision->user?->name,
                'created_at' => $revision->created_at?->toIso8601String(),
                'title' => data_get($revision->snapshot, 'translations.'.Locales::default().'.title')
                    ?? collect((array) data_get($revision->snapshot, 'translations', []))->pluck('title')->filter()->first(),
            ]);

        $notes = $article->notes()->with('user:id,name')->limit(50)->get()
            ->map(fn (ArticleNote $note): array => [
                'id' => $note->id,
                'kind' => $note->kind,
                'body' => $note->body,
                'user' => $note->user?->name,
                'created_at' => $note->created_at?->toIso8601String(),
            ]);

        $values = [
            'id' => $article->id,
            'status' => $article->status->value,
            'publish_at' => $article->publish_at?->toIso8601String(),
            'published_at' => $article->published_at?->toIso8601String(),
            'category_id' => $article->category_id,
            'author_id' => $article->author_id,
            'tags' => $article->tags->map(fn ($tag): array => TagController::option($tag))->values(),
            'is_featured' => $article->is_featured,
            'is_breaking' => $article->is_breaking,
            'featured_media_id' => $article->featured_media_id,
            'featured_media' => $article->featuredMedia?->toAdminArray(),
            'video_url' => $article->video_url,
            'video_media_id' => $article->video_media_id,
            'video_media' => $article->videoMedia?->toAdminArray(),
            'reading_time' => $article->reading_time,
            'view_count' => $article->view_count,
            'creator' => $article->creator?->name,
            'updated_at' => $article->updated_at?->toIso8601String(),
            'translations' => $article->translationsForForm(ArticleTranslation::FIELDS),
            'can_delete' => $actor->can('delete', $article),
        ];

        return Inertia::render('dashboard/articles/Edit', [
            ...$this->formOptions($actor, $article->status),
            'article' => $showProposed ? $this->withProposal($values, $pending) : $values,
            'revisions' => $revisions,
            'notes' => $notes,
            'pending' => $pending ? [
                'user' => $pending->user?->name,
                'mine' => $pending->user_id === $actor->id,
                'updated_at' => $pending->updated_at?->toIso8601String(),
                'showing' => $showProposed,
            ] : null,
        ]);
    }

    /**
     * The edit form values with a waiting suggestion laid over the live story.
     *
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private function withProposal(array $values, ArticlePendingChange $pending): array
    {
        $data = $pending->payload['data'];
        $media = fn (mixed $id): ?array => is_numeric($id) ? MediaFile::query()->find((int) $id)?->toAdminArray() : null;
        $tags = Tag::query()->with('translations')->whereKey((array) ($data['tag_ids'] ?? []))->get()
            ->map(fn (Tag $tag): array => TagController::option($tag))
            ->concat(array_map(fn (mixed $name): array => ['value' => null, 'label' => (string) $name, 'isNew' => true], (array) ($data['new_tags'] ?? [])))
            ->values();

        $translations = [];

        foreach (Locales::all() as $locale) {
            $row = (array) ($pending->payload['translations'][$locale] ?? []);

            foreach (ArticleTranslation::FIELDS as $field) {
                $translations[$locale][$field] = $row[$field] ?? null;
            }
        }

        return [
            ...$values,
            'category_id' => $data['category_id'] ?? $values['category_id'],
            'author_id' => $data['author_id'] ?? null,
            'tags' => $tags,
            'featured_media_id' => $data['featured_media_id'] ?? null,
            'featured_media' => $media($data['featured_media_id'] ?? null),
            'video_url' => $data['video_url'] ?? null,
            'video_media_id' => $data['video_media_id'] ?? null,
            'video_media' => $media($data['video_media_id'] ?? null),
            'translations' => $translations,
            'updated_at' => $pending->updated_at?->toIso8601String(),
        ];
    }

    public function update(ArticleRequest $request, Article $article): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $before = $article->status;
        $note = $request->validated('review_note');
        $translations = $request->translationsFor('article_translations', 'article_id', $article->id, 'title');

        if ($this->workflow->needsApproval($article, $actor)) {
            $this->workflow->propose($article, $request->validated(), $translations, $actor, $note);
            $this->toast('Sent to an editor for approval. Readers keep seeing the current version until your changes are approved.', 'info');

            return back();
        }

        $this->articles->save($article, $request->validated(), $translations, $actor);

        if ($request->boolean('apply_pending')) {
            $this->workflow->markApplied($article, $actor);
        }

        $this->workflow->saved($article, $before, $actor, $note);
        $this->savedToast($article, $before);

        return $request->boolean('apply_pending') ? to_route('articles.edit', $article) : back();
    }

    public function applyPending(Request $request, Article $article): RedirectResponse
    {
        Gate::authorize('update', $article);
        Gate::authorize('publish', Article::class);

        /** @var User $actor */
        $actor = $request->user();
        $this->workflow->apply($article, $actor);
        $this->savedToast($article, $article->status);

        return to_route('articles.edit', $article);
    }

    public function discardPending(Request $request, Article $article): RedirectResponse
    {
        Gate::authorize('update', $article);

        /** @var User $actor */
        $actor = $request->user();
        $data = $request->validate(['note' => ['nullable', 'string', 'max:2000']]);
        $own = $article->pendingChange()->value('user_id') === $actor->id;

        abort_unless($own || $actor->can('publish', Article::class), 403);

        $this->workflow->discard($article, $actor, $data['note'] ?? null);
        $this->toast($own ? 'Your suggested changes were withdrawn.' : 'Suggested changes discarded. The author has been told.');

        return to_route('articles.edit', $article);
    }

    public function storeNote(Request $request, Article $article): RedirectResponse
    {
        Gate::authorize('update', $article);

        /** @var User $actor */
        $actor = $request->user();
        $data = $request->validate(['body' => ['required', 'string', 'max:2000']]);

        $this->workflow->addNote($article, $actor, $data['body']);
        $this->toast('Note added. Everyone working on this story has been told.');

        return back();
    }

    /**
     * Tell the user what the save did, in newsroom terms, with a link to the
     * live story when there is one.
     */
    private function savedToast(Article $article, ?ArticleStatus $before): void
    {
        $article->refresh();
        $status = $article->status;
        $changed = $before !== $status;
        $soon = app(FrontendCache::class)->enabled() ? 'in a moment' : 'within a few minutes';

        $message = match (true) {
            $status === ArticleStatus::PUBLISHED && $changed => "Published. The story appears on the public site {$soon}.",
            $status === ArticleStatus::PUBLISHED => "Saved. The live story updates on the public site {$soon}.",
            $status === ArticleStatus::SCHEDULED => 'Scheduled. It goes live automatically at the time you set.',
            $status === ArticleStatus::REVIEW && $changed => 'Sent for review. An editor will check and publish it.',
            $status === ArticleStatus::REVIEW => 'Saved. The story is still waiting for review.',
            $status === ArticleStatus::ARCHIVED && $changed => 'Archived. The story is no longer shown on the public site.',
            $status === ArticleStatus::DRAFT && $before === ArticleStatus::PUBLISHED => 'Unpublished. The story is back in draft and hidden from the public site.',
            $before === null => 'Draft created. Nobody outside the newsroom can see it yet.',
            default => 'Draft saved.',
        };

        $action = null;

        if ($status === ArticleStatus::PUBLISHED) {
            $translation = $article->translation(Locales::default()) ?? $article->translations->first();
            $slug = $translation?->getAttribute('slug');

            if (is_string($slug) && $slug !== '') {
                $action = [
                    'label' => 'View story',
                    'url' => PublicUrl::absolute(PublicUrl::article((string) $translation->getAttribute('locale'), $slug)),
                ];
            }
        }

        $this->toast($message, 'success', $action);
    }

    public function destroy(Article $article): RedirectResponse
    {
        Gate::authorize('delete', $article);

        $article->delete();

        $this->toast('Article was moved to trash.');

        return to_route('articles.index');
    }

    public function restore(int $id): RedirectResponse
    {
        $article = Article::onlyTrashed()->findOrFail($id);
        Gate::authorize('restore', $article);

        $article->restore();

        $this->toast('Article was restored.');

        return back();
    }

    public function bulk(Request $request): RedirectResponse
    {
        Gate::authorize('viewAny', Article::class);

        $data = $request->validate([
            'action' => ['required', Rule::in(ArticleService::BULK_ACTIONS)],
            'ids' => ['required', 'array', 'min:1', 'max:100'],
            'ids.*' => ['integer'],
            'category_id' => [
                'nullable',
                'required_if:action,category',
                'integer',
                Rule::exists('categories', 'id')->whereNull('deleted_at'),
            ],
        ]);

        /** @var User $actor */
        $actor = $request->user();

        $result = $this->articles->bulk(
            $data['action'],
            array_values(array_map('intval', $data['ids'])),
            $actor,
            isset($data['category_id']) ? (int) $data['category_id'] : null,
        );

        $message = "{$result['done']} article(s) updated.";

        if ($result['skipped'] > 0) {
            $message .= " {$result['skipped']} skipped (not allowed or not applicable).";
        }

        $this->toast($message, $result['done'] === 0 ? 'warning' : 'success');

        return back();
    }

    /**
     * Open the unpublished article on the public site through its preview link.
     */
    public function preview(Request $request, Article $article): HttpResponse
    {
        Gate::authorize('update', $article);

        $locale = Locales::resolve($request->string('locale')->value());
        $url = config('news.frontend_url').PublicUrl::preview($locale, $article->ensurePreviewToken());

        return Inertia::location($url);
    }

    public function restoreRevision(Request $request, Article $article, ArticleRevision $revision): RedirectResponse
    {
        Gate::authorize('update', $article);
        abort_unless($revision->article_id === $article->id, 404);

        /** @var User $actor */
        $actor = $request->user();
        $this->articles->restoreRevision($article, $revision, $actor);

        $this->toast('Revision restored. The previous version was kept in history.');

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    private function listItem(Article $article, User $actor): array
    {
        $titles = [];

        foreach (Locales::all() as $locale) {
            $titles[$locale] = $article->translation($locale, false)?->getAttribute('title');
        }

        return [
            'id' => $article->id,
            'titles' => $titles,
            'title' => $article->translated('title'),
            'status' => $article->status->value,
            'category' => $article->category?->translated('name'),
            'author' => $article->author?->translated('name'),
            'thumb_url' => $article->featuredMedia?->variantUrl('thumb'),
            'is_featured' => $article->is_featured,
            'is_breaking' => $article->is_breaking,
            'publish_at' => $article->publish_at?->toIso8601String(),
            'published_at' => $article->published_at?->toIso8601String(),
            'updated_at' => $article->updated_at?->toIso8601String(),
            'has_pending' => (bool) $article->getAttribute('pending_change_exists'),
            'view_count' => $article->view_count,
            'deleted' => $article->trashed(),
            'can' => [
                'update' => $actor->can('update', $article),
                'delete' => $actor->can('delete', $article),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(User $actor, ArticleStatus $current): array
    {
        $canPublish = $actor->can('publish', Article::class);

        $statuses = array_values(array_filter(
            ArticleStatus::options(),
            function (array $option) use ($current, $canPublish): bool {
                $to = ArticleStatus::from($option['value']);

                return $current->canTransitionTo($to)
                    && ($canPublish || ! ArticleStatus::transitionNeedsPublishRight($current, $to));
            },
        ));

        return [
            'statuses' => $statuses,
            'categories' => $this->categoryOptions(),
            'authors' => $this->authorOptions(),
            'locales' => Locales::all(),
            'can' => [
                'publish' => $canPublish,
                'feature' => $actor->can('feature', Article::class),
                'breaking' => $actor->can('article_feature') || $actor->can('breaking_news_update'),
                'create_tags' => $actor->can('tag_create'),
                'upload_media' => $actor->can('media_upload'),
            ],
        ];
    }

    /**
     * @return list<array{value: int, label: string}>
     */
    private function categoryOptions(): array
    {
        return array_values(Category::query()->with('translations')->orderBy('sort_order')->orderBy('id')->get()
            ->map(fn (Category $category): array => [
                'value' => $category->id,
                'label' => (string) ($category->translated('name') ?? "#{$category->id}"),
            ])->all());
    }

    /**
     * @return list<array{value: int, label: string}>
     */
    private function authorOptions(): array
    {
        return array_values(Author::query()->with('translations')->where('is_active', true)->orderBy('id')->get()
            ->map(fn (Author $author): array => [
                'value' => $author->id,
                'label' => (string) ($author->translated('name') ?? "#{$author->id}"),
            ])->all());
    }
}
