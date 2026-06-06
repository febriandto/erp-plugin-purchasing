<?php

use Illuminate\Support\Facades\Route;
use Plugins\purchasing\Controllers\VendorController;
use Plugins\purchasing\Controllers\PurchaseOrderController;

Route::prefix('purchasing')->name('purchasing.')->group(function () {

    // Vendors
    Route::prefix('vendors')->name('vendors.')->group(function () {
        Route::get('/',              [VendorController::class, 'index'])->name('index');
        Route::get('/create',        [VendorController::class, 'create'])->name('create');
        Route::post('/',             [VendorController::class, 'store'])->name('store');
        Route::get('/{vendor}/edit', [VendorController::class, 'edit'])->name('edit');
        Route::put('/{vendor}',      [VendorController::class, 'update'])->name('update');
        Route::delete('/{vendor}',   [VendorController::class, 'destroy'])->name('destroy');
    });

    // Purchase Orders
    Route::prefix('orders')->name('orders.')->group(function () {
        Route::get('/',                  [PurchaseOrderController::class, 'index'])->name('index');
        Route::get('/create',            [PurchaseOrderController::class, 'create'])->name('create');
        Route::post('/',                 [PurchaseOrderController::class, 'store'])->name('store');
        Route::get('/{order}',           [PurchaseOrderController::class, 'show'])->name('show');
        Route::get('/{order}/edit',      [PurchaseOrderController::class, 'edit'])->name('edit');
        Route::put('/{order}',           [PurchaseOrderController::class, 'update'])->name('update');
        Route::post('/{order}/confirm',  [PurchaseOrderController::class, 'confirm'])->name('confirm');
        Route::post('/{order}/receive',  [PurchaseOrderController::class, 'receive'])->name('receive');
        Route::post('/{order}/cancel',   [PurchaseOrderController::class, 'cancel'])->name('cancel');
        Route::delete('/{order}',        [PurchaseOrderController::class, 'destroy'])->name('destroy');
    });
});
