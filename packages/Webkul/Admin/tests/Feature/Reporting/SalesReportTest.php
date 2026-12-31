<?php

use Carbon\Carbon;
use Webkul\Admin\Helpers\Reporting\Cart as CartReporting;
use Webkul\Checkout\Models\Cart;
use Webkul\Checkout\Models\CartItem;
use Webkul\Core\Models\Channel;
use Webkul\Customer\Models\Customer;
use Webkul\Product\Models\Product;
use Webkul\Sales\Repositories\RefundRepository;

use function Pest\Laravel\get;

/**
 * Create carts of 10.00 in the channel at the given moment, left behind by the customer or ordered.
 */
function createCartsAt(Channel $channel, string $createdAt, int $abandoned, int $ordered = 0): void
{
    foreach ([[$abandoned, 1], [$ordered, 0]] as [$count, $isActive]) {
        Cart::factory()->count($count)->create([
            'channel_id' => $channel->id,
            'is_active' => $isActive,
            'base_grand_total' => 10,
            'created_at' => $createdAt,
        ]);
    }
}

/**
 * Create an abandoned cart of the given total in the channel, holding one unit of the product.
 */
function createAbandonedCartOf(Product $product, Channel $channel, string $createdAt, float $total): void
{
    $cart = Cart::factory()->create([
        'channel_id' => $channel->id,
        'is_active' => 1,
        'base_grand_total' => $total,
        'created_at' => $createdAt,
    ]);

    CartItem::factory()->create([
        'cart_id' => $cart->id,
        'product_id' => $product->id,
        'sku' => $product->sku,
        'name' => $product->name,
        'type' => $product->type,
    ]);
}

// ============================================================================
// Index
// ============================================================================

it('should return the sales reporting index page', function (): void {
    $this->loginAsAdmin();

    get(route('admin.reporting.sales.index'))
        ->assertOk()
        ->assertSeeText(trans('admin::app.reporting.sales.index.title'))
        ->assertSeeText(trans('admin::app.reporting.sales.index.refunds'))
        ->assertSeeText(trans('admin::app.reporting.sales.index.total-sales'));
});

it('should deny guest access to the sales reporting page', function (): void {
    get(route('admin.reporting.sales.index'))
        ->assertRedirect(route('admin.session.create'));
});

// ============================================================================
// Stats
// ============================================================================

it('should return total sales stats', function (): void {
    $channel = Channel::factory()->create();

    $order = $this->createOrder(['channel_id' => $channel->id], [['price' => 100]]);

    $this->invoiceOrder($order);

    $this->loginAsAdmin();

    $response = get(route('admin.reporting.sales.stats', ['type' => 'total-sales', 'channel' => $channel->code]))
        ->assertOk()
        ->assertJsonPath('statistics.sales.previous', 0)
        ->assertJsonPath('statistics.sales.progress', 100)
        ->assertJsonPath('statistics.sales.formatted_total', core()->formatBasePrice(100));

    expect($response->json('statistics.sales.current'))->toBePrice(100)
        ->and(collect($response->json('statistics.over_time.current'))->sum('count'))->toBe(1)
        ->and(collect($response->json('statistics.over_time.current'))->sum('total'))->toBePrice(100);
});

it('should return abandoned carts stats', function (): void {
    $channel = Channel::factory()->create();

    $product = $this->createSimpleProduct();

    $customer = Customer::factory()->create();

    $cart = Cart::factory()->create([
        'channel_id' => $channel->id,
        'customer_id' => $customer->id,
        'customer_first_name' => $customer->first_name,
        'customer_last_name' => $customer->last_name,
        'customer_email' => $customer->email,
        'is_guest' => false,
        'is_active' => 1,
        'created_at' => Carbon::now()->subMonth()->toDateString(),
    ]);

    CartItem::factory()->create([
        'cart_id' => $cart->id,
        'product_id' => $product->id,
        'sku' => $product->sku,
        'quantity' => 1,
        'name' => $product->name,
        'price' => $product->price,
        'base_price' => $product->price,
        'total' => $product->price,
        'base_total' => $product->price,
        'weight' => $product->weight ?? 0,
        'type' => $product->type,
    ]);

    $this->loginAsAdmin();

    get(route('admin.reporting.sales.stats', [
        'start' => Carbon::now()->subMonth()->toDateString(),
        'type' => 'abandoned-carts',
        'channel' => $channel->code,
    ]))
        ->assertOk()
        ->assertJsonPath('statistics.carts.current', 1)
        ->assertJsonPath('statistics.carts.progress', 100)
        ->assertJsonCount(1, 'statistics.products')
        ->assertJsonPath('statistics.products.0.id', $product->id)
        ->assertJsonPath('statistics.products.0.count', 1);
});

