<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BankController;
use App\Http\Controllers\BookBController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DepositController;
use App\Http\Controllers\ManagerController;
use App\Http\Controllers\OperationsController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SavingsController;
use App\Http\Controllers\WastePriceController;
use App\Http\Controllers\WasteTypeController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');
Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->middleware('throttle:5,1')->name('login.store');
});
Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::resource('banks', BankController::class)->except(['show', 'destroy']);
    Route::resource('managers', ManagerController::class)->except(['show', 'destroy']);
    Route::resource('customers', CustomerController::class)->except(['show', 'destroy']);
    Route::resource('waste-types', WasteTypeController::class)->except(['show', 'destroy']);
    Route::resource('deposits', DepositController::class)->only(['index', 'create', 'store', 'show']);
    Route::get('/prices', [WastePriceController::class, 'index'])->name('prices.index');
    Route::post('/prices', [WastePriceController::class, 'store'])->name('prices.store');
    Route::get('/prices/lookup', [WastePriceController::class, 'lookup'])->name('prices.lookup');
    Route::get('/book-b', [BookBController::class, 'index'])->name('book-b.index');
    Route::get('/book-b/export', [BookBController::class, 'export'])->name('book-b.export');
    Route::get('/savings', [SavingsController::class, 'index'])->name('savings.index');
    Route::get('/sales', [OperationsController::class, 'sales'])->name('sales.index');
    Route::post('/sales', [OperationsController::class, 'storeSale'])->name('sales.store');
    Route::get('/transports', [OperationsController::class, 'transports'])->name('transports.index');
    Route::post('/transports', [OperationsController::class, 'storeTransport'])->name('transports.store');
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/export', [ReportController::class, 'export'])->name('reports.export');
});
