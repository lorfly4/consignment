<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\OperationsController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'show'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');
    Route::get('/inventory', [OperationsController::class, 'inventory'])->name('inventory.index');
    Route::get('/inventory/movements', [OperationsController::class, 'movements'])->name('inventory.movements');
    Route::middleware('role:admin,gudang,manager')->group(function () {
        Route::get('/inventory/opnames', [OperationsController::class, 'opnames'])->name('opnames.index');
        Route::get('/inventory/opnames/create', [OperationsController::class, 'createOpname'])->name('opnames.create');
        Route::post('/inventory/opnames', [OperationsController::class, 'storeOpname'])->name('opnames.store');
        Route::post('/inventory/opnames/{opname}/approve', [OperationsController::class, 'approveOpname'])
            ->middleware('role:admin,manager')->name('opnames.approve');
    });
    Route::post('/offline/sales/sync', [OperationsController::class, 'syncOfflineSale'])
        ->middleware('role:admin,kasir')->name('offline.sales.sync');
    Route::post('/offline/opnames/sync', [OperationsController::class, 'syncOfflineOpname'])
        ->middleware('role:admin,gudang,manager')->name('offline.opnames.sync');
    Route::get('/offline/master-data', [OperationsController::class, 'offlineMasterData'])->name('offline.master-data');
    Route::get('/reports', [OperationsController::class, 'reports'])->name('reports.index');
    Route::get('/reports/export', [OperationsController::class, 'exportReports'])->name('reports.export');

    Route::middleware('role:admin,purchasing')->group(function () {
        Route::resource('suppliers', SupplierController::class)->except(['show', 'destroy']);
        Route::resource('products', ProductController::class)->except(['show', 'destroy']);
    });
    Route::middleware('role:admin')->group(function () {
        Route::resource('users', UserController::class)->except(['show', 'destroy']);
        Route::resource('locations', LocationController::class)->except(['show', 'destroy']);
    });

    Route::middleware('role:admin,purchasing,gudang,manager')->group(function () {
        Route::get('/receipts', [OperationsController::class, 'receipts'])->name('receipts.index');
        Route::get('/receipts/create', [OperationsController::class, 'createReceipt'])->name('receipts.create');
        Route::post('/receipts', [OperationsController::class, 'storeReceipt'])->name('receipts.store');
    });
    Route::post('/receipts/{receipt}/approve', [OperationsController::class, 'approveReceipt'])
        ->middleware('role:admin,manager')->name('receipts.approve');

    Route::middleware('role:admin,kasir')->group(function () {
        Route::get('/sales', [OperationsController::class, 'sales'])->name('sales.index');
        Route::get('/sales/create', [OperationsController::class, 'createSale'])->name('sales.create');
        Route::post('/sales', [OperationsController::class, 'storeSale'])->name('sales.store');
    });

    Route::middleware('role:admin,gudang,kasir,manager')->group(function () {
        Route::get('/returns', [OperationsController::class, 'returns'])->name('returns.index');
        Route::get('/returns/create', [OperationsController::class, 'createReturn'])->name('returns.create');
        Route::post('/returns', [OperationsController::class, 'storeReturn'])->name('returns.store');
    });
    Route::post('/returns/{return}/approve', [OperationsController::class, 'approveReturn'])
        ->middleware('role:admin,manager')->name('returns.approve');

    Route::middleware('role:admin,finance,manager')->group(function () {
        Route::get('/settlements', [OperationsController::class, 'settlements'])->name('settlements.index');
        Route::get('/settlements/create', [OperationsController::class, 'createSettlement'])->name('settlements.create');
        Route::post('/settlements', [OperationsController::class, 'storeSettlement'])->name('settlements.store');
        Route::post('/settlements/{settlement}/approve', [OperationsController::class, 'approveSettlement'])
            ->middleware('role:admin,manager')->name('settlements.approve');
        Route::post('/settlements/{settlement}/payments', [OperationsController::class, 'storePayment'])
            ->middleware('role:admin,finance')->name('payments.store');
        Route::post('/payments/{payment}/approve', [OperationsController::class, 'approvePayment'])
            ->middleware('role:admin,manager')->name('payments.approve');
    });
});