it('should keep the reporting window intact while working out the abandoned cart figures', function (): void {
    $channel = Channel::factory()->create();

    Cart::factory()->create([
        'channel_id' => $channel->id,
        'is_active' => true,
        'created_at' => now()->subDays(3),
    ]);

    $reporting = app(CartReporting::class)->setChannel($channel->code);

    $endDate = $reporting->getEndDate()->copy();

    expect($reporting->getTotalAbandonedCartRate($reporting->getStartDate(), $reporting->getEndDate()))->toBe(100.0)
        ->and($reporting->getTotalAbandonedCartRateProgress()['current'])->toBe(100.0)
        ->and($reporting->getTotalAbandonedCartsProgress()['current'])->toBe(1)
        ->and($reporting->getEndDate()->equalTo($endDate))->toBeTrue();
});

it('should count every guest cart without an email as its own visitor in the purchase funnel', function (): void {
    $channel = Channel::factory()->create();

    $customer = Customer::factory()->create();

    Cart::factory()->count(3)->create(['channel_id' => $channel->id, 'customer_email' => null]);

    Cart::factory()->count(2)->create(['channel_id' => $channel->id, 'customer_email' => 'guest@example.com']);

    Cart::factory()->count(2)->create([
        'channel_id' => $channel->id,
        'customer_id' => $customer->id,
        'customer_email' => $customer->email,
        'is_guest' => 0,
    ]);

    $this->createGuestOrder(['channel_id' => $channel->id, 'customer_email' => 'guest@example.com']);

    $this->loginAsAdmin();

    $response = get(route('admin.reporting.sales.stats', ['type' => 'purchase-funnel', 'channel' => $channel->code]))
        ->assertOk()
        ->assertJsonPath('statistics.carts.total', 5)
        ->assertJsonPath('statistics.orders.total', 1);

    expect($response->json('statistics.orders.progress'))->toEqual(20);
});

it('should return total orders stats', function (): void {
    $channel = Channel::factory()->create();

    $this->createOrder(['channel_id' => $channel->id]);
    $this->createOrder(['channel_id' => $channel->id]);

    $this->loginAsAdmin();

    $response = get(route('admin.reporting.sales.stats', ['type' => 'total-orders', 'channel' => $channel->code]))
        ->assertOk()
        ->assertJsonPath('statistics.orders.previous', 0)
        ->assertJsonPath('statistics.orders.current', 2)
        ->assertJsonPath('statistics.orders.progress', 100);

    expect(collect($response->json('statistics.over_time.current'))->sum('count'))->toBe(2);
});

it('should return average sales stats', function (): void {
    $channel = Channel::factory()->create();

    $this->invoiceOrder($this->createOrder(['channel_id' => $channel->id], [['price' => 100]]));
    $this->invoiceOrder($this->createOrder(['channel_id' => $channel->id], [['price' => 300]]));

    $this->loginAsAdmin();

    $response = get(route('admin.reporting.sales.stats', ['type' => 'average-sales', 'channel' => $channel->code]))
        ->assertOk()
        ->assertJsonPath('statistics.sales.progress', 100)
        ->assertJsonPath('statistics.sales.formatted_total', core()->formatBasePrice(200));

    expect($response->json('statistics.sales.current'))->toBePrice(200)
        ->and(collect($response->json('statistics.over_time.current'))->sum('count'))->toBe(2);
});

