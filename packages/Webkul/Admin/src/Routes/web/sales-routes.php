<?php

use Illuminate\Support\Facades\Route;
use Webkul\Admin\Http\Controllers\Sales\BookingController;
use Webkul\Admin\Http\Controllers\Sales\BookingProductController;
use Webkul\Admin\Http\Controllers\Sales\CartController;
use Webkul\Admin\Http\Controllers\Sales\EUWithdrawalController;
use Webkul\Admin\Http\Controllers\Sales\InvoiceController;
use Webkul\Admin\Http\Controllers\Sales\OrderController;
use Webkul\Admin\Http\Controllers\Sales\RefundController;
use Webkul\Admin\Http\Controllers\Sales\RMA\CustomFieldController;
use Webkul\Admin\Http\Controllers\Sales\RMA\ReasonController;
use Webkul\Admin\Http\Controllers\Sales\RMA\RequestController;
use Webkul\Admin\Http\Controllers\Sales\RMA\RulesController;
use Webkul\Admin\Http\Controllers\Sales\RMA\StatusController;
use Webkul\Admin\Http\Controllers\Sales\ShipmentController;
use Webkul\Admin\Http\Controllers\Sales\TransactionController;

/**
 * Sales routes.
 */
Route::prefix('sales')->group(function (): void {
    /**
     * Invoices routes.
     */
    Route::controller(InvoiceController::class)->prefix('invoices')->group(function (): void {
        Route::get('', 'index')->name('admin.sales.invoices.index');

        Route::post('create/{order_id}', 'store')
            ->block()
            ->name('admin.sales.invoices.store');

        Route::get('view/{id}', 'view')->name('admin.sales.invoices.view');

        Route::post('send-duplicate-email/{id}', 'sendDuplicateEmail')->name('admin.sales.invoices.send_duplicate_email');

        Route::get('print/{id}', 'printInvoice')->name('admin.sales.invoices.print');

        Route::post('mass-update/state', 'massUpdateState')->name('admin.sales.invoices.mass_update.state');
    });

    /**
     * Orders routes.
     */
    Route::controller(OrderController::class)->prefix('orders')->group(function (): void {
        Route::get('', 'index')->name('admin.sales.orders.index');

        Route::get('create/{cartId}', 'create')->name('admin.sales.orders.create');

        Route::post('create/{cartId}', 'store')
            ->block()
            ->name('admin.sales.orders.store');

        Route::get('view/{id}', 'view')->name('admin.sales.orders.view');

        Route::post('cancel/{id}', 'cancel')->name('admin.sales.orders.cancel');

        Route::get('reorder/{id}', 'reorder')->name('admin.sales.orders.reorder');

        Route::post('comment/{order_id}', 'comment')->name('admin.sales.orders.comment');

        Route::get('search', 'search')->name('admin.sales.orders.search');
    });

    /**
     * Refunds routes.
     */
    Route::controller(RefundController::class)->prefix('refunds')->group(function (): void {
        Route::get('', 'index')->name('admin.sales.refunds.index');

        Route::post('create/{order_id}', 'store')
            ->block()
            ->name('admin.sales.refunds.store');

        Route::post('update-totals/{order_id}', 'updateTotals')->name('admin.sales.refunds.update_totals');

        Route::get('view/{id}', 'view')->name('admin.sales.refunds.view');
    });

    /**
     * Shipments routes.
     */
    Route::controller(ShipmentController::class)->prefix('shipments')->group(function (): void {
        Route::get('', 'index')->name('admin.sales.shipments.index');

        Route::post('create/{order_id}', 'store')
            ->block()
            ->name('admin.sales.shipments.store');

        Route::get('view/{id}', 'view')->name('admin.sales.shipments.view');
    });

    /**
     * Transactions routes.
     */
    Route::controller(TransactionController::class)->prefix('transactions')->group(function (): void {
        Route::get('', 'index')->name('admin.sales.transactions.index');

        Route::post('create', 'store')->name('admin.sales.transactions.store');

        Route::get('view/{id}', 'view')->name('admin.sales.transactions.view');
    });

    /**
     * Booking-product helpers for the create-order drawer.
     */
    Route::controller(BookingProductController::class)->prefix('booking-product')->group(function (): void {
        Route::get('config/{productId}', 'config')->name('admin.sales.booking_product.config');

        Route::get('slots/{productId}', 'slots')->name('admin.sales.booking_product.slots');
    });

    Route::controller(CartController::class)->prefix('cart')->group(function (): void {
        Route::get('{id}', 'index')->name('admin.sales.cart.index');

        Route::post('create', 'store')->name('admin.sales.cart.store');

        Route::post('{id}/items', 'storeItem')
            ->block()
            ->name('admin.sales.cart.items.store');

        Route::put('{id}/items', 'updateItem')
            ->block()
            ->name('admin.sales.cart.items.update');

        Route::delete('{id}/items', 'destroyItem')
            ->block()
            ->name('admin.sales.cart.items.destroy');

        Route::post('{id}/addresses', 'storeAddress')
            ->block()
            ->name('admin.sales.cart.addresses.store');

        Route::post('{id}/shipping-methods', 'storeShippingMethod')
            ->block()
            ->name('admin.sales.cart.shipping_methods.store');

        Route::post('{id}/payment-methods', 'storePaymentMethod')
            ->block()
            ->name('admin.sales.cart.payment_methods.store');

        Route::post('{id}/coupon', 'storeCoupon')
            ->block()
            ->name('admin.sales.cart.store_coupon');

        Route::delete('{id}/coupon', 'destroyCoupon')
            ->block()
            ->name('admin.sales.cart.remove_coupon');
    });

    Route::controller(BookingController::class)->prefix('bookings')->group(function (): void {
        Route::get('', 'index')->name('admin.sales.bookings.index');

        Route::get('get', 'get')->name('admin.sales.bookings.get');
    });

    /**
     * RMA routes.
     */
    Route::prefix('rma')->group(function (): void {
        /**
         * Request routes.
         */
        Route::controller(RequestController::class)->prefix('requests')->group(function (): void {
            Route::get('', 'index')->name('admin.sales.rma.requests.index');

            Route::get('view/{id}', 'view')->name('admin.sales.rma.requests.view');

            Route::get('create', 'create')->name('admin.sales.rma.requests.create');

            Route::post('store', 'store')->name('admin.sales.rma.requests.store');

            Route::get('get-order-items/{orderId}', 'getOrderItems')->name('admin.sales.rma.requests.get_order_items');

            Route::get('get-resolution-reasons/{resolutionType}', 'getResolutionReasons')->name('admin.sales.rma.requests.get_resolution_reasons');

            Route::post('update-status/{id}', 'updateStatus')->name('admin.sales.rma.requests.update_status');

            Route::post('reopen/{id}', 'reOpenRequest')->name('admin.sales.rma.requests.re_open');

            Route::get('get-messages', 'getMessages')->name('admin.sales.rma.requests.get_messages');

            Route::get('attachments/{id}', 'downloadAttachment')->name('admin.sales.rma.requests.attachment');

            Route::get('images/{id}', 'showImage')->name('admin.sales.rma.requests.image');

            Route::post('send-message', 'sendMessage')->name('admin.sales.rma.requests.send_message');
        });

        /**
         * Reason routes.
         */
        Route::controller(ReasonController::class)->prefix('reasons')->group(function (): void {
            Route::get('', 'index')->name('admin.sales.rma.reasons.index');

            Route::post('store', 'store')->name('admin.sales.rma.reasons.store');

            Route::get('edit/{id}', 'edit')->name('admin.sales.rma.reasons.edit');

            Route::put('update/{id}', 'update')->name('admin.sales.rma.reasons.update');

            Route::delete('delete/{id}', 'destroy')->name('admin.sales.rma.reasons.delete');

            Route::post('mass-update', 'massUpdate')->name('admin.sales.rma.reasons.mass_update');

            Route::post('mass-delete', 'massDestroy')->name('admin.sales.rma.reasons.mass_delete');
        });

        /**
         * Status routes.
         */
        Route::controller(StatusController::class)->prefix('rma-status')->group(function (): void {
            Route::get('', 'index')->name('admin.sales.rma.statuses.index');

            Route::post('store', 'store')->name('admin.sales.rma.statuses.store');

            Route::get('edit/{id}', 'edit')->name('admin.sales.rma.statuses.edit');

            Route::put('update/{id}', 'update')->name('admin.sales.rma.statuses.update');

            Route::delete('delete/{id}', 'destroy')->name('admin.sales.rma.statuses.delete');

            Route::post('mass-update', 'massUpdate')->name('admin.sales.rma.statuses.mass_update');

            Route::post('mass-delete', 'massDestroy')->name('admin.sales.rma.statuses.mass_delete');
        });

        /**
         * Rules routes.
         */
        Route::controller(RulesController::class)->prefix('rules')->group(function (): void {
            Route::get('', 'index')->name('admin.sales.rma.rules.index');

            Route::post('store', 'store')->name('admin.sales.rma.rules.store');

            Route::get('edit/{id}', 'edit')->name('admin.sales.rma.rules.edit');

            Route::put('update/{id}', 'update')->name('admin.sales.rma.rules.update');

            Route::delete('delete/{id}', 'destroy')->name('admin.sales.rma.rules.delete');

            Route::post('mass-update', 'massUpdate')->name('admin.sales.rma.rules.mass_update');

            Route::post('mass-delete', 'massDestroy')->name('admin.sales.rma.rules.mass_delete');
        });

        /**
         * Custom field routes.
         */
        Route::controller(CustomFieldController::class)->prefix('custom-fields')->group(function (): void {
            Route::get('', 'index')->name('admin.sales.rma.custom_fields.index');

            Route::get('create', 'create')->name('admin.sales.rma.custom_fields.create');

            Route::post('store', 'store')->name('admin.sales.rma.custom_fields.store');

            Route::get('edit/{id}', 'edit')->name('admin.sales.rma.custom_fields.edit');

            Route::post('update/{id}', 'update')->name('admin.sales.rma.custom_fields.update');

            Route::delete('delete/{id}', 'destroy')->name('admin.sales.rma.custom_fields.delete');

            Route::post('mass-update', 'massUpdate')->name('admin.sales.rma.custom_fields.mass_update');

            Route::post('mass-delete', 'massDestroy')->name('admin.sales.rma.custom_fields.mass_delete');
        });
    });

    /**
     * EU Withdrawal routes (Directive (EU) 2023/2673, Art. 11a).
     */
    Route::controller(EUWithdrawalController::class)->prefix('eu-withdrawals')->group(function (): void {
        Route::get('', 'index')->name('admin.sales.eu_withdrawals.index');

        Route::get('{id}', 'view')->name('admin.sales.eu_withdrawals.view');

        Route::post('{id}/decline', 'decline')->name('admin.sales.eu_withdrawals.decline');

        Route::post('{id}/mark-refunded', 'markRefunded')->name('admin.sales.eu_withdrawals.mark_refunded');

        Route::post('{id}/resend-confirmation', 'resendConfirmation')->name('admin.sales.eu_withdrawals.resend_confirmation');
    });
});
