<?php

use App\Http\Controllers\Dashboard\DashboardController;
use App\Http\Controllers\Dashboard\Developer\DeveloperConsoleController;
use App\Http\Controllers\Dashboard\Developer\DeveloperDatabaseController;
use App\Http\Controllers\Dashboard\Developer\DeveloperLogController;
use App\Http\Controllers\Dashboard\Developer\ImpersonationController;
use App\Http\Controllers\Dashboard\User\RoleController;
use App\Http\Controllers\Dashboard\User\UserController;
use Illuminate\Support\Facades\Route;

// Return from a switched account. Only `auth`: the switched-in user may be unverified.
Route::post('dashboard/impersonation/leave', [ImpersonationController::class, 'leave'])
    ->middleware('auth')
    ->name('impersonation.leave');

Route::prefix('dashboard')->middleware(['auth', 'verified', 'active'])->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');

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

    Route::middleware('can:role_access')->group(function () {
        Route::resource('roles', RoleController::class)->except(['show']);
    });

    Route::middleware('can:user_access')->group(function () {
        Route::resource('users', UserController::class)->except(['show']);
        Route::post('users/{id}/restore', [UserController::class, 'restore'])->whereNumber('id')->name('users.restore');
    });
});
