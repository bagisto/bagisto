<?php

use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Route;
use Webkul\PayU\Http\Controllers\PayUController;

Route::group(['middleware' => ['web', 'shop']], function (): void {
    Route::controller(PayUController::class)
        ->prefix('payu')
        ->group(function (): void {
            Route::get('redirect', 'redirect')->name('payu.redirect');

            Route::post('success', 'success')
                ->withoutMiddleware(PreventRequestForgery::class)
                ->name('payu.success');

            Route::post('failure', 'failure')
                ->withoutMiddleware(PreventRequestForgery::class)
                ->name('payu.failure');

            Route::post('cancel', 'cancel')
                ->withoutMiddleware(PreventRequestForgery::class)
                ->name('payu.cancel');

            Route::post('webhook', 'webhook')
                ->withoutMiddleware(PreventRequestForgery::class)
                ->name('payu.webhook');
        });
});
