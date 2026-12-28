<?php

use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Route;
use Webkul\Paypal\Http\Controllers\SmartButtonController;
use Webkul\Paypal\Http\Controllers\StandardController;

Route::group(['middleware' => ['web', 'shop']], function (): void {
    Route::prefix('paypal/standard')->group(function (): void {
        Route::get('/redirect', [StandardController::class, 'redirect'])->name('paypal.standard.redirect');

        Route::get('/success', [StandardController::class, 'success'])->name('paypal.standard.success');

        Route::get('/cancel', [StandardController::class, 'cancel'])->name('paypal.standard.cancel');

        Route::post('/ipn', [StandardController::class, 'ipn'])
            ->withoutMiddleware(PreventRequestForgery::class)
            ->name('paypal.standard.ipn');
    });

    Route::prefix('paypal/smart-button')->group(function (): void {
        Route::get('/create-order', [SmartButtonController::class, 'createOrder'])->name('paypal.smart_button.create_order');

        Route::post('/capture-order', [SmartButtonController::class, 'captureOrder'])->name('paypal.smart_button.capture_order');
    });
});
