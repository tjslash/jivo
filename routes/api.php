<?php

use App\Http\Controllers\Api\V1\JivoController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::prefix('jivo')->controller(JivoController::class)->group(function () {
        Route::post('webhook', 'handle');
        Route::prefix('chat')->group(function () {
            Route::post('{publicId}', 'receive');
            Route::post('{chat}/send', 'sendToJivo');
        });
    });
});
