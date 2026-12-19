<?php

namespace App\Http\Controllers\Dashboard;

use App\Enums\ArticleStatus;
use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        /** @var User $actor */
        $actor = $request->user();
        $canSeeArticles = $actor->can('article_access');

        $byStatus = $canSeeArticles
            ? Article::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status')
            : collect();

        return Inertia::render('Dashboard', [
            'stats' => [
                'users' => $actor->can('user_access') ? User::query()->count() : null,
                'articles' => $canSeeArticles ? [
                    'published_today' => Article::query()->published()->where('published_at', '>=', now()->startOfDay())->count(),
                    'published' => (int) ($byStatus[ArticleStatus::PUBLISHED->value] ?? 0),
                    'review' => (int) ($byStatus[ArticleStatus::REVIEW->value] ?? 0),
                    'scheduled' => (int) ($byStatus[ArticleStatus::SCHEDULED->value] ?? 0),
                    'draft' => (int) ($byStatus[ArticleStatus::DRAFT->value] ?? 0),
                    'breaking' => Article::query()->published()->where('is_breaking', true)->count(),
                ] : null,
            ],
            'recent' => $canSeeArticles
                ? Article::query()
                    ->with('translations:id,article_id,locale,title')
                    ->latest('updated_at')
                    ->limit(6)
                    ->get()
                    ->map(fn (Article $article): array => [
                        'id' => $article->id,
                        'title' => $article->translated('title'),
                        'status' => $article->status->value,
                        'status_label' => $article->status->label(),
                        'severity' => $article->status->severity(),
                        'updated_at' => $article->updated_at?->toIso8601String(),
                        'can_update' => $actor->can('update', $article),
                    ])
                : [],
        ]);
    }
}
