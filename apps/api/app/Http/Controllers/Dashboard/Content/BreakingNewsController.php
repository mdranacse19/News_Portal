<?php

namespace App\Http\Controllers\Dashboard\Content;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\BreakingNews;
use App\Models\BreakingNewsTranslation;
use App\Models\User;
use App\Support\AppearanceSettings;
use App\Support\InterfaceCatalog;
use App\Support\Locales;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Newsroom Breaking Desk: standalone flash headlines + article-linked breaking
 * ticker items with priority levels, drag ordering and automatic expiration.
 */
class BreakingNewsController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('breaking_news_access');

        /** @var User $actor */
        $actor = $request->user();

        $this->seedUnmanagedBreakingArticles($actor);

        $items = BreakingNews::query()
            ->with(['translations', 'article.translations'])
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->get()
            ->map(fn (BreakingNews $item): array => [
                'id' => $item->id,
                'article_id' => $item->article_id,
                'article_title' => $item->article?->translated('title'),
                'article_published' => $item->article?->isPublished() ?? false,
                'headlines' => $item->translationsForForm(BreakingNewsTranslation::FIELDS),
                'display_title' => (string) ($item->translated('headline') ?: $item->article?->translated('title') ?: 'Untitled alert'),
                'severity' => $item->severity,
                'external_url' => $item->external_url,
                'open_in_new_tab' => $item->open_in_new_tab,
                'is_active' => $item->is_active,
                'is_live' => $item->isLive(),
                'is_expired' => $item->isExpired(),
                'starts_at' => $item->starts_at?->toIso8601String(),
                'expires_at' => $item->expires_at?->toIso8601String(),
                'updated_at' => $item->updated_at?->toIso8601String(),
            ]);

        $linkedIds = $items->pluck('article_id')->filter()->values()->all();

        $availableArticles = Article::query()
            ->published()
            ->when($linkedIds !== [], fn ($query) => $query->whereKeyNot($linkedIds))
            ->with('translations:id,article_id,locale,title')
            ->latest('published_at')
            ->limit(60)
            ->get()
            ->map(fn (Article $article): array => [
                'value' => $article->id,
                'label' => (string) ($article->translated('title') ?? "Article #{$article->id}"),
                'titles' => collect(Locales::all())
                    ->mapWithKeys(fn (string $locale) => [$locale => $article->translation($locale, false)?->title])
                    ->all(),
            ])
            ->values();

        return Inertia::render('dashboard/breaking/Index', [
            'items' => $items,
            'articles' => $availableArticles,
            'severities' => [
                ['value' => 'urgent', 'label' => 'Urgent Flash'],
                ['value' => 'breaking', 'label' => 'Breaking'],
                ['value' => 'developing', 'label' => 'Developing'],
                ['value' => 'live', 'label' => 'Live Coverage'],
            ],
            'tickerSettings' => AppearanceSettings::group('breaking'),
            'previewText' => app(InterfaceCatalog::class)->previewText(),
            'can' => [
                'create' => $actor->can('breaking_news_create'),
                'update' => $actor->can('breaking_news_update'),
                'delete' => $actor->can('breaking_news_delete'),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('breaking_news_create');

        /** @var User $actor */
        $actor = $request->user();
        [$attributes, $translations] = $this->validated($request);

        DB::transaction(function () use ($attributes, $translations, $actor): void {
            $item = BreakingNews::query()->create([
                ...$attributes,
                'sort_order' => (int) BreakingNews::query()->min('sort_order') - 1,
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
            ]);

            $item->syncTranslations($translations, 'headline');

            if ($item->article_id !== null) {
                Article::query()->whereKey($item->article_id)->update(['is_breaking' => $item->is_active]);
            }
        });

        $this->toast('Breaking news alert was published.');

        return back();
    }

    public function update(Request $request, BreakingNews $breakingNews): RedirectResponse
    {
        Gate::authorize('breaking_news_update');

        /** @var User $actor */
        $actor = $request->user();
        [$attributes, $translations] = $this->validated($request, $breakingNews);
        $previousArticleId = $breakingNews->article_id;

        DB::transaction(function () use ($breakingNews, $attributes, $translations, $actor, $previousArticleId): void {
            $breakingNews->update([
                ...$attributes,
                'updated_by' => $actor->id,
            ]);

            $breakingNews->syncTranslations($translations, 'headline');

            if ($previousArticleId !== null && $previousArticleId !== $breakingNews->article_id) {
                Article::query()->whereKey($previousArticleId)->update(['is_breaking' => false]);
            }

            if ($breakingNews->article_id !== null) {
                Article::query()->whereKey($breakingNews->article_id)->update(['is_breaking' => $breakingNews->is_active && ! $breakingNews->isExpired()]);
            }
        });

        $this->toast('Breaking alert was updated.');

        return back();
    }

    public function toggle(Request $request, BreakingNews $breakingNews): RedirectResponse
    {
        Gate::authorize('breaking_news_update');

        /** @var User $actor */
        $actor = $request->user();
        $nextActive = ! $breakingNews->is_active;

        $updates = [
            'is_active' => $nextActive,
            'updated_by' => $actor->id,
        ];

        if ($nextActive && $breakingNews->isExpired()) {
            $updates['starts_at'] = now();
            $updates['expires_at'] = now()->addHours(6);
        }

        $breakingNews->update($updates);

        if ($breakingNews->article_id !== null) {
            Article::query()->whereKey($breakingNews->article_id)->update(['is_breaking' => $nextActive]);
        }

        $this->toast($nextActive ? 'Alert is now live on the ticker.' : 'Alert was paused.');

        return back();
    }

    public function reorder(Request $request): RedirectResponse
    {
        Gate::authorize('breaking_news_update');

        $ids = $request->validate([
            'ids' => ['required', 'array', 'max:100'],
            'ids.*' => ['integer', 'distinct', Rule::exists('breaking_news', 'id')],
        ])['ids'];

        DB::transaction(function () use ($ids): void {
            foreach (array_values($ids) as $position => $id) {
                BreakingNews::query()->whereKey($id)->first()?->update(['sort_order' => $position]);
            }
        });

        return back();
    }

    public function destroy(BreakingNews $breakingNews): RedirectResponse
    {
        Gate::authorize('breaking_news_delete');

        $articleId = $breakingNews->article_id;
        $breakingNews->delete();

        if ($articleId !== null) {
            Article::query()->whereKey($articleId)->update(['is_breaking' => false]);
        }

        $this->toast('Breaking alert was removed.');

        return back();
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        Gate::authorize('breaking_news_update');

        $validated = $request->validate(AppearanceSettings::rules('breaking'));
        AppearanceSettings::save('breaking', $validated);

        $this->toast('Ticker configuration was saved.');

        return back();
    }

    /**
     * Ensure articles previously flagged with `is_breaking = true` show up in the Breaking Desk queue.
     */
    private function seedUnmanagedBreakingArticles(User $actor): void
    {
        $managedIds = BreakingNews::query()->whereNotNull('article_id')->pluck('article_id')->all();

        $unmanaged = Article::query()
            ->published()
            ->where('is_breaking', true)
            ->when($managedIds !== [], fn ($query) => $query->whereKeyNot($managedIds))
            ->with('translations:id,article_id,locale,title')
            ->get();

        foreach ($unmanaged as $index => $article) {
            $row = BreakingNews::query()->create([
                'article_id' => $article->id,
                'severity' => 'breaking',
                'is_active' => true,
                'sort_order' => $index,
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
            ]);

            $translations = [];

            foreach (Locales::all() as $locale) {
                $title = $article->translation($locale, false)?->title;

                if (filled($title)) {
                    $translations[$locale] = ['headline' => mb_substr((string) $title, 0, 240)];
                }
            }

            $row->syncTranslations($translations, 'headline');
        }
    }

    /**
     * @return array{0: array<string, mixed>, 1: array<string, array{headline: string|null}>}
     */
    private function validated(Request $request, ?BreakingNews $existing = null): array
    {
        $ignoreId = $existing?->id;

        $rules = [
            'article_id' => [
                'nullable',
                'integer',
                Rule::exists('articles', 'id'),
                Rule::unique('breaking_news', 'article_id')->ignore($ignoreId),
            ],
            'severity' => ['required', Rule::in(BreakingNews::SEVERITIES)],
            'external_url' => ['nullable', 'string', 'max:500', 'regex:/^(\/|https:\/\/)/'],
            'open_in_new_tab' => ['boolean'],
            'is_active' => ['boolean'],
            // -1 keeps the current expiry when editing an alert.
            'ttl_hours' => ['nullable', 'integer', 'min:-1', 'max:168'],
            'expires_at' => ['nullable', 'date'],
            'headlines' => ['nullable', 'array'],
        ];

        foreach (Locales::all() as $locale) {
            $rules["headlines.{$locale}.headline"] = ['nullable', 'string', 'max:240'];
        }

        $data = $request->validate($rules);
        $articleId = isset($data['article_id']) && $data['article_id'] !== '' ? (int) $data['article_id'] : null;

        $translations = [];
        $hasHeadline = false;

        foreach (Locales::all() as $locale) {
            $raw = trim(strip_tags((string) ($data['headlines'][$locale]['headline'] ?? '')));
            $translations[$locale] = ['headline' => $raw !== '' ? $raw : null];

            if ($raw !== '') {
                $hasHeadline = true;
            }
        }

        if ($articleId === null && ! $hasHeadline) {
            throw ValidationException::withMessages([
                'headlines.'.Locales::default().'.headline' => 'Provide a headline in at least one language or link a published article.',
            ]);
        }

        $expiresAt = null;
        $ttl = isset($data['ttl_hours']) ? (int) $data['ttl_hours'] : null;

        if (! empty($data['expires_at'])) {
            $expiresAt = Date::parse((string) $data['expires_at']);
        } elseif ($ttl === -1 && $existing !== null) {
            $expiresAt = $existing->expires_at;
        } elseif ($ttl !== null && $ttl > 0) {
            $expiresAt = now()->addHours($ttl);
        }

        return [
            [
                'article_id' => $articleId,
                'severity' => (string) $data['severity'],
                'external_url' => $articleId === null ? ($data['external_url'] ?? null) : null,
                'open_in_new_tab' => $articleId === null && $request->boolean('open_in_new_tab'),
                'is_active' => $request->boolean('is_active', true),
                'starts_at' => $existing->starts_at ?? now(),
                'expires_at' => $expiresAt,
            ],
            $translations,
        ];
    }
}
