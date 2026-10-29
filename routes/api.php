<?php

use App\Http\Controllers\Api\V1\ChatController;
use App\Http\Controllers\Api\V1\CrmRequestController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\DashboardManagerStatusController;
use App\Http\Controllers\Api\V1\JivoController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::middleware('auth:sanctum')->group(function (): void {
        Route::get('dashboard', [DashboardController::class, 'index'])
            ->middleware('can:viewAny,App\Models\JivoChat')
            ->name('api.v1.dashboard.index');
        Route::patch('dashboard/managers/{user}/status', [DashboardManagerStatusController::class, 'update'])
            ->name('api.v1.dashboard.managers.status');
        Route::get('chats', [ChatController::class, 'index'])
            ->middleware('can:viewAny,App\Models\JivoChat')
            ->name('api.v1.chats.index');
        Route::get('chats/{chat}/active-summary', [ChatController::class, 'activeSummary'])
            ->middleware('can:view,chat')
            ->name('api.v1.chats.active-summary');
        Route::get('chats/{chat}/messages', [ChatController::class, 'messages'])
            ->middleware('can:view,chat')
            ->name('api.v1.chats.messages');
        Route::post('chats/{chat}/accept', [ChatController::class, 'accept'])
            ->middleware('can:accept,chat')
            ->name('api.v1.chats.accept');
        Route::get('chats/{chat}/transfer-options', [ChatController::class, 'transferOptions'])
            ->middleware('can:transfer,chat')
            ->name('api.v1.chats.transfer-options');
        Route::post('chats/{chat}/transfer', [ChatController::class, 'transfer'])
            ->middleware('can:transfer,chat')
            ->name('api.v1.chats.transfer');
        Route::post('chats/{chat}/close', [ChatController::class, 'close'])
            ->middleware('can:view,chat')
            ->name('api.v1.chats.close');
        Route::post('chats/{chat}/crm-requests', [CrmRequestController::class, 'store'])
            ->middleware('can:view,chat')
            ->name('api.v1.chats.crm-requests.store');
        Route::get('chats/{chat}/crm-requests', [CrmRequestController::class, 'status'])
            ->middleware('can:view,chat')
            ->name('api.v1.chats.crm-requests.status');
        Route::post('chats/{chat}/rating-request', [ChatController::class, 'requestRating'])
            ->middleware('can:view,chat')
            ->name('api.v1.chats.rating-request');
    });

    Route::prefix('jivo')->controller(JivoController::class)->group(function (): void {
        Route::post('webhook/{provider_id?}/{bot_token?}', 'handle');
        Route::prefix('chat')->group(function (): void {
            Route::post('{publicId}', 'receive')->name('api.v1.jivo.chat.receive');
            Route::post('{chat}/send', 'sendToJivo')->name('api.v1.jivo.chat.send');
        });
        Route::post('message/{message}/retry', 'retryMessage')
            ->name('api.v1.jivo.message.retry');
    });
});
