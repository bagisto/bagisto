<?php

use Illuminate\Support\Facades\Mail;
use Webkul\RMA\Enums\DefaultRMAResolution;
use Webkul\RMA\Enums\DefaultRMAStatusEnum;
use Webkul\RMA\Models\RMA;
use Webkul\RMA\Models\RMAItem;
use Webkul\RMA\Models\RMAReason;
use Webkul\Sales\Models\Order;
use Webkul\Sales\Models\Refund;
use Webkul\Sales\Repositories\RefundRepository;

use function Pest\Laravel\postJson;

/**
 * An order for four units of a product, still inside its return window.
 */
function returnableOrder(): Order
{
    return test()->createOrder(items: [[
        'product' => test()->createSimpleProduct(),
        'qty_ordered' => 4,
        'rma_return_period' => 30,
    ]]);
}

/**
 * An invoiced order for three units at 50.00, still inside its return window.
 */
function invoicedReturnableOrder(): Order
{
    $order = test()->createOrder(items: [[
        'product' => test()->createSimpleProduct(),
        'qty_ordered' => 3,
        'price' => 50,
        'rma_return_period' => 30,
    ]]);

    test()->invoiceOrder($order);

    return $order->refresh()->load('items');
}

/**
 * Refund units of the order's item directly through the repository, with the given adjustment refund.
 */
function refundOrderItems(Order $order, int $quantity, float $adjustmentRefund): Refund
{
    return app(RefundRepository::class)->create([
        'order_id' => $order->id,
        'refund' => [
            'items' => [$order->items->first()->id => $quantity],
            'shipping' => 0,
            'adjustment_refund' => $adjustmentRefund,
            'adjustment_fee' => 0,
        ],
    ]);
}

/**
 * A pending return request for the given quantity of the order's item.
 */
function receivedPackageRequest(Order $order, int $quantity): RMA
{
    $rma = RMA::query()->create([
        'order_id' => $order->id,
        'rma_status_id' => DefaultRMAStatusEnum::PENDING->value,
    ]);

    RMAItem::query()->create([
        'rma_id' => $rma->id,
        'order_item_id' => $order->items->first()->id,
        'quantity' => $quantity,
    ]);

    return $rma;
}

/**
 * What the admin's create request form posts to cancel the given quantity of an order's item.
 *
 * @return array<string, mixed>
 */
function rmaRequestPayload(Order $order, int $orderItemId, int $quantity): array
{
    return [
        'order_id' => $order->id,
        'order_item_id' => $orderItemId,
        'rma_qty' => $quantity,
        'resolution_type' => DefaultRMAResolution::CANCEL_ITEMS->value,
        'rma_reason_id' => RMAReason::query()->create(['title' => 'Ordered by mistake', 'status' => 1, 'position' => 1])->id,
    ];
}

// ============================================================================
// Store
// ============================================================================

it('should create a return request for an item of the order', function (): void {
    $this->loginAsAdmin();

    $order = returnableOrder();

    $orderItem = $order->items->first();

    $response = postJson(route('admin.sales.rma.requests.store'), rmaRequestPayload($order, $orderItem->id, 2))->assertOk();

    $rma = RMA::query()->where('order_id', $order->id)->sole();

    $response->assertJsonPath('redirect_url', route('admin.sales.rma.requests.view', $rma->id));

    expect($rma->item->order_item_id)->toBe($orderItem->id)
        ->and((int) $rma->item->quantity)->toBe(2);
});

it('should refuse more of an item than the requests already made leave of it', function (): void {
    $this->loginAsAdmin();

    $order = returnableOrder();

    $orderItem = $order->items->first();

    $payload = rmaRequestPayload($order, $orderItem->id, 2);

    RMAItem::query()->create([
        'rma_id' => RMA::query()->create(['order_id' => $order->id, 'rma_status_id' => DefaultRMAStatusEnum::PENDING->value])->id,
        'rma_reason_id' => $payload['rma_reason_id'],
        'order_item_id' => $orderItem->id,
        'quantity' => 3,
        'resolution' => DefaultRMAResolution::CANCEL_ITEMS->value,
    ]);

    postJson(route('admin.sales.rma.requests.store'), $payload)
        ->assertUnprocessable()
        ->assertJsonValidationErrorFor('rma_qty');

    expect((int) RMAItem::query()->where('order_item_id', $orderItem->id)->sum('quantity'))->toBe(3);
});

it('should refuse an item that belongs to another order', function (): void {
    $this->loginAsAdmin();

    $order = returnableOrder();

    $otherOrderItem = returnableOrder()->items->first();

    postJson(route('admin.sales.rma.requests.store'), rmaRequestPayload($order, $otherOrderItem->id, 1))
        ->assertOk()
        ->assertJsonPath('redirect_url', route('admin.sales.rma.requests.create'));

    expect(RMA::query()->where('order_id', $order->id)->exists())->toBeFalse();
});

