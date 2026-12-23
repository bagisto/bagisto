<?php

use Webkul\Product\Models\Product;
use Webkul\Sales\Models\OrderItem;
use Webkul\Sales\Repositories\OrderItemRepository;
use Webkul\Sales\Repositories\OrderRepository;

/**
 * An order item for three units of a product holding ten in stock.
 */
function orderItemForThreeOfTen(): OrderItem
{
    $product = test()->setProductStock(test()->createSimpleProduct(), 10);

    $item = test()->createOrder(items: [['product' => $product, 'qty_ordered' => 3]])->items->first();

    app(OrderItemRepository::class)->manageInventory($item);

    return $item;
}

/**
 * The quantity a product holds across its inventory sources.
 */
function stockOnHand(Product $product): int
{
    return (int) $product->inventories()->sum('qty');
}

// ============================================================================
// Simple Items
// ============================================================================

it('should leave the stock alone when the canceled units were never shipped', function (array $shipments): void {
    $item = orderItemForThreeOfTen();

    $this->invoiceOrder($item->order, [$item->id => 2]);

    foreach ($shipments as $quantity) {
        $this->shipOrder($item->order->refresh(), [$item->id => $quantity]);
    }

    $stockAfterShipping = 10 - array_sum($shipments);

    expect(stockOnHand($item->product))->toBe($stockAfterShipping);

    app(OrderRepository::class)->cancel($item->order->refresh());

    expect((int) $item->refresh()->qty_canceled)->toBe(1)
        ->and(stockOnHand($item->product))->toBe($stockAfterShipping);
})->with([
    'fewer units shipped than invoiced' => [[1]],
    'the invoiced units shipped together' => [[2]],
    'the invoiced units shipped apart' => [[1, 1]],
]);

it('should return the units shipped without an invoice when the order is canceled', function (array $shipments): void {
    $item = orderItemForThreeOfTen();

    $this->invoiceOrder($item->order, [$item->id => 1]);

    foreach ($shipments as $quantity) {
        $this->shipOrder($item->order->refresh(), [$item->id => $quantity]);
    }

    app(OrderRepository::class)->cancel($item->order->refresh());

    expect(stockOnHand($item->product))->toBe(9);
})->with([
    'in one shipment' => [[3]],
    'in several shipments' => [[1, 2]],
]);

// ============================================================================
// Configurable Items
// ============================================================================

it('should return only the shipped units of a variant when the order is canceled', function (): void {
    $product = $this->createConfigurableProduct();

    $variant = $this->setProductStock($product->variants->first(), 10);

    $order = $this->createOrder(items: [['product' => $product, 'qty_ordered' => 3]]);

    $item = $order->items->first();

    $this->createOrderItem($order, ['product' => $variant, 'parent_id' => $item->id, 'qty_ordered' => 0]);

    app(OrderItemRepository::class)->manageInventory($item->refresh());

    $this->shipOrder($order->refresh(), [$item->id => 1]);

    expect(stockOnHand($variant))->toBe(9);

    app(OrderRepository::class)->cancel($order->refresh());

    expect(stockOnHand($variant))->toBe(10);
});