it('should return shipping collected stats', function (): void {
    $channel = Channel::factory()->create();

    $order = $this->createOrder([
        'channel_id' => $channel->id,
        'shipping_amount' => 10,
        'base_shipping_amount' => 10,
    ]);

    $this->invoiceOrder($order);

    $this->loginAsAdmin();

    $response = get(route('admin.reporting.sales.stats', ['type' => 'shipping-collected', 'channel' => $channel->code]))
        ->assertOk()
        ->assertJsonPath('statistics.shipping_collected.progress', 100)
        ->assertJsonPath('statistics.shipping_collected.formatted_total', core()->formatBasePrice(10))
        ->assertJsonCount(1, 'statistics.top_methods')
        ->assertJsonPath('statistics.top_methods.0.title', $order->shipping_title);

    expect($response->json('statistics.shipping_collected.current'))->toBePrice(10)
        ->and($response->json('statistics.top_methods.0.total'))->toBePrice(10);
});

it('should return tax collected stats', function (): void {
    $channel = Channel::factory()->create();

    $order = $this->createOrder(['channel_id' => $channel->id], [['tax_amount' => 5, 'base_tax_amount' => 5]]);

    $this->invoiceOrder($order);

    $this->loginAsAdmin();

    $response = get(route('admin.reporting.sales.stats', ['type' => 'tax-collected', 'channel' => $channel->code]))
        ->assertOk()
        ->assertJsonPath('statistics.tax_collected.progress', 100)
        ->assertJsonPath('statistics.tax_collected.formatted_total', core()->formatBasePrice(5));

    expect($response->json('statistics.tax_collected.current'))->toBePrice(5);
});

it('should return refunds stats', function (): void {
    $channel = Channel::factory()->create();

    $order = $this->createOrder(['channel_id' => $channel->id], [['price' => 100]]);

    $this->invoiceOrder($order);

    app(RefundRepository::class)->create([
        'order_id' => $order->id,
        'refund' => [
            'items' => [$order->items->first()->id => 1],
            'shipping' => 0,
            'adjustment_refund' => 0,
            'adjustment_fee' => 0,
        ],
    ]);

    $this->loginAsAdmin();

    $response = get(route('admin.reporting.sales.stats', ['type' => 'refunds', 'channel' => $channel->code]))
        ->assertOk()
        ->assertJsonPath('statistics.refunds.progress', 100)
        ->assertJsonPath('statistics.refunds.formatted_total', core()->formatBasePrice(100));

    expect($response->json('statistics.refunds.current'))->toBePrice(100);
});

it('should return top payment methods stats', function (): void {
    $channel = Channel::factory()->create();

    $this->createOrder(['channel_id' => $channel->id, 'payment_method' => 'cashondelivery']);
    $this->createOrder(['channel_id' => $channel->id, 'payment_method' => 'cashondelivery']);
    $this->createOrder(['channel_id' => $channel->id, 'payment_method' => 'moneytransfer']);

    $this->loginAsAdmin();

    get(route('admin.reporting.sales.stats', ['type' => 'top-payment-methods', 'channel' => $channel->code]))
        ->assertOk()
        ->assertJsonCount(2, 'statistics')
        ->assertJsonPath('statistics.0.method', 'cashondelivery')
        ->assertJsonPath('statistics.0.total', 2)
        ->assertJsonPath('statistics.1.method', 'moneytransfer')
        ->assertJsonPath('statistics.1.total', 1);
});

// ============================================================================
// Abandoned Carts
// ============================================================================

it('should count the abandoned carts of every day of a past period', function (string $start, string $end, int $abandoned): void {
    $this->travelTo('2026-03-18 12:00:00');

    $channel = Channel::factory()->create();

    foreach (Carbon::parse($start)->daysUntil($end) as $day) {
        createCartsAt($channel, $day->format('Y-m-d 12:00:00'), abandoned: 6, ordered: 4);
    }

    createCartsAt($channel, Carbon::parse($end)->addDay()->format('Y-m-d 00:00:00'), abandoned: 1);

    $this->loginAsAdmin();

    $response = get(route('admin.reporting.sales.stats', [
        'type' => 'abandoned-carts',
        'channel' => $channel->code,
        'start' => $start,
        'end' => $end,
    ]))
        ->assertOk()
        ->assertJsonPath('statistics.carts.current', $abandoned)
        ->assertJsonPath('statistics.sales.formatted_total', core()->formatBasePrice($abandoned * 10));

    expect($response->json('statistics.rate.current'))->toEqual(60);
})->with([
    'a week' => ['2026-03-02', '2026-03-08', 42],
    'two days' => ['2026-03-07', '2026-03-08', 12],
    'one day' => ['2026-03-08', '2026-03-08', 6],
]);

