<?php

use App\Http\Controllers\Api\AkunController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('auth/daftar', [AkunController::class, 'daftar'])->middleware('throttle:daftar');
    Route::post('auth/masuk', [AkunController::class, 'masuk'])->middleware('throttle:masuk');

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('auth/keluar', [AkunController::class, 'keluar']);
    });
});
