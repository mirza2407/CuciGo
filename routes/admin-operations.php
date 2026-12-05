<?php

use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\OrderController;
use Illuminate\Support\Facades\Route;

Route::get('dashboard', DashboardController::class)->name('dashboard');

Route::prefix('customers')->name('customers.')->group(function () {
    Route::get('/', [CustomerController::class, 'index'])->name('index');
    Route::post('/', [CustomerController::class, 'store'])->name('store');
    Route::get('search', [CustomerController::class, 'search'])->name('search');
    Route::post('check-phone', [CustomerController::class, 'checkPhone'])
    ->name('check-phone');
    Route::get('{customer}', [CustomerController::class, 'show'])->whereNumber('customer')->name('show');
    Route::patch('{customer}', [CustomerController::class, 'update'])->whereNumber('customer')->name('update');
    Route::post('{customer}/anonymize', [CustomerController::class, 'anonymize'])->whereNumber('customer')->name('anonymize');
});

Route::prefix('orders')->name('orders.')->group(function () {
    Route::get('/', [OrderController::class, 'index'])->name('index');
    Route::get('new', [OrderController::class, 'create'])->name('create');
    Route::post('/', [OrderController::class, 'store'])->name('store');
    Route::get('{order}', [OrderController::class, 'show'])->whereNumber('order')->name('show');
    Route::post('{order}/advance', [OrderController::class, 'advance'])->whereNumber('order')->name('advance');
    Route::post('{order}/estimate', [OrderController::class, 'estimate'])->whereNumber('order')->name('estimate');
    Route::post('{order}/notes', [OrderController::class, 'notes'])->whereNumber('order')->name('notes');
    Route::post('{order}/payment', [OrderController::class, 'payment'])->whereNumber('order')->name('payment');
    Route::post('{order}/complete', [OrderController::class, 'complete'])->whereNumber('order')->name('complete');
});

Route::get('history', [OrderController::class, 'history'])->name('history');
