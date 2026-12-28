<?php

use Illuminate\Support\Facades\Route;
use Webkul\Shop\Http\Controllers\WebMcpController;

Route::group(['prefix' => 'webmcp'], function (): void {
    Route::get('product', [WebMcpController::class, 'product'])->name('shop.webmcp.product');

    Route::post('wishlist/add', [WebMcpController::class, 'addToWishlist'])->name('shop.webmcp.wishlist.add');
});
