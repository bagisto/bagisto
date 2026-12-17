<?php

use Illuminate\Support\Facades\Route;
use Webkul\Shop\Http\Controllers\API\AddressController;
use Webkul\Shop\Http\Controllers\API\CartController;
use Webkul\Shop\Http\Controllers\API\CategoryController;
use Webkul\Shop\Http\Controllers\API\CompareController;
use Webkul\Shop\Http\Controllers\API\CoreController;
use Webkul\Shop\Http\Controllers\API\CustomerController;
use Webkul\Shop\Http\Controllers\API\OnepageController;
use Webkul\Shop\Http\Controllers\API\ProductController;
use Webkul\Shop\Http\Controllers\API\ReviewController;
use Webkul\Shop\Http\Controllers\API\WishlistController;

Route::group(['prefix' => 'api'], function (): void {
    Route::controller(CoreController::class)->prefix('core')->group(function (): void {
        Route::get('countries', 'getCountries')->name('shop.api.core.countries');

        Route::get('states', 'getStates')->name('shop.api.core.states');
    });

    Route::controller(CategoryController::class)->prefix('categories')->group(function (): void {
        Route::get('', 'index')
            ->middleware('preview')
            ->name('shop.api.categories.index');

        Route::get('tree', 'tree')->name('shop.api.categories.tree');

        Route::get('attributes', 'getAttributes')->name('shop.api.categories.attributes');

        Route::get('attributes/{attribute_id}/options', 'getAttributeOptions')
            ->whereNumber('attribute_id')
            ->name('shop.api.categories.attribute_options');

        Route::get('max-price/{id?}', 'getProductMaxPrice')->name('shop.api.categories.max_price');
    });

    Route::controller(ProductController::class)->prefix('products')->group(function (): void {
        Route::get('', 'index')
            ->middleware('preview')
            ->name('shop.api.products.index');

        Route::get('{id}/related', 'relatedProducts')->name('shop.api.products.related.index');

        Route::get('{id}/up-sell', 'upSellProducts')->name('shop.api.products.up_sell.index');
    });

    Route::controller(ReviewController::class)->prefix('product/{id}')->whereNumber('id')->group(function (): void {
        Route::get('reviews', 'index')->name('shop.api.products.reviews.index');

        Route::post('review', 'store')
            ->middleware('throttle:10,1')
            ->name('shop.api.products.reviews.store');

        Route::get('reviews/{review_id}/translate', 'translate')
            ->whereNumber('review_id')
            ->middleware('throttle:10,1')
            ->name('shop.api.products.reviews.translate');
    });

    Route::controller(CompareController::class)->prefix('compare-items')->group(function (): void {
        Route::get('', 'index')->name('shop.api.compare.index');

        Route::post('', 'store')->name('shop.api.compare.store');

        Route::delete('', 'destroy')->name('shop.api.compare.destroy');

        Route::delete('all', 'destroyAll')->name('shop.api.compare.destroy_all');
    });

    Route::controller(CartController::class)->prefix('checkout/cart')->group(function (): void {
        Route::get('', 'index')->name('shop.api.checkout.cart.index');

        Route::post('', 'store')
            ->block()
            ->name('shop.api.checkout.cart.store');

        Route::put('', 'update')
            ->block()
            ->name('shop.api.checkout.cart.update');

        Route::delete('', 'destroy')
            ->block()
            ->name('shop.api.checkout.cart.destroy');

        Route::delete('selected', 'destroySelected')
            ->block()
            ->name('shop.api.checkout.cart.destroy_selected');

        Route::post('move-to-wishlist', 'moveToWishlist')
            ->block()
            ->name('shop.api.checkout.cart.move_to_wishlist');

        Route::post('coupon', 'storeCoupon')
            ->middleware('throttle:10,1')
            ->block()
            ->name('shop.api.checkout.cart.coupon.apply');

        Route::post('estimate-shipping-methods', 'estimateShippingMethods')
            ->block()
            ->name('shop.api.checkout.cart.estimate_shipping');

        Route::delete('coupon', 'destroyCoupon')
            ->block()
            ->name('shop.api.checkout.cart.coupon.remove');

        Route::get('cross-sell', 'crossSellProducts')->name('shop.api.checkout.cart.cross_sell.index');
    });

    Route::controller(OnepageController::class)->prefix('checkout/onepage')->group(function (): void {
        Route::get('summary', 'summary')->name('shop.checkout.onepage.summary');

        Route::post('addresses', 'storeAddress')
            ->block()
            ->name('shop.checkout.onepage.addresses.store');

        Route::post('shipping-methods', 'storeShippingMethod')
            ->block()
            ->name('shop.checkout.onepage.shipping_methods.store');

        Route::post('payment-methods', 'storePaymentMethod')
            ->block()
            ->name('shop.checkout.onepage.payment_methods.store');

        Route::post('order-note', 'storeOrderNote')
            ->block()
            ->name('shop.checkout.onepage.order_note.store');

        Route::post('orders', 'storeOrder')->name('shop.checkout.onepage.orders.store');
    });

    /**
     * Login routes.
     */
    Route::controller(CustomerController::class)->prefix('customer')->group(function (): void {
        Route::post('login', 'login')->name('shop.api.customers.session.create');
    });

    Route::controller(AddressController::class)->prefix('customer/addresses')->group(function (): void {
        Route::get('allowed-countries', 'allowedCountries')->name('shop.api.customers.addresses.allowed_countries');

        Route::get('allowed-states', 'allowedStates')->name('shop.api.customers.addresses.allowed_states');
    });

    Route::group(['middleware' => ['customer'], 'prefix' => 'customer'], function (): void {
        Route::controller(AddressController::class)->prefix('addresses')->group(function (): void {
            Route::get('', 'index')->name('shop.api.customers.account.addresses.index');

            Route::post('', 'store')->name('shop.api.customers.account.addresses.store');

            Route::put('edit/{id?}', 'update')->name('shop.api.customers.account.addresses.update');
        });

        Route::controller(WishlistController::class)->prefix('wishlist')->group(function (): void {
            Route::get('', 'index')->name('shop.api.customers.account.wishlist.index');

            Route::post('', 'store')->name('shop.api.customers.account.wishlist.store');

            Route::post('{id}/move-to-cart', 'moveToCart')
                ->block()
                ->name('shop.api.customers.account.wishlist.move_to_cart');

            Route::delete('all', 'destroyAll')->name('shop.api.customers.account.wishlist.destroy_all');

            Route::delete('{id}', 'destroy')->name('shop.api.customers.account.wishlist.destroy');
        });
    });
});
