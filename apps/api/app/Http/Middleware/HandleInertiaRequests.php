<?php

namespace App\Http\Middleware;

use App\Enums\ArticleStatus;
use App\Models\Article;
use App\Models\BreakingNews;
use App\Models\ContactMessage;
use App\Models\User;
use App\Services\Ai\AiSettings;
use App\Services\Ai\WritingAssistant;
use App\Services\Developer\ImpersonationService;
use App\Services\RoleService;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * @var string
     */
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();
        $user = $user instanceof User ? $user : null;

        $roles = $user ? $user->getRoleNames()->values()->all() : [];

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $user,
                'roles' => $roles,
                'permissions' => $user ? $user->permissionNames() : [],
                'isDeveloper' => in_array(RoleService::DEVELOPER, $roles, true),
                'impersonation' => $user ? app(ImpersonationService::class)->sharedPayload() : null,
            ],
            'content' => [
                'locales' => config('news.locales'),
                'defaultLocale' => config('news.default_locale'),
                'localeNames' => config('news.locale_names'),
                'frontendUrl' => config('news.frontend_url'),
            ],
            'ai' => fn (): array => [
                'enabled' => $user?->can('ai_assistant_access') === true && app(WritingAssistant::class)->enabled(),
                'canDraft' => $user?->can('ai_assistant_draft') === true && AiSettings::toolEnabled('draft'),
                'tools' => AiSettings::tools(),
            ],
            'navCounts' => fn (): array => $this->navCounts($user),
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }

    /**
     * @return array{review: int, breaking: int, unreadMessages: int}
     */
    private function navCounts(?User $user): array
    {
        if ($user === null) {
            return ['review' => 0, 'breaking' => 0, 'unreadMessages' => 0];
        }

        $review = $user->can('article_access')
            ? Article::query()->where('status', ArticleStatus::REVIEW)->count()
            : 0;

        $breaking = ($user->can('breaking_news_access') || $user->can('article_access'))
            ? (BreakingNews::query()->live()->whereNull('article_id')->count()
                + Article::query()->published()->where('is_breaking', true)->count())
            : 0;

        $unreadMessages = $user->can('contact_message_access')
            ? ContactMessage::query()->where('status', 'new')->count()
            : 0;

        return [
            'review' => $review,
            'breaking' => $breaking,
            'unreadMessages' => $unreadMessages,
        ];
    }
}
