<?php

use Illuminate\Support\Facades\Route;
use Webkul\Admin\Http\Controllers\HelpController;

/**
 * Help & Resources routes.
 */
Route::controller(HelpController::class)->prefix('help')->group(function (): void {
    Route::get('', 'index')->name('admin.help.index');
});
