<?php

use App\Http\Controllers\AccessControlController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\Auth\CrmAuthenticationController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocsController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Settings\DepartmentController;
use App\Http\Controllers\Settings\DistributionRuleController;
use App\Http\Controllers\Settings\NotificationTemplateController;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', [DashboardController::class, 'login'])->name('login2');
Route::get('/dashboard', [DashboardController::class, 'dashboard'])->name('dashboard')->middleware('auth');

// Документация сервиса
Route::prefix('docs')->name('docs.')->group(function (): void {
    Route::get('', [DocsController::class, 'index'])->name('index');
    Route::get('{slug}', [DocsController::class, 'show'])->where('slug', '[a-z0-9-]+')->name('show');
});

// Профиль текущего пользователя
Route::prefix('profile')->name('profile.')->middleware('auth')->group(function (): void {
    Route::get('', [ProfileController::class, 'index'])->name('index');
    Route::get('data', [ProfileController::class, 'data'])->name('data');
    Route::patch('', [ProfileController::class, 'update'])->name('update');
});

// Роли и права доступа
Route::prefix('settings/access')->name('access.')->middleware(['auth', 'can:manage-access'])->group(function (): void {
    Route::get('', [AccessControlController::class, 'roles'])->name('roles.index');
    Route::prefix('roles')->group(function (): void {
        Route::get('create', [AccessControlController::class, 'createRole'])->name('roles.create');
        Route::get('{role}/edit', [AccessControlController::class, 'editRole'])->name('roles.edit');
        Route::get('data', [AccessControlController::class, 'rolesData'])->name('roles.data');
        Route::get('{role}/data', [AccessControlController::class, 'roleData'])->name('roles.show');
        Route::post('', [AccessControlController::class, 'storeRole'])->name('roles.store');
        Route::patch('{role}', [AccessControlController::class, 'updateRole'])->name('roles.update');
        Route::delete('{role}', [AccessControlController::class, 'destroyRole'])->name('roles.destroy');
    });
    Route::prefix('permissions')->group(function (): void {
        Route::get('', [AccessControlController::class, 'permissions'])->name('permissions.index');
        Route::get('data', [AccessControlController::class, 'permissionsData'])->name('permissions.data');
        Route::post('', [AccessControlController::class, 'storePermission'])->name('permissions.store');
        Route::delete('{permission}', [AccessControlController::class, 'destroyPermission'])->name('permissions.destroy');
    });
    Route::prefix('users')->group(function (): void {
        Route::get('', [AccessControlController::class, 'users'])->name('users.index');
        Route::get('data', [AccessControlController::class, 'usersData'])->name('users.data');
        Route::put('{user}/role', [AccessControlController::class, 'assignUserRole'])->name('users.role');
    });
});
Route::prefix('chat')->name('chat.')->middleware(['auth', 'can:viewAny,App\Models\JivoChat'])->group(function (): void {
    Route::get('', [ChatController::class, 'index'])->name('index');
});

Route::get('audit-logs', [AuditLogController::class, 'index'])
    ->middleware(['auth', 'can:view-audit-logs'])
    ->name('audit-logs.index');

Route::prefix('settings/distribution-rules')->name('settings.distribution-rules.')->middleware(['auth', 'can:manage-settings'])->group(function (): void {
    Route::get('', [DistributionRuleController::class, 'index'])->name('index');
    Route::get('data', [DistributionRuleController::class, 'data'])->name('data');
    Route::post('describe', [DistributionRuleController::class, 'describe'])->middleware('throttle:10,1')->name('describe');
    Route::post('', [DistributionRuleController::class, 'store'])->name('store');
    Route::patch('{distributionRule}', [DistributionRuleController::class, 'update'])->name('update');
    Route::delete('{distributionRule}', [DistributionRuleController::class, 'destroy'])->name('destroy');
});

Route::prefix('settings/notification-templates')->name('settings.notification-templates.')->middleware(['auth', 'can:manage-notification-templates'])->group(function (): void {
    Route::get('', [NotificationTemplateController::class, 'index'])->name('index');
    Route::get('data', [NotificationTemplateController::class, 'data'])->name('data');
    Route::post('', [NotificationTemplateController::class, 'store'])->name('store');
    Route::patch('{notificationTemplate}', [NotificationTemplateController::class, 'update'])->name('update');
    Route::delete('{notificationTemplate}', [NotificationTemplateController::class, 'destroy'])->name('destroy');
});

Route::prefix('settings/departments')->name('settings.departments.')->middleware(['auth', 'can:viewAny,App\Models\Department'])->group(function (): void {
    Route::get('', [DepartmentController::class, 'index'])->name('index');
    Route::get('data', [DepartmentController::class, 'data'])->name('data');
    Route::post('', [DepartmentController::class, 'store'])->name('store');
    Route::patch('{department}', [DepartmentController::class, 'update'])->name('update');
    Route::delete('{department}', [DepartmentController::class, 'destroy'])->name('destroy');
});

Route::get('auth/crm', [CrmAuthenticationController::class, 'start'])->name('auth.crm.start');
Route::post('auth/crm/callback', [CrmAuthenticationController::class, 'callback'])
    ->middleware('throttle:10,1')
    ->name('auth.crm.callback');

Route::post('logout', function (Request $request): RedirectResponse {
    Auth::guard('web')->logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect('/');
})->middleware('auth')->name('logout');

Route::get('opcache-reset', function () {
    if (function_exists('opcache_reset')) {
        opcache_reset();

        return response()->json(['message' => 'OPcache reset successfully.']);
    } else {
        return response()->json(['message' => 'OPcache is not enabled.'], 400);
    }
})->name('opcache.reset');

Route::get('test', function () {
    return view('test');
})->name('test');
