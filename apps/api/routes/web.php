<?php

use App\Http\Controllers\HealthController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard')->name('home');

Route::get('health', HealthController::class)->middleware('throttle:60,1')->name('health');

require __DIR__.'/dashboard.php';
require __DIR__.'/settings.php';
