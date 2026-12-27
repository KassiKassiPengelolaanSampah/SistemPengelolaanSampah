<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BankController;
use App\Http\Controllers\BookBController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DepositController;
use App\Http\Controllers\ManagerController;
use App\Http\Controllers\OperationsController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SavingsController;
use App\Http\Controllers\WastePriceController;
use App\Http\Controllers\WasteTypeController;
use Illuminate\Support\Facades\Route;

Route::get('/', [BankController::class, 'locations'])->name('home');
Route::get('/locations/{bank}/photo', [BankController::class, 'locationPhoto'])->name('locations.photo');
Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->middleware('throttle:5,1')->name('login.store');
});
Route::post('/logout', [AuthController::class, 'destroy'])->middleware('auth')->name('logout');
Route::middleware(['auth', 'can:access-portal'])->group(function (): void {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/deposits', [DepositController::class, 'index'])->name('deposits.index');
    Route::get('/deposits/create', [DepositController::class, 'create'])->name('deposits.create');
    Route::post('/deposits', [DepositController::class, 'store'])->name('deposits.store');
    Route::get('/deposits/{deposit}', [DepositController::class, 'show'])->name('deposits.show');
    Route::get('/savings', [SavingsController::class, 'index'])->name('savings.index');
    Route::get('/savings/pdf', [SavingsController::class, 'pdf'])->name('savings.pdf');
    Route::post('/savings/withdraw', [SavingsController::class, 'withdraw'])->name('savings.withdraw');
    Route::middleware('can:staff')->group(function (): void {
        Route::resource('banks', BankController::class)->except(['destroy', 'update']);
        Route::match(['put', 'patch'], '/banks/{bank}', [BankController::class, 'update'])->middleware('throttle:10,1')->name('banks.update');
        Route::get('/banks/{bank}/photo', [BankController::class, 'photo'])->name('banks.photo');
        Route::resource('managers', ManagerController::class)->except(['show', 'destroy']);
        Route::post('/customers/lookup', [DepositController::class, 'lookup'])->middleware('throttle:15,1')->name('customers.lookup');
        Route::post('/customers/search', [DepositController::class, 'searchCustomers'])->middleware('throttle:60,1')->name('customers.search');
        Route::patch('/customers/{customer}/access', [CustomerController::class, 'access'])->name('customers.access');
        Route::resource('customers', CustomerController::class)->except(['show', 'destroy']);
        Route::post('/waste-types', [WasteTypeController::class, 'store'])->name('waste-types.store');
        Route::middleware('can:manage-master')->group(function (): void {
            Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
            Route::patch('/profile', [ProfileController::class, 'update'])->middleware('throttle:10,1')->name('profile.update');
            Route::resource('waste-types', WasteTypeController::class)->except(['show', 'destroy', 'store']);
            Route::get('/prices', [WastePriceController::class, 'index'])->name('prices.index');
            Route::post('/prices', [WastePriceController::class, 'store'])->name('prices.store');
        });
        Route::get('/prices/lookup', [WastePriceController::class, 'lookup'])->name('prices.lookup');
        Route::get('/book-b', [BookBController::class, 'index'])->name('book-b.index');
        Route::get('/book-b/export', [BookBController::class, 'export'])->name('book-b.export');
        Route::get('/processing', [OperationsController::class, 'processing'])->name('processing.index');
        Route::post('/processing', [OperationsController::class, 'storeProcessing'])->name('processing.store');
    });
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/excel', [ReportController::class, 'excel'])->name('reports.excel');
});
