<?php

use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

Route::get('/', [DashboardController::class, 'dashboard'])->name('dashboard');

Route::get('opcache-reset', function () {
    if (function_exists('opcache_reset')) {
        opcache_reset();

        return response()->json(['message' => 'OPcache reset successfully.']);
    } else {
        return response()->json(['message' => 'OPcache is not enabled.'], 400);
    }
})->name('opcache.reset');