it('should compare the abandoned carts with every day of the previous period', function (): void {
    $this->travelTo('2026-03-18 12:00:00');

    $channel = Channel::factory()->create();

    createCartsAt($channel, '2026-02-22 23:59:59', abandoned: 1);
    createCartsAt($channel, '2026-02-23 00:00:00', abandoned: 1, ordered: 4);
    createCartsAt($channel, '2026-03-01 23:59:59', abandoned: 2, ordered: 3);
    createCartsAt($channel, '2026-03-02 00:00:00', abandoned: 6, ordered: 4);

    $this->loginAsAdmin();

    $response = get(route('admin.reporting.sales.stats', [
        'type' => 'abandoned-carts',
        'channel' => $channel->code,
        'start' => '2026-03-02',
        'end' => '2026-03-08',
    ]))
        ->assertOk()
        ->assertJsonPath('statistics.carts.previous', 3)
        ->assertJsonPath('statistics.carts.current', 6)
        ->assertJsonPath('statistics.sales.previous', 30)
        ->assertJsonPath('statistics.sales.current', 60);

    expect($response->json('statistics.rate.previous'))->toEqual(30)
        ->and($response->json('statistics.rate.current'))->toEqual(60)
        ->and($response->json('statistics.rate.progress'))->toEqual(100);
});

it('should leave out the abandoned carts younger than two days', function (string $end): void {
    $this->travelTo('2026-03-18 12:00:00');

    $channel = Channel::factory()->create();

    foreach (['2026-03-15 12:00:00', '2026-03-16 12:00:00', '2026-03-16 12:00:01', '2026-03-17 12:00:00'] as $createdAt) {
        createAbandonedCartOf($this->createSimpleProduct(), $channel, $createdAt, 10);
    }

    $this->loginAsAdmin();

    $response = get(route('admin.reporting.sales.stats', [
        'type' => 'abandoned-carts',
        'channel' => $channel->code,
        'start' => '2026-03-12',
        'end' => $end,
    ]))
        ->assertOk()
        ->assertJsonPath('statistics.carts.current', 2)
        ->assertJsonPath('statistics.sales.current', 20)
        ->assertJsonCount(2, 'statistics.products');

    expect($response->json('statistics.rate.current'))->toEqual(50)
        ->and($response->json('statistics.products.0.progress'))->toEqual(50);
})->with([
    'period ending today' => ['2026-03-18'],
    'period ending yesterday' => ['2026-03-17'],
]);

it('should compare a period without its youngest carts with an equally shortened previous period', function (string $start, string $end, int $abandoned): void {
    $this->travelTo('2026-03-18 12:00:00');

    $channel = Channel::factory()->create();

    foreach (Carbon::parse('2026-03-04')->daysUntil('2026-03-18') as $day) {
        createCartsAt($channel, $day->format('Y-m-d 10:00:00'), abandoned: 6, ordered: 4);
    }

    $this->loginAsAdmin();

    $response = get(route('admin.reporting.sales.stats', [
        'type' => 'abandoned-carts',
        'channel' => $channel->code,
        'start' => $start,
        'end' => $end,
    ]))
        ->assertOk()
        ->assertJsonPath('statistics.carts.current', $abandoned)
        ->assertJsonPath('statistics.carts.previous', $abandoned)
        ->assertJsonPath('statistics.sales.previous', $abandoned * 10);

    expect($response->json('statistics.carts.progress'))->toEqual(0)
        ->and($response->json('statistics.sales.progress'))->toEqual(0)
        ->and($response->json('statistics.rate.progress'))->toEqual(0);
})->with([
    'period ending today' => ['2026-03-12', '2026-03-18', 30],
    'period ending yesterday' => ['2026-03-11', '2026-03-17', 36],
]);

