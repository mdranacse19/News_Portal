<?php

use App\Http\Controllers\Api\V1\AdController;
use App\Http\Controllers\Api\V1\ArticleController;
use App\Http\Controllers\Api\V1\AuthorController;
use App\Http\Controllers\Api\V1\CategoryController;
use App\Http\Controllers\Api\V1\ContactController;
use App\Http\Controllers\Api\V1\GalleryController;
use App\Http\Controllers\Api\V1\HomeController;
use App\Http\Controllers\Api\V1\InterfaceTextController;
use App\Http\Controllers\Api\V1\LocaleController;
use App\Http\Controllers\Api\V1\PageController;
use App\Http\Controllers\Api\V1\SearchController;
use App\Http\Controllers\Api\V1\SiteController;
use App\Http\Controllers\Api\V1\SitemapController;
use App\Http\Controllers\Api\V1\TagController;
use Illuminate\Support\Facades\Route;

/*
| Public, read-mostly API for the Nuxt site. Every GET takes ?locale=bn|en.
*/

$publicCache = sprintf(
    'cache.headers:public;max_age=%d;s_maxage=%d;stale_while_revalidate=%d;etag',
    config('news.cache.browser_ttl'),
    config('news.cache.shared_ttl'),
    config('news.cache.shared_ttl') * 2,
);

Route::prefix('v1')->name('api.v1.')->middleware('throttle:api')->group(function () use ($publicCache) {
    Route::middleware($publicCache)->group(function () {
        Route::get('locales', [LocaleController::class, 'index'])->name('locales');
        Route::get('interface', InterfaceTextController::class)->name('interface');
        Route::get('site', SiteController::class)->name('site');
        Route::get('home', HomeController::class)->name('home');
        Route::get('categories', [CategoryController::class, 'index'])->name('categories.index');
        Route::get('categories/{slug}', [CategoryController::class, 'show'])->name('categories.show');
        Route::get('articles', [ArticleController::class, 'index'])->name('articles.index');
        Route::get('articles/{slug}', [ArticleController::class, 'show'])->name('articles.show');
        Route::get('search', SearchController::class)->name('search');
        Route::get('tags/{slug}', [TagController::class, 'show'])->name('tags.show');
        Route::get('authors/{slug}', [AuthorController::class, 'show'])->name('authors.show');
        Route::get('galleries', [GalleryController::class, 'index'])->name('galleries.index');
        Route::get('galleries/{slug}', [GalleryController::class, 'show'])->name('galleries.show');
        Route::get('pages/{slug}', [PageController::class, 'show'])->name('pages.show');
        Route::get('ads/{placement}', [AdController::class, 'show'])->name('ads.show');

        Route::get('sitemap', [SitemapController::class, 'index'])->name('sitemap.index');
        Route::get('sitemap/pages', [SitemapController::class, 'pages'])->name('sitemap.pages');
        Route::get('sitemap/articles', [SitemapController::class, 'articles'])->name('sitemap.articles');
        Route::get('sitemap/news', [SitemapController::class, 'news'])->name('sitemap.news');
    });

    Route::get('preview/{token}', [ArticleController::class, 'preview'])
        ->middleware('cache.headers:private;no_store')
        ->name('preview');
    Route::post('articles/{article}/view', [ArticleController::class, 'view'])
        ->whereNumber('article')
        ->name('articles.view');
    Route::post('ads/{ad}/impression', [AdController::class, 'impression'])->whereNumber('ad')->name('ads.impression');
    Route::post('ads/{ad}/click', [AdController::class, 'click'])->whereNumber('ad')->name('ads.click');
    Route::post('contact', [ContactController::class, 'store'])
        ->middleware('throttle:contact')
        ->name('contact');
});
