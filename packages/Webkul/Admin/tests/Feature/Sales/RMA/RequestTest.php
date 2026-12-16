<?php

use Illuminate\Support\Facades\Mail;
use Webkul\RMA\Enums\DefaultRMAResolution;
use Webkul\RMA\Enums\DefaultRMAStatusEnum;
use Webkul\RMA\Models\RMA;
use Webkul\RMA\Models\RMAItem;
use Webkul\RMA\Models\RMAReason;
use Webkul\Sales\Models\Order;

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
 * What the admin's create request form posts to cancel the given quantity of an order's item.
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

it('should create a return request for an item of the order', function () {
    $this->loginAsAdmin();

    $order = returnableOrder();

    $orderItem = $order->items->first();

    $response = postJson(route('admin.sales.rma.requests.store'), rmaRequestPayload($order, $orderItem->id, 2))->assertOk();

    $rma = RMA::query()->where('order_id', $order->id)->sole();

    $response->assertJsonPath('redirect_url', route('admin.sales.rma.requests.view', $rma->id));

    expect($rma->item->order_item_id)->toBe($orderItem->id)
        ->and((int) $rma->item->quantity)->toBe(2);
});

it('should refuse more of an item than the requests already made leave of it', function () {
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

it('should refuse an item that belongs to another order', function () {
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

it('should change only the status of a request, whatever else is posted with it', function () {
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

it('should refuse a status that does not exist', function () {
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
