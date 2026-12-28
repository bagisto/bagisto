<?php

use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Route;
use Webkul\Razorpay\Http\Controllers\RazorpayController;

Route::controller(RazorpayController::class)
    ->middleware(['web', 'shop'])
    ->prefix('razorpay/payment')
    ->group(function (): void {
        Route::get('redirect', 'redirect')->name('razorpay.payment.redirect');

        Route::get('success', 'paymentSuccess')->name('razorpay.payment.success');

        Route::get('fail', 'paymentFail')->name('razorpay.payment.cancel');

        Route::post('webhook', 'webhook')
            ->withoutMiddleware(PreventRequestForgery::class)
            ->name('razorpay.payment.webhook');
    });