// ============================================================================
// Update Status
// ============================================================================

it('should change only the status of a request, whatever else is posted with it', function (): void {
    Mail::fake();

    $this->loginAsAdmin();

    $order = returnableOrder();

    $rma = RMA::query()->create([
        'order_id' => $order->id,
        'rma_status_id' => DefaultRMAStatusEnum::PENDING->value,
        'information' => 'Arrived damaged',
    ]);

    postJson(route('admin.sales.rma.requests.update_status', $rma->id), [
        'rma_status_id' => DefaultRMAStatusEnum::ACCEPT->value,
        'order_id' => returnableOrder()->id,
        'information' => 'Rewritten',
    ])->assertOk();

    expect($rma->fresh())
        ->rma_status_id->toBe(DefaultRMAStatusEnum::ACCEPT->value)
        ->order_id->toBe($order->id)
        ->information->toBe('Arrived damaged');
});

it('should refuse a status that does not exist', function (): void {
    $this->loginAsAdmin();

    $rma = RMA::query()->create([
        'order_id' => returnableOrder()->id,
        'rma_status_id' => DefaultRMAStatusEnum::PENDING->value,
    ]);

    postJson(route('admin.sales.rma.requests.update_status', $rma->id), ['rma_status_id' => 999999])
        ->assertUnprocessable()
        ->assertJsonValidationErrorFor('rma_status_id');

    expect($rma->fresh()->rma_status_id)->toBe(DefaultRMAStatusEnum::PENDING->value);
});

// ============================================================================
// Received Package
// ============================================================================

it('should refund a returned item after an earlier refund carried an adjustment', function (): void {
    Mail::fake();

    $this->loginAsAdmin();

    $order = invoicedReturnableOrder();

    refundOrderItems($order, 1, 5);

    $rma = receivedPackageRequest($order, 1);

    postJson(route('admin.sales.rma.requests.update_status', $rma->id), [
        'rma_status_id' => DefaultRMAStatusEnum::RECEIVED_PACKAGE->value,
    ])
        ->assertOk()
        ->assertJsonMissingPath('error');

    expect(Refund::query()->where('order_id', $order->id)->latest('id')->firstOrFail()->base_grand_total)->toBePrice(50)
        ->and($rma->fresh()->rma_status_id)->toBe(DefaultRMAStatusEnum::RECEIVED_PACKAGE->value);
});

it('should refuse the refund for a returned item once the invoiced amount is used up', function (): void {
    Mail::fake();

    $this->loginAsAdmin();

    $order = invoicedReturnableOrder();

    $earlierRefund = refundOrderItems($order, 2, 50);

    $rma = receivedPackageRequest($order, 1);

    postJson(route('admin.sales.rma.requests.update_status', $rma->id), [
        'rma_status_id' => DefaultRMAStatusEnum::RECEIVED_PACKAGE->value,
    ])->assertJsonPath('error', trans('admin::app.sales.rma.all-rma.view.refund-failed'));

    expect(Refund::query()->where('order_id', $order->id)->pluck('id')->all())->toBe([$earlierRefund->id])
        ->and($rma->fresh()->rma_status_id)->toBe(DefaultRMAStatusEnum::PENDING->value);
});

it('should refund no more of a discounted shipping amount for a returned item than the customer paid', function (): void {
    Mail::fake();

    $this->loginAsAdmin();

    $order = $this->createOrder([
        'sub_total' => 100,
        'base_sub_total' => 100,
        'shipping_amount' => 20,
        'base_shipping_amount' => 20,
        'shipping_discount_amount' => 10,
        'base_shipping_discount_amount' => 10,
        'shipping_tax_amount' => 1,
        'base_shipping_tax_amount' => 1,
        'discount_amount' => 10,
        'base_discount_amount' => 10,
        'tax_amount' => 1,
        'base_tax_amount' => 1,
        'grand_total' => 111,
        'base_grand_total' => 111,
    ], [[
        'product' => $this->createSimpleProduct(),
        'qty_ordered' => 2,
        'price' => 50,
        'rma_return_period' => 30,
    ]]);

    $this->invoiceOrder($order);

    $rma = receivedPackageRequest($order->refresh()->load('items'), 1);

    postJson(route('admin.sales.rma.requests.update_status', $rma->id), [
        'rma_status_id' => DefaultRMAStatusEnum::RECEIVED_PACKAGE->value,
        'shipping' => 20,
    ])
        ->assertOk()
        ->assertJsonMissingPath('error');

    $refund = Refund::query()->where('order_id', $order->id)->sole();

    expect($refund->base_shipping_amount)->toBePrice(10)
        ->and($refund->base_shipping_tax_amount)->toBePrice(1)
        ->and($refund->base_grand_total)->toBePrice(61);
});
