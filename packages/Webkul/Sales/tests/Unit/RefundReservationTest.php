<?php

use Webkul\Product\Models\Product;
use Webkul\Product\Models\ProductOrderedInventory;
use Webkul\Sales\Models\OrderItem;
use Webkul\Sales\Repositories\OrderItemRepository;
use Webkul\Sales\Repositories\RefundItemRepository;
use Webkul\Sales\Repositories\RefundRepository;

/**
 * An order item for a stocked product, with its quantity reserved as placing the order does.
 */
function reservedOrderItem(Product $product, int $quantity): OrderItem
{
    $item = test()->createOrder(items: [['product' => $product, 'qty_ordered' => $quantity]])->items->first();

    app(OrderItemRepository::class)->manageInventory($item);

    return $item;
}

/**
 * A configurable order item whose variant, holding ten in stock, carries no quantity of its own.
 */
function reservedConfigurableItem(int $quantity): OrderItem
{
    $product = test()->createConfigurableProduct();

    $variant = test()->setProductStock($product->variants->first(), 10);

    $order = test()->createOrder(items: [['product' => $product, 'qty_ordered' => $quantity]]);

    $item = $order->items->first();

    test()->createOrderItem($order, ['product' => $variant, 'parent_id' => $item->id, 'qty_ordered' => 0]);

    app(OrderItemRepository::class)->manageInventory($item->refresh());

    return $item;
}

/**
 * The quantity open orders still reserve of a product.
 */
function quantityStillReserved(Product $product): int
{
    return (int) ProductOrderedInventory::query()->where('product_id', $product->id)->sum('qty');
}

/**
 * Refund the given number of units of an order item, as the admin's refund form does.
 */
function refundUnits(OrderItem $item, int $quantity): void
{
    app(RefundRepository::class)->create([
        'order_id' => $item->order_id,
        'refund' => [
            'items' => [$item->id => $quantity],
            'shipping' => 0,
            'adjustment_refund' => 0,
            'adjustment_fee' => 0,
        ],
    ]);
}

// ============================================================================
// Simple Items
// ============================================================================

it('should keep the reservation of other orders when a shipped item is refunded', function (): void {
    $product = $this->setProductStock($this->createSimpleProduct(), 10);

    $shipped = reservedOrderItem($product, 2);

    reservedOrderItem($product, 3);

    $this->shipOrder($shipped->order);

    expect(quantityStillReserved($product))->toBe(3);

    app(RefundItemRepository::class)->returnQtyToProductInventory($shipped->refresh(), 2);

    expect(quantityStillReserved($product))->toBe(3)
        ->and((int) $product->inventories()->sum('qty'))->toBe(10);
});

it('should release only the unshipped units when a partly shipped item is refunded', function (): void {
    $product = $this->setProductStock($this->createSimpleProduct(), 10);

    $partlyShipped = reservedOrderItem($product, 3);

    reservedOrderItem($product, 4);

    $this->shipOrder($partlyShipped->order, [$partlyShipped->id => 2]);

    expect(quantityStillReserved($product))->toBe(5);

    app(RefundItemRepository::class)->returnQtyToProductInventory($partlyShipped->refresh(), 3);

    expect(quantityStillReserved($product))->toBe(4)
        ->and((int) $product->inventories()->sum('qty'))->toBe(10);
});

it('should release the whole reservation when an unshipped item is refunded', function (): void {
    $product = $this->setProductStock($this->createSimpleProduct(), 10);

    $unshipped = reservedOrderItem($product, 2);

    reservedOrderItem($product, 3);

    app(RefundItemRepository::class)->returnQtyToProductInventory($unshipped->refresh(), 2);

    expect(quantityStillReserved($product))->toBe(3)
        ->and((int) $product->inventories()->sum('qty'))->toBe(10);
});

it('should return the shipped unit to stock once the unshipped ones are refunded', function (): void {
    $product = $this->setProductStock($this->createSimpleProduct(), 10);

    $item = reservedOrderItem($product, 3);

    reservedOrderItem($product, 3);

    $this->invoiceOrder($item->order);

    $this->shipOrder($item->order->refresh(), [$item->id => 1]);

    refundUnits($item->refresh(), 2);

    expect(quantityStillReserved($product))->toBe(3)
        ->and((int) $product->inventories()->sum('qty'))->toBe(9);

    refundUnits($item->refresh(), 1);

    expect(quantityStillReserved($product))->toBe(3)
        ->and((int) $product->inventories()->sum('qty'))->toBe(10);
});

// ============================================================================
// Configurable Items
// ============================================================================

it('should return only the refunded units of a shipped variant', function (): void {
    $item = reservedConfigurableItem(3);

    $variantItem = $item->children->first();

    $this->shipOrder($item->order, [$item->id => 3]);

    expect((int) $variantItem->product->inventories()->sum('qty'))->toBe(7);

    app(RefundItemRepository::class)->returnQtyToProductInventory($variantItem->refresh(), 1);

    expect((int) $variantItem->product->inventories()->sum('qty'))->toBe(8)
        ->and(quantityStillReserved($variantItem->product))->toBe(0);
});
