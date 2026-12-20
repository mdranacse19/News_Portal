<?php

namespace App\Http\Controllers\Dashboard;

use App\Enums\ArticleStatus;
use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\BreakingNews;
use App\Models\Category;
use App\Models\ContactMessage;
use App\Models\HomepageSection;
use App\Models\User;
use App\Services\Health\SystemStatus;
use App\Support\AppearanceSettings;
use App\Support\DefaultPages;
use App\Support\Locales;
use App\Support\SiteSettings;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request, SystemStatus $system): Response
    {
        /** @var User $actor */
        $actor = $request->user();
        $canSeeArticles = $actor->can('article_access');
        $canSeeContacts = $actor->can('contact_message_access');
        $canSeeBreaking = $actor->can('breaking_news_access');

        $byStatus = $canSeeArticles
            ? Article::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status')
            : collect();

        $breakingArticlesCount = $canSeeArticles
            ? Article::query()->published()->where('is_breaking', true)->count()
            : 0;

        $liveManagedAlertsCount = ($canSeeArticles || $canSeeBreaking)
            ? BreakingNews::query()->live()->whereNull('article_id')->count()
            : 0;

        $publishedTotal = (int) ($byStatus[ArticleStatus::PUBLISHED->value] ?? 0);

        return Inertia::render('Dashboard', [
            'systemAlerts' => $system->alertsFor($actor),
            'setup' => $this->setupChecklist($actor),
            'stats' => [
                'users' => $actor->can('user_access') ? User::query()->count() : null,
                'categories' => $actor->can('category_access') ? Category::query()->active()->count() : null,
                'unread_messages' => $canSeeContacts ? ContactMessage::query()->where('status', 'new')->count() : null,
                'articles' => $canSeeArticles ? [
                    'published_today' => Article::query()->published()->where('published_at', '>=', now()->startOfDay())->count(),
                    'published' => $publishedTotal,
                    'review' => (int) ($byStatus[ArticleStatus::REVIEW->value] ?? 0),
                    'scheduled' => (int) ($byStatus[ArticleStatus::SCHEDULED->value] ?? 0),
                    'draft' => (int) ($byStatus[ArticleStatus::DRAFT->value] ?? 0),
                    'breaking' => $breakingArticlesCount + $liveManagedAlertsCount,
                    'views_total' => (int) Article::query()->published()->sum('view_count'),
                    'bilingual_parity' => $this->bilingualParity($publishedTotal),
                ] : null,
            ],
            'velocity' => $canSeeArticles ? $this->publishingVelocity() : [],
            'topStories' => $canSeeArticles ? $this->topStories($actor) : [],
            'workflowQueue' => $canSeeArticles ? $this->workflowQueue($actor) : [],
            'breakingDesk' => [
                'enabled' => (bool) (AppearanceSettings::group('breaking')['enabled'] ?? true),
                'can_manage' => $actor->can('breaking_news_update'),
                'items' => ($canSeeArticles || $canSeeBreaking) ? $this->liveBreakingPreview() : [],
            ],
            'recent' => $canSeeArticles
                ? Article::query()
                    ->with(['translations:id,article_id,locale,title', 'category.translations'])
                    ->latest('updated_at')
                    ->limit(6)
                    ->get()
                    ->map(fn (Article $article): array => [
                        'id' => $article->id,
                        'title' => $article->translated('title'),
                        'category' => $article->category?->translated('name'),
                        'locales' => $article->availableLocales(),
                        'view_count' => $article->view_count,
                        'status' => $article->status->value,
                        'status_label' => $article->status->label(),
                        'severity' => $article->status->severity(),
                        'updated_at' => $article->updated_at?->toIso8601String(),
                        'can_update' => $actor->can('update', $article),
                    ])
                : [],
        ]);
    }

    /**
     * First-run steps for whoever sets the site up. Each step is only listed
     * when the actor can open the page that completes it.
     *
     * @return list<array{key: string, label: string, hint: string, done: bool, href: string}>
     */
    private function setupChecklist(User $actor): array
    {
        if (! $actor->can('setting_update') && ! $actor->can('appearance_update')) {
            return [];
        }

        $locale = Locales::default();
        $theme = AppearanceSettings::group('theme');

        $steps = [
            ['appearance_update', 'brand', 'Give the site its name and logo', 'Appearance Studio → Brand and colours.', 'appearance.index',
                fn () => AppearanceSettings::siteName($locale) !== null && filled($theme['logo_light_id'] ?? null)],
            ['setting_update', 'contact', 'Add a contact email', 'Shown on the Contact page so readers can reach you.', 'site-settings.index',
                fn () => filled(SiteSettings::group('general')['contact_email'] ?? null)],
            ['category_create', 'categories', 'Create your categories', 'Sections such as National, Sport or Business.', 'categories.index',
                fn () => Category::query()->active()->exists()],
            ['article_create', 'story', 'Publish your first story', 'Write it, then press Publish (or send it for review).', 'articles.create',
                fn () => Article::query()->published()->exists()],
            ['homepage_section_update', 'homepage', 'Arrange the homepage', 'Choose which story blocks appear and in what order.', 'homepage.index',
                fn () => HomepageSection::query()->where('is_active', true)->exists()],
            ['page_update', 'pages', 'Replace the starter About, Privacy and Terms text', 'Site Pages. AdSense reviewers read these pages.', 'pages.index',
                fn () => ! DefaultPages::placeholdersRemain()],
            ['user_create', 'team', 'Invite your team', 'Add editors and reporters; they get an email to set a password.', 'users.create',
                fn () => User::query()->count() > 1],
        ];

        $list = [];

        foreach ($steps as [$permission, $key, $label, $hint, $route, $done]) {
            if ($actor->can($permission)) {
                $list[] = ['key' => $key, 'label' => $label, 'hint' => $hint, 'done' => (bool) $done(), 'href' => route($route, absolute: false)];
            }
        }

        return $list;
    }

    private function bilingualParity(int $publishedTotal): int
    {
        if ($publishedTotal === 0) {
            return 100;
        }

        $localeCount = count(Locales::all());

        if ($localeCount <= 1) {
            return 100;
        }

        $fullyTranslated = Article::query()
            ->published()
            ->has('translations', '>=', $localeCount)
            ->count();

        return (int) round(($fullyTranslated / $publishedTotal) * 100);
    }

    /**
     * 7-day daily published story count & views summary.
     *
     * @return list<array{date: string, label: string, published: int, views: int}>
     */
    private function publishingVelocity(): array
    {
        $start = now()->subDays(6)->startOfDay();

        $rows = Article::query()
            ->published()
            ->where('published_at', '>=', $start)
            ->get(['published_at', 'view_count']);

        $grouped = $rows->groupBy(fn (Article $article): string => (string) $article->published_at?->toDateString());
        $days = [];

        for ($offset = 6; $offset >= 0; $offset--) {
            $day = now()->subDays($offset);
            $key = $day->toDateString();
            $bucket = $grouped->get($key, collect());

            $days[] = [
                'date' => $key,
                'label' => $day->format('D'),
                'published' => $bucket->count(),
                'views' => (int) $bucket->sum('view_count'),
            ];
        }

        return $days;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function topStories(User $actor): array
    {
        return array_values(Article::query()
            ->published()
            ->with(['translations:id,article_id,locale,title', 'category.translations'])
            ->orderByDesc('view_count')
            ->orderByDesc('published_at')
            ->limit(5)
            ->get()
            ->map(fn (Article $article): array => [
                'id' => $article->id,
                'title' => $article->translated('title'),
                'category' => $article->category?->translated('name'),
                'view_count' => $article->view_count,
                'can_update' => $actor->can('update', $article),
            ])
            ->all());
    }

    /**
     * Stories awaiting editorial review or scheduled for upcoming release.
     *
     * @return list<array<string, mixed>>
     */
    private function workflowQueue(User $actor): array
    {
        return array_values(Article::query()
            ->whereIn('status', [ArticleStatus::REVIEW, ArticleStatus::SCHEDULED])
            ->with(['translations:id,article_id,locale,title', 'category.translations', 'author.translations'])
            ->orderByRaw('CASE WHEN status = ? THEN 0 ELSE 1 END', [ArticleStatus::REVIEW->value])
            ->orderBy('publish_at')
            ->latest('updated_at')
            ->limit(5)
            ->get()
            ->map(fn (Article $article): array => [
                'id' => $article->id,
                'title' => $article->translated('title'),
                'category' => $article->category?->translated('name'),
                'author' => $article->author?->translated('name'),
                'locales' => $article->availableLocales(),
                'status' => $article->status->value,
                'status_label' => $article->status->label(),
                'severity' => $article->status->severity(),
                'publish_at' => $article->publish_at?->toIso8601String(),
                'can_update' => $actor->can('update', $article),
            ])
            ->all());
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function liveBreakingPreview(): array
    {
        $managed = array_values(BreakingNews::query()
            ->live()
            ->with(['translations', 'article.translations'])
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->limit(4)
            ->get()
            ->map(fn (BreakingNews $item): array => [
                'id' => $item->id,
                'title' => (string) ($item->translated('headline') ?: $item->article?->translated('title') ?: 'Untitled alert'),
                'severity' => $item->severity,
                'is_standalone' => $item->article_id === null,
                'expires_at' => $item->expires_at?->toIso8601String(),
            ])
            ->all());

        if ($managed !== []) {
            return $managed;
        }

        return array_values(Article::query()
            ->published()
            ->where('is_breaking', true)
            ->with('translations:id,article_id,locale,title')
            ->latest('published_at')
            ->limit(4)
            ->get()
            ->map(fn (Article $article): array => [
                'id' => $article->id,
                'title' => (string) ($article->translated('title') ?? 'Untitled'),
                'severity' => 'breaking',
                'is_standalone' => false,
                'expires_at' => null,
            ])
            ->all());
    }
}
