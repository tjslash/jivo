<?php

use App\Http\Controllers\JivoController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');


Route::controller(JivoController::class)->group(function () {
    Route::post('webhook', 'handleWebhook');
});