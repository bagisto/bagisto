<?php

use Illuminate\Support\Facades\DB;
use Webkul\Product\Listeners\Order as OrderListener;
use Webkul\Product\Listeners\Refund as RefundListener;
use Webkul\Product\Models\Product;
use Webkul\Product\Models\ProductFlat;
use Webkul\Product\Models\ProductInventory;
use Webkul\Sales\Models\Refund;
use Webkul\Sales\Models\RefundItem;

/**
 * The quantities a product's listing rows hold.
 */
function listedQuantities(Product $product): array
{
    return ProductFlat::query()
        ->where('product_id', $product->id)
        ->pluck('quantity')
        ->unique()
        ->values()
        ->all();
}

/**
 * Change a product's stock without refreshing its listing, and return the new quantity.
 */
function changeStockWithoutRefresh(Product $product): int
{
    $inventory = ProductInventory::query()->where('product_id', $product->id)->firstOrFail();

    $inventory->update(['qty' => $inventory->qty + 3]);

    return $inventory->qty;
}

// ============================================================================
// Refreshing The Listing After The Sale Commits
// ============================================================================

it('should refresh the listing of an order products only once the order is committed', function (): void {
    $product = $this->createSimpleProduct();

    $order = $this->createOrder(items: [['product' => $product]]);

    $listed = listedQuantities($product);

    $stock = changeStockWithoutRefresh($product);

    DB::transaction(function () use ($order, $product, $listed): void {
        app(OrderListener::class)->afterCancelOrCreate($order);

        expect(listedQuantities($product))->toBe($listed);
    });

    expect(listedQuantities($product))->toBe([$stock]);
});

it('should refresh the listing of refunded products only once the refund is committed', function (): void {
    $product = $this->createSimpleProduct();

    $refund = (new Refund)->setRelation('items', collect([
        (new RefundItem)->forceFill(['product_id' => $product->id]),
    ]));

    $listed = listedQuantities($product);

    $stock = changeStockWithoutRefresh($product);

    DB::transaction(function () use ($refund, $product, $listed): void {
        app(RefundListener::class)->afterCreate($refund);

        expect(listedQuantities($product))->toBe($listed);
    });

    expect(listedQuantities($product))->toBe([$stock]);
});
