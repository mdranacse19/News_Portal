<?php

use App\Http\Controllers\Dashboard\ActivityLogController;
use App\Http\Controllers\Dashboard\Appearance\AppearanceController;
use App\Http\Controllers\Dashboard\Content\AiAssistantController;
use App\Http\Controllers\Dashboard\Content\ArticleController;
use App\Http\Controllers\Dashboard\Content\AuthorController;
use App\Http\Controllers\Dashboard\Content\BreakingNewsController;
use App\Http\Controllers\Dashboard\Content\CategoryController;
use App\Http\Controllers\Dashboard\Content\GalleryController;
use App\Http\Controllers\Dashboard\Content\HomepageSectionController;
use App\Http\Controllers\Dashboard\Content\MediaController;
use App\Http\Controllers\Dashboard\Content\PageController;
use App\Http\Controllers\Dashboard\Content\TagController;
use App\Http\Controllers\Dashboard\DashboardController;
use App\Http\Controllers\Dashboard\Developer\DeveloperConsoleController;
use App\Http\Controllers\Dashboard\Developer\DeveloperDatabaseController;
use App\Http\Controllers\Dashboard\Developer\DeveloperLogController;
use App\Http\Controllers\Dashboard\Developer\ImpersonationController;
use App\Http\Controllers\Dashboard\Engagement\ContactMessageController;
use App\Http\Controllers\Dashboard\Monetization\AdvertisementController;
use App\Http\Controllers\Dashboard\Monetization\BannerController;
use App\Http\Controllers\Dashboard\NotificationController;
use App\Http\Controllers\Dashboard\PublicCacheController;
use App\Http\Controllers\Dashboard\Settings\AiAssistantSettingsController;
use App\Http\Controllers\Dashboard\Settings\InterfaceTextController;
use App\Http\Controllers\Dashboard\Settings\LanguageController;
use App\Http\Controllers\Dashboard\Settings\SiteSettingsController;
use App\Http\Controllers\Dashboard\User\RoleController;
use App\Http\Controllers\Dashboard\User\UserController;
use App\Support\AppearanceSettings;
use Illuminate\Support\Facades\Route;

// Return from a switched account. Only `auth`: the switched-in user may be unverified.
Route::post('dashboard/impersonation/leave', [ImpersonationController::class, 'leave'])
    ->middleware('auth')
    ->name('impersonation.leave');