it('should list the abandoned products of every day of a past period', function (): void {
    $this->travelTo('2026-03-18 12:00:00');

    $channel = Channel::factory()->create();

    $shirt = $this->createSimpleProduct();
    $mug = $this->createSimpleProduct();

    createAbandonedCartOf($shirt, $channel, '2026-03-02 12:00:00', 40);
    createAbandonedCartOf($shirt, $channel, '2026-03-07 12:00:00', 40);
    createAbandonedCartOf($mug, $channel, '2026-03-08 12:00:00', 25);

    $this->loginAsAdmin();

    $response = get(route('admin.reporting.sales.stats', [
        'type' => 'abandoned-carts',
        'channel' => $channel->code,
        'start' => '2026-03-02',
        'end' => '2026-03-08',
    ]))
        ->assertOk()
        ->assertJsonPath('statistics.sales.formatted_total', core()->formatBasePrice(105))
        ->assertJsonCount(2, 'statistics.products')
        ->assertJsonPath('statistics.products.0.id', $shirt->id)
        ->assertJsonPath('statistics.products.0.count', 2)
        ->assertJsonPath('statistics.products.1.id', $mug->id)
        ->assertJsonPath('statistics.products.1.count', 1);

    expect($response->json('statistics.products.0.progress'))->toEqual(100)
        ->and($response->json('statistics.products.1.progress'))->toEqual(50);
});

// ============================================================================
// Previous Period
// ============================================================================

it('should count the previous day when the sales report covers a single day', function (): void {
    $channel = Channel::factory()->create();

    $currentDay = Carbon::parse('2026-01-15')->startOfDay();
    $previousDay = $currentDay->copy()->subDay();

    $this->createOrder(['channel_id' => $channel->id, 'created_at' => $previousDay->copy()->setTime(12, 0)]);
    $this->createOrder(['channel_id' => $channel->id, 'created_at' => $currentDay->copy()->setTime(12, 0)]);

    $this->loginAsAdmin();

    get(route('admin.reporting.sales.stats', [
        'type' => 'total-orders',
        'channel' => $channel->code,
        'start' => $currentDay->toDateString(),
        'end' => $currentDay->toDateString(),
    ]))
        ->assertOk()
        ->assertJsonPath('statistics.orders.previous', 1)
        ->assertJsonPath('statistics.orders.current', 1)
        ->assertJsonPath('date_range.previous', $previousDay->translatedFormat('d M Y').' - '.$previousDay->translatedFormat('d M Y'))
        ->assertJsonPath('date_range.current', $currentDay->translatedFormat('d M Y').' - '.$currentDay->translatedFormat('d M Y'));
});

it('should count every day of the previous period for a closed sales report range', function (): void {
    $channel = Channel::factory()->create();

    $start = Carbon::parse('2026-01-08')->startOfDay();
    $end = Carbon::parse('2026-01-14')->startOfDay();
    $firstPreviousDay = $start->copy()->subDays(7);

    $this->createOrder(['channel_id' => $channel->id, 'created_at' => $firstPreviousDay->copy()->setTime(12, 0)]);
    $this->createOrder(['channel_id' => $channel->id, 'created_at' => $start->copy()->setTime(12, 0)]);

    $this->loginAsAdmin();

    get(route('admin.reporting.sales.stats', [
        'type' => 'total-orders',
        'channel' => $channel->code,
        'start' => $start->toDateString(),
        'end' => $end->toDateString(),
    ]))
        ->assertOk()
        ->assertJsonPath('statistics.orders.previous', 1)
        ->assertJsonPath('statistics.orders.current', 1)
        ->assertJsonPath('date_range.previous', $firstPreviousDay->translatedFormat('d M Y').' - '.$start->copy()->subDay()->translatedFormat('d M Y'))
        ->assertJsonPath('date_range.current', $start->translatedFormat('d M Y').' - '.$end->translatedFormat('d M Y'));
});

// ============================================================================
// View
// ============================================================================

it('should return the sales report view page', function (): void {
    $this->loginAsAdmin();

    get(route('admin.reporting.sales.view', ['type' => 'total-sales']))
        ->assertOk();
});

// ============================================================================
// Export
// ============================================================================

it('should export the sales stats', function (): void {
    $this->loginAsAdmin();

    get(route('admin.reporting.sales.export', ['type' => 'total-sales', 'period' => 'day', 'format' => 'csv']))
        ->assertOk()
        ->assertDownload();
});
