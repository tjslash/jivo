<?php

use App\Http\Controllers\Auth\CrmAuthenticationController;
use App\Http\Controllers\DashboardController;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/dashboard', [DashboardController::class, 'dashboard'])->name('dashboard')->middleware('auth');
Route::get('/', [DashboardController::class, 'login'])->name('login');

Route::get('auth/crm', [CrmAuthenticationController::class, 'start'])->name('auth.crm.start');
Route::post('auth/crm/callback', [CrmAuthenticationController::class, 'callback'])
    ->middleware('throttle:10,1')
    ->name('auth.crm.callback');

Route::post('logout', function (Request $request): RedirectResponse {
    Auth::guard('web')->logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect()->route('dashboard');
})->middleware('auth')->name('logout');

Route::get('opcache-reset', function () {
    if (function_exists('opcache_reset')) {
        opcache_reset();

        return response()->json(['message' => 'OPcache reset successfully.']);
    } else {
        return response()->json(['message' => 'OPcache is not enabled.'], 400);
    }
})->name('opcache.reset');
