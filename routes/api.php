<?php

use App\Http\Controllers\Api\SessionController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\WastePriceController;
use App\Http\Controllers\WasteTypeController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware(['web'])->group(function (): void {
    Route::get('session/token', [SessionController::class, 'token'])->middleware('throttle:30,1');
    Route::post('session', [AuthController::class, 'store'])->middleware(['guest', 'throttle:5,1']);
    Route::delete('session', [AuthController::class, 'destroy'])->middleware('auth');
    Route::middleware(['auth', 'can:access-portal'])->group(function (): void {
        Route::get('session', [SessionController::class, 'show']);
        Route::middleware('can:staff')->group(function (): void {
            Route::get('nasabah', [CustomerController::class, 'index']);
            Route::get('nasabah/{customer}', [CustomerController::class, 'show']);
            Route::post('nasabah', [CustomerController::class, 'store']);
            Route::put('nasabah/{customer}', [CustomerController::class, 'update']);
            Route::get('jenis-sampah', [WasteTypeController::class, 'index']);
            Route::get('jenis-sampah/{wasteType}', [WasteTypeController::class, 'show']);
            Route::post('jenis-sampah', [WasteTypeController::class, 'store']);
            Route::put('jenis-sampah/{waste_type}', [WasteTypeController::class, 'update']);
            Route::get('harga-sampah', [WastePriceController::class, 'lookup']);
            Route::post('harga-sampah', [WastePriceController::class, 'store']);
        });
    });
});