Route::prefix('dashboard')->middleware(['auth', 'verified', 'active', 'second-factor'])->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');

    Route::post('public-cache/clear', PublicCacheController::class)
        ->middleware(['can:article_publish', 'throttle:6,1'])
        ->name('public-cache.clear');

    Route::get('activity', ActivityLogController::class)
        ->middleware('can:activity_log_access')
        ->name('activity.index');

    Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::post('notifications/{id}/open', [NotificationController::class, 'open'])->name('notifications.open');

    // Developer Console (Developer role only, 404 for everyone else).
    Route::prefix('developer')
        ->name('developer.')
        ->middleware(['developer', 'throttle:120,1'])
        ->group(function () {
            Route::post('impersonate/{user}', [ImpersonationController::class, 'start'])
                ->whereNumber('user')
                ->name('impersonate');

            Route::middleware('password.confirm')->group(function () {
                Route::get('/', [DeveloperConsoleController::class, 'index'])->name('index');
                Route::get('overview', [DeveloperConsoleController::class, 'overview'])->name('overview');
                Route::post('sql', [DeveloperConsoleController::class, 'sql'])->name('sql');
                Route::get('schema', [DeveloperConsoleController::class, 'schema'])->name('schema');
                Route::post('artisan', [DeveloperConsoleController::class, 'artisan'])->name('artisan');
                Route::get('activity', [DeveloperConsoleController::class, 'activity'])->name('activity');
                Route::post('maintenance', [DeveloperConsoleController::class, 'maintenance'])->name('maintenance');
                Route::post('cache/clear', [DeveloperConsoleController::class, 'clearCaches'])->name('cache.clear');

                Route::get('database/dumps', [DeveloperDatabaseController::class, 'dumps'])->name('dumps.index');
                Route::post('database/dumps', [DeveloperDatabaseController::class, 'uploadDump'])->name('dumps.store');
                Route::post('database/dumps/{file}/import', [DeveloperDatabaseController::class, 'importDump'])->name('dumps.import');
                Route::delete('database/dumps/{file}', [DeveloperDatabaseController::class, 'deleteDump'])->name('dumps.destroy');

                Route::get('backups', [DeveloperDatabaseController::class, 'backups'])->name('backups.index');
                Route::post('backups', [DeveloperDatabaseController::class, 'createBackup'])->name('backups.store');
                Route::get('backups/{file}/download', [DeveloperDatabaseController::class, 'downloadBackup'])->name('backups.download');
                Route::post('backups/{file}/restore', [DeveloperDatabaseController::class, 'restoreBackup'])->name('backups.restore');
                Route::delete('backups/{file}', [DeveloperDatabaseController::class, 'deleteBackup'])->name('backups.destroy');

                Route::get('logs', [DeveloperLogController::class, 'index'])->name('logs.index');
                Route::get('logs/{file}', [DeveloperLogController::class, 'show'])->name('logs.show');
                Route::get('logs/{file}/download', [DeveloperLogController::class, 'download'])->name('logs.download');
                Route::delete('logs/{file}', [DeveloperLogController::class, 'clear'])->name('logs.clear');
            });
        });

    // Newsroom
    Route::middleware('can:article_access')->group(function () {
        Route::post('articles/bulk', [ArticleController::class, 'bulk'])->name('articles.bulk');
        Route::post('articles/{id}/restore', [ArticleController::class, 'restore'])->whereNumber('id')->name('articles.restore');
        Route::get('articles/{article}/preview', [ArticleController::class, 'preview'])->name('articles.preview');
        Route::post('articles/{article}/revisions/{revision}/restore', [ArticleController::class, 'restoreRevision'])
            ->name('articles.revisions.restore');
        Route::post('articles/{article}/pending/apply', [ArticleController::class, 'applyPending'])->name('articles.pending.apply');
        Route::delete('articles/{article}/pending', [ArticleController::class, 'discardPending'])->name('articles.pending.discard');
        Route::post('articles/{article}/notes', [ArticleController::class, 'storeNote'])
            ->middleware('throttle:30,1')->name('articles.notes.store');
        Route::resource('articles', ArticleController::class)->except(['show']);
    });

    Route::middleware(['can:ai_assistant_access', 'throttle:ai-assistant'])->prefix('ai')->name('ai.')->group(function () {
        Route::post('headlines', [AiAssistantController::class, 'headlines'])->name('headlines');
        Route::post('summary', [AiAssistantController::class, 'summary'])->name('summary');
        Route::post('seo', [AiAssistantController::class, 'seo'])->name('seo');
        Route::post('tags', [AiAssistantController::class, 'tags'])->name('tags');
        Route::post('translate', [AiAssistantController::class, 'translate'])->name('translate');
        Route::post('rewrite', [AiAssistantController::class, 'rewrite'])->name('rewrite');
        Route::post('draft', [AiAssistantController::class, 'draft'])->middleware('can:ai_assistant_draft')->name('draft');
    });

    // AI Assistant settings: provider, keys, limits, tool switches.
    Route::middleware('can:ai_assistant_manage')->prefix('ai-assistant')->name('ai-assistant.')->group(function () {
        Route::get('/', [AiAssistantSettingsController::class, 'index'])->name('index');
        Route::put('/', [AiAssistantSettingsController::class, 'update'])->name('update');
        Route::delete('/', [AiAssistantSettingsController::class, 'reset'])->name('reset');
        Route::post('test', [AiAssistantSettingsController::class, 'test'])->middleware('throttle:6,1')->name('test');
        Route::put('keys/{provider}', [AiAssistantSettingsController::class, 'saveKey'])->middleware('throttle:10,1')->name('keys.update');
        Route::delete('keys/{provider}', [AiAssistantSettingsController::class, 'removeKey'])->middleware('throttle:10,1')->name('keys.destroy');
    });

    Route::middleware('can:category_access')->group(function () {
        Route::post('categories/{id}/restore', [CategoryController::class, 'restore'])->whereNumber('id')->name('categories.restore');
        Route::resource('categories', CategoryController::class)->except(['show']);
    });

    Route::middleware('can:tag_access')->group(function () {
        Route::get('tags/search', [TagController::class, 'search'])->name('tags.search');
        Route::post('tags/{id}/restore', [TagController::class, 'restore'])->whereNumber('id')->name('tags.restore');
        Route::resource('tags', TagController::class)->only(['index', 'store', 'update', 'destroy']);
    });

    Route::middleware('can:author_access')->group(function () {
        Route::post('authors/{id}/restore', [AuthorController::class, 'restore'])->whereNumber('id')->name('authors.restore');
        Route::resource('authors', AuthorController::class)->except(['show']);
    });

    Route::middleware('can:page_access')->group(function () {
        Route::resource('pages', PageController::class)->except(['show']);
    });

    Route::middleware('can:media_access')->group(function () {
        Route::get('media/browse', [MediaController::class, 'browse'])->name('media.browse');
        Route::get('media/{medium}/usage', [MediaController::class, 'usage'])->name('media.usage');
        Route::post('media/{id}/restore', [MediaController::class, 'restore'])->whereNumber('id')->name('media.restore');
        Route::delete('media/{id}/force', [MediaController::class, 'forceDestroy'])->whereNumber('id')->name('media.force-destroy');
        Route::resource('media', MediaController::class)->only(['index', 'store', 'update', 'destroy']);
    });

    Route::post('galleries/{id}/restore', [GalleryController::class, 'restore'])->whereNumber('id')->name('galleries.restore');
    Route::resource('galleries', GalleryController::class)->except(['show']);

    Route::middleware('can:homepage_section_access')->group(function () {
        Route::get('homepage', [HomepageSectionController::class, 'index'])->name('homepage.index');
        Route::post('homepage/sections', [HomepageSectionController::class, 'store'])->name('homepage.sections.store');
        Route::post('homepage/sections/reorder', [HomepageSectionController::class, 'reorder'])->name('homepage.sections.reorder');
        Route::put('homepage/sections/{section}', [HomepageSectionController::class, 'update'])->name('homepage.sections.update');
        Route::delete('homepage/sections/{section}', [HomepageSectionController::class, 'destroy'])->name('homepage.sections.destroy');
    });

    Route::middleware('can:breaking_news_access')->prefix('breaking-news')->name('breaking-news.')->group(function () {
        Route::get('/', [BreakingNewsController::class, 'index'])->name('index');
        Route::post('/', [BreakingNewsController::class, 'store'])->name('store');
        Route::post('reorder', [BreakingNewsController::class, 'reorder'])->name('reorder');
        Route::put('settings', [BreakingNewsController::class, 'updateSettings'])->name('settings');
        Route::post('{breakingNews}/toggle', [BreakingNewsController::class, 'toggle'])->name('toggle');
        Route::put('{breakingNews}', [BreakingNewsController::class, 'update'])->name('update');
        Route::delete('{breakingNews}', [BreakingNewsController::class, 'destroy'])->name('destroy');
    });

    Route::middleware('can:appearance_access')->prefix('appearance')->name('appearance.')->group(function () {
        Route::get('/', [AppearanceController::class, 'index'])->name('index');
        Route::put('{group}', [AppearanceController::class, 'update'])
            ->whereIn('group', AppearanceSettings::GROUPS)
            ->name('update');
    });

    // Monetization
    Route::middleware('can:banner_access')->group(function () {
        Route::post('banners/{banner}/toggle', [BannerController::class, 'toggle'])->name('banners.toggle');
        Route::resource('banners', BannerController::class)->except(['show']);
    });

    Route::middleware('can:advertisement_access')->group(function () {
        Route::post('advertisements/{advertisement}/toggle', [AdvertisementController::class, 'toggle'])->name('advertisements.toggle');
        Route::resource('advertisements', AdvertisementController::class)->except(['show']);
    });

    // Engagement
    Route::middleware('can:contact_message_access')->group(function () {
        Route::resource('contact-messages', ContactMessageController::class)
            ->only(['index', 'show', 'update', 'destroy'])
            ->parameters(['contact-messages' => 'contactMessage']);
    });

    Route::get('site-settings', [SiteSettingsController::class, 'index'])->name('site-settings.index');
    Route::put('site-settings/{group}', [SiteSettingsController::class, 'update'])
        ->whereIn('group', ['general', 'social', 'analytics', 'adsense', 'seo'])
        ->name('site-settings.update');

    Route::middleware('can:language_access')->prefix('languages')->name('languages.')->group(function () {
        Route::get('/', [LanguageController::class, 'index'])->name('index');
        Route::post('/', [LanguageController::class, 'store'])->name('store');
        Route::post('reorder', [LanguageController::class, 'reorder'])->name('reorder');
        Route::post('rebuild', [LanguageController::class, 'rebuild'])->name('rebuild');
        Route::get('interface', [InterfaceTextController::class, 'index'])->name('interface.index');
        Route::put('interface', [InterfaceTextController::class, 'update'])->name('interface.update');
        Route::post('{language}/default', [LanguageController::class, 'makeDefault'])->name('default');
        Route::put('{language}', [LanguageController::class, 'update'])->name('update');
        Route::delete('{language}', [LanguageController::class, 'destroy'])->name('destroy');
    });

    Route::middleware('can:role_access')->group(function () {
        Route::resource('roles', RoleController::class)->except(['show']);
    });

    Route::middleware('can:user_access')->group(function () {
        Route::resource('users', UserController::class)->except(['show']);
        Route::post('users/{id}/restore', [UserController::class, 'restore'])->whereNumber('id')->name('users.restore');
        Route::post('users/{user}/two-factor/reset', [UserController::class, 'resetTwoFactor'])->name('users.two-factor.reset');
        Route::post('users/{user}/invite', [UserController::class, 'sendInvite'])
            ->middleware('throttle:6,1')->name('users.invite');
        Route::post('users/{user}/author', [UserController::class, 'createAuthor'])->name('users.author');
    });
});
