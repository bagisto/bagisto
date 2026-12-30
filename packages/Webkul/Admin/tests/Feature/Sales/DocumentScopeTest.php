<?php

use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Webkul\Sales\Repositories\RefundRepository;

use function Pest\Laravel\post;

/**
 * The fields the refund form posts alongside the quantities.
 *
 * @return array<string, array<string, mixed[]|float|int>>
 */
function scopedRefundPayload(array $items, float $shipping = 0): array
{
    return [
        'refund' => [
            'items' => $items,
            'shipping' => $shipping,
            'adjustment_refund' => 0,
            'adjustment_fee' => 0,
        ],
    ];
}

// ============================================================================
// Items Of Another Order
// ============================================================================

it('should refuse to invoice an item that belongs to another order', function (): void {
    $this->loginAsAdmin();

    $order = $this->createOrder();
    $other = $this->createOrder();

    post(route('admin.sales.invoices.store', $order->id), [
        'invoice' => ['items' => [$other->items->first()->id => 1]],
    ]);

    expect($order->invoices()->count())->toBe(0)
        ->and($other->invoices()->count())->toBe(0);
});

it('should refuse to ship an item that belongs to another order', function (): void {
    $this->loginAsAdmin();

    $order = $this->createOrder();
    $other = $this->createOrder();

    $this->invoiceOrder($order);

    post(route('admin.sales.shipments.store', $order->id), [
        'shipment' => [
            'source' => $this->defaultInventorySourceId(),
            'items' => [$other->items->first()->id => [$this->defaultInventorySourceId() => 1]],
        ],
    ])->assertSessionHas('error');

    expect($order->shipments()->count())->toBe(0)
        ->and($other->shipments()->count())->toBe(0);
});

it('should refuse to refund an item that belongs to another order', function (): void {
    $this->loginAsAdmin();

    $order = $this->createOrder();
    $other = $this->createOrder();

    $this->invoiceOrder($order);

    post(route('admin.sales.refunds.store', $order->id), scopedRefundPayload([$other->items->first()->id => 1]))
        ->assertSessionHas('error');

    expect($order->refunds()->count())->toBe(0)
        ->and($other->refunds()->count())->toBe(0);
});

it('should refuse to refund an item of another order that is itself refundable', function (): void {
    $this->loginAsAdmin();

    $order = $this->createOrder();
    $other = $this->createOrder();

    $this->invoiceOrder($order);
    $this->invoiceOrder($other);

    $foreignItem = $other->refresh()->items->first();

    post(route('admin.sales.refunds.store', $order->id), scopedRefundPayload([$foreignItem->id => 1]))
        ->assertSessionHas('error');

    expect($order->refunds()->count())->toBe(0)
        ->and($other->refunds()->count())->toBe(0)
        ->and((float) $foreignItem->refresh()->qty_refunded)->toBe(0.0);
});

// ============================================================================
// Refunded Shipping
// ============================================================================

it('should refuse to refund more shipping than the order was invoiced', function (): void {
    $this->loginAsAdmin();

    $order = $this->createOrder();

    $this->invoiceOrder($order);

    $invoiced = (float) $order->refresh()->base_shipping_invoiced;

    post(route('admin.sales.refunds.store', $order->id), scopedRefundPayload(
        [$order->items->first()->id => 1],
        $invoiced + 1000,
    ))->assertSessionHasErrors('refund.shipping');

    expect($order->refunds()->count())->toBe(0);
});

it('should not refund the shipping again for a refund checked before an earlier one was saved', function (): void {
    Mail::fake();

    $order = $this->createOrder(['shipping_amount' => 10, 'base_shipping_amount' => 10]);

    $this->invoiceOrder($order);

    $payload = array_merge(scopedRefundPayload([$order->items->first()->id => 0], 10), ['order_id' => $order->id]);

    app(RefundRepository::class)->create($payload);

    $second = app(RefundRepository::class)->create($payload);

    expect((float) $second->base_shipping_amount)->toBe(0.0)
        ->and((float) $order->refresh()->base_shipping_refunded)->toBe(10.0);
});

// ============================================================================
// Taking Turns
// ============================================================================

it('should make a second submission wait for the first within one admin session', function (string $route): void {
    expect(Route::getRoutes()->getByName($route)->locksFor())->not->toBeNull();
})->with([
    'admin.sales.invoices.store',
    'admin.sales.shipments.store',
    'admin.sales.refunds.store',
]);
