<?php

use App\Http\Controllers\Api\V1\ArticleController;
use App\Http\Controllers\Api\V1\CategoryController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->middleware('throttle:api')->group(function () {
    Route::get('categories', [CategoryController::class, 'index'])->name('categories.index');
    Route::get('articles/{locale}/{slug}', [ArticleController::class, 'show'])->name('articles.show');
    Route::get('preview/{token}', [ArticleController::class, 'preview'])->name('preview');
});
