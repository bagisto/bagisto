<?php

use Illuminate\Support\Facades\Event;
use Webkul\Admin\Helpers\Reporting\Product as ProductReporting;
use Webkul\Core\Models\Channel;
use Webkul\Customer\Models\Customer;
use Webkul\Inventory\Repositories\InventorySourceRepository;
use Webkul\Sales\Models\Invoice;

use function Pest\Laravel\get;

// ============================================================================
// Index
// ============================================================================

it('should return the dashboard index page', function (): void {
    $this->loginAsAdmin();

    get(route('admin.dashboard.index'))
        ->assertOk()
        ->assertSeeText(trans('admin::app.dashboard.index.title'))
        ->assertSeeText(trans('admin::app.dashboard.index.overall-details'))
        ->assertSeeText(trans('admin::app.dashboard.index.total-sales'))
        ->assertSeeText(trans('admin::app.dashboard.index.today-sales'));
});

it('should deny guest access to the dashboard', function (): void {
    get(route('admin.dashboard.index'))
        ->assertRedirect(route('admin.session.create'));
});

// ============================================================================
// Stats
// ============================================================================

it('should return the overall dashboard stats', function (): void {
    $channel = Channel::factory()->create();

    $customer = Customer::factory()->create(['channel_id' => $channel->id]);

    $order = $this->createOrder(['channel_id' => $channel->id], [['price' => 100]], $customer);

    $this->invoiceOrder($order);

    $this->loginAsAdmin();

    $response = get(route('admin.dashboard.stats', ['type' => 'over-all', 'channel' => $channel->code]))
        ->assertOk()
        ->assertJsonPath('statistics.total_customers.current', 1)
        ->assertJsonPath('statistics.total_orders.current', 1)
        ->assertJsonPath('statistics.total_sales.formatted_total', core()->formatBasePrice(100))
        ->assertJsonPath('statistics.avg_sales.formatted_total', core()->formatBasePrice(100));

    expect($response->json('statistics.total_sales.current'))->toBePrice(100)
        ->and($response->json('statistics.avg_sales.current'))->toBePrice(100);
});

it('should add up the unpaid invoices in the base currency', function (): void {
    $this->loginAsAdmin();

    $before = get(route('admin.dashboard.stats', ['type' => 'over-all']))
        ->assertOk()
        ->json('statistics.total_unpaid_invoices.total');

    $this->invoiceOrder(
        $this->createOrder(['order_currency_code' => 'INR'], [['price' => 8300, 'base_price' => 100]]),
        state: 'pending',
    );

    $this->invoiceOrder($this->createOrder([], [['price' => 50]]), state: 'pending');

    $this->invoiceOrder($this->createOrder([], [['price' => 10]]));

    $response = get(route('admin.dashboard.stats', ['type' => 'over-all']))
        ->assertOk()
        ->assertJsonPath('statistics.total_unpaid_invoices.formatted_total', core()->formatBasePrice($before + 150));

    expect($response->json('statistics.total_unpaid_invoices.total') - $before)->toBePrice(150);
});

it('should count the invoices awaiting payment or overdue as unpaid', function (): void {
    $this->loginAsAdmin();

    $before = get(route('admin.dashboard.stats', ['type' => 'over-all']))
        ->assertOk()
        ->json('statistics.total_unpaid_invoices.total');

    $this->invoiceOrder($this->createOrder([], [['price' => 20]]), state: Invoice::STATUS_PENDING_PAYMENT);

    $this->invoiceOrder($this->createOrder([], [['price' => 30]]), state: Invoice::STATUS_OVERDUE);

    $total = get(route('admin.dashboard.stats', ['type' => 'over-all']))
        ->assertOk()
        ->json('statistics.total_unpaid_invoices.total');

    expect($total - $before)->toBePrice(50);
});

it('should return the today dashboard stats', function (): void {
    $channel = Channel::factory()->create();

    $order = $this->createOrder(['channel_id' => $channel->id], [['price' => 100]]);

    $this->invoiceOrder($order);

    $this->loginAsAdmin();

    get(route('admin.dashboard.stats', ['type' => 'today', 'channel' => $channel->code]))
        ->assertOk()
        ->assertJsonPath('statistics.total_orders.current', 1)
        ->assertJsonPath('statistics.total_sales.formatted_total', core()->formatBasePrice(100))
        ->assertJsonCount(1, 'statistics.orders')
        ->assertJsonPath('statistics.orders.0.id', $order->id)
        ->assertJsonPath('statistics.orders.0.customer_email', $order->customer_email)
        ->assertJsonPath('statistics.orders.0.formatted_base_grand_total', core()->formatBasePrice(100));
});

it('should number today\'s orders by their increment id and name their status in the admin language', function (): void {
    $channel = Channel::factory()->create();

    $order = $this->createOrder(['channel_id' => $channel->id], [['price' => 100]]);

    $order->update(['increment_id' => 'WEB-'.$order->id]);

    $this->invoiceOrder($order);

    $this->loginAsAdmin();

    app()->setLocale('fr');

    get(route('admin.dashboard.stats', ['type' => 'today', 'channel' => $channel->code]))
        ->assertOk()
        ->assertJsonPath('statistics.orders.0.increment_id', 'WEB-'.$order->id)
        ->assertJsonPath('statistics.orders.0.status_label', trans('admin::app.sales.orders.view.processing'));
});

it('should return only products with active stock management', function (): void {
    $channel = Channel::factory()->create();

    $createProduct = function (bool $manageStock) use ($channel) {
        return $this->createSimpleProduct([
            'manage_stock' => [
                'boolean_value' => $manageStock,
                'channel' => $channel->code,
            ],
        ]);
    };

    $managedStockProducts = collect([
        $createProduct(true),
        $createProduct(true),
        $createProduct(true),
    ]);

    $unmanagedStockProducts = collect([
        $createProduct(false),
        $createProduct(false),
    ]);

    $this->loginAsAdmin();

    $statistics = get(route('admin.dashboard.stats', [
        'type' => 'stock-threshold-products',
        'channel' => $channel->code,
    ]))
        ->assertOk()
        ->assertJsonCount($managedStockProducts->count(), 'statistics')
        ->collect('statistics')
        ->keyBy('id')
        ->all();

    foreach ($managedStockProducts as $product) {
        expect($statistics)->toHaveKey($product->id)
            ->and($statistics[$product->id]['sku'])->toBe($product->sku)
            ->and($statistics[$product->id]['total_qty'])->toEqual($product->inventories()->sum('qty'));
    }

    foreach ($unmanagedStockProducts as $product) {
        expect($statistics)->not->toHaveKey($product->id);
    }
});

it('should return empty statistics when all products have inactive stock management', function (): void {
    $channel = Channel::factory()->create();

    foreach (range(1, 2) as $ignored) {
        $this->createSimpleProduct([
            'manage_stock' => [
                'boolean_value' => false,
                'channel' => $channel->code,
            ],
        ]);
    }

    $this->loginAsAdmin();

    get(route('admin.dashboard.stats', [
        'type' => 'stock-threshold-products',
        'channel' => $channel->code,
    ]))
        ->assertOk()
        ->assertJsonCount(0, 'statistics');
});

it('should list a product that relies on the default stock management value', function (): void {
    $channel = Channel::factory()->create();

    $product = $this->createSimpleProduct([
        'manage_stock' => [
            'boolean_value' => false,
            'channel' => $channel->code,
        ],
    ]);

    $product->attribute_values()
        ->where('attribute_id', $this->getAttributeMap()['manage_stock']->id)
        ->delete();

    Event::dispatch('catalog.product.update.after', $product->fresh());

    $this->loginAsAdmin();

    get(route('admin.dashboard.stats', [
        'type' => 'stock-threshold-products',
        'channel' => $channel->code,
    ]))
        ->assertOk()
        ->assertJsonCount(1, 'statistics')
        ->assertJsonPath('statistics.0.id', $product->id);
});

it('should return only products belonging to the requested channel', function (): void {
    $channelA = Channel::factory()->create();
    $channelB = Channel::factory()->create();

    $productA = $this->createSimpleProduct([
        'manage_stock' => [
            'boolean_value' => true,
            'channel' => $channelA->code,
        ],
    ]);

    $this->createSimpleProduct([
        'manage_stock' => [
            'boolean_value' => true,
            'channel' => $channelB->code,
        ],
    ]);

    $this->loginAsAdmin();

    get(route('admin.dashboard.stats', [
        'type' => 'stock-threshold-products',
        'channel' => $channelA->code,
    ]))
        ->assertOk()
        ->assertJsonCount(1, 'statistics')
        ->assertJsonPath('statistics.0.id', $productA->id);
});

it('should list a product only in the channels its stock management is on in', function (bool $managedInRequestedChannel): void {
    $channelA = Channel::factory()->create();
    $channelB = Channel::factory()->create();

    $product = $this->createSimpleProduct([
        'manage_stock' => [
            'boolean_value' => false,
            'channel' => $channelA->code,
        ],
    ]);

    $manageStock = $this->getAttributeMap()['manage_stock'];

    $product->attribute_values()->create([
        'attribute_id' => $manageStock->id,
        'channel' => $channelB->code,
        'boolean_value' => true,
        'unique_id' => implode('|', [$channelB->code, $product->id, $manageStock->id]),
    ]);

    $product->channels()->attach($channelB->id);

    Event::dispatch('catalog.product.update.after', $product->fresh());

    $this->loginAsAdmin();

    get(route('admin.dashboard.stats', [
        'type' => 'stock-threshold-products',
        'channel' => ($managedInRequestedChannel ? $channelB : $channelA)->code,
    ]))
        ->assertOk()
        ->assertJsonPath('statistics.*.id', $managedInRequestedChannel ? [$product->id] : []);
})->with([
    'the channel it is off in' => [false],
    'the channel it is on in' => [true],
]);

it('should list a product once for each inventory source, naming the source, when every channel is shown', function (): void {
    $channel = Channel::factory()->create();

    $product = $this->createSimpleProduct([
        'manage_stock' => [
            'boolean_value' => true,
            'channel' => $channel->code,
        ],
    ]);

    $rows = app(ProductReporting::class)
        ->setChannel()
        ->getStockThresholdProducts()
        ->where('id', $product->id);

    expect($product->channels()->count())->toBe(2)
        ->and($rows)->toHaveCount(1)
        ->and($rows->first()->inventory_source_name)
        ->toBe(app(InventorySourceRepository::class)->find($product->inventories()->value('inventory_source_id'))->name);
});

it('should return the total sales stats', function (): void {
    $channel = Channel::factory()->create();

    $order = $this->createOrder(['channel_id' => $channel->id], [['price' => 100]]);

    $this->invoiceOrder($order);

    $this->loginAsAdmin();

    $response = get(route('admin.dashboard.stats', ['type' => 'total-sales', 'channel' => $channel->code]))
        ->assertOk()
        ->assertJsonPath('statistics.total_orders.current', 1)
        ->assertJsonPath('statistics.total_sales.formatted_total', core()->formatBasePrice(100));

    expect(collect($response->json('statistics.over_time'))->sum('count'))->toBe(1)
        ->and(collect($response->json('statistics.over_time'))->sum('total'))->toBePrice(100);
});

it('should return the top selling products stats', function (): void {
    $channel = Channel::factory()->create();

    $product = $this->createSimpleProduct();

    $order = $this->createOrder(['channel_id' => $channel->id], [['product' => $product, 'price' => 20, 'qty_ordered' => 5]]);

    $this->invoiceOrder($order);

    $this->loginAsAdmin();

    $response = get(route('admin.dashboard.stats', ['type' => 'top-selling-products', 'channel' => $channel->code]))
        ->assertOk()
        ->assertJsonCount(1, 'statistics')
        ->assertJsonPath('statistics.0.id', $product->id)
        ->assertJsonPath('statistics.0.name', $product->name)
        ->assertJsonPath('statistics.0.formatted_revenue', core()->formatBasePrice(100));

    expect($response->json('statistics.0.revenue'))->toBePrice(100);
});

it('should return the top customers stats', function (): void {
    $channel = Channel::factory()->create();

    $customer = Customer::factory()->create();

    $order = $this->createOrder(['channel_id' => $channel->id], [['price' => 100]], $customer);

    $this->invoiceOrder($order);

    $this->loginAsAdmin();

    $response = get(route('admin.dashboard.stats', ['type' => 'top-customers', 'channel' => $channel->code]))
        ->assertOk()
        ->assertJsonCount(1, 'statistics')
        ->assertJsonPath('statistics.0.id', $customer->id)
        ->assertJsonPath('statistics.0.email', $customer->email)
        ->assertJsonPath('statistics.0.full_name', $customer->name)
        ->assertJsonPath('statistics.0.orders', 1)
        ->assertJsonPath('statistics.0.formatted_total', core()->formatBasePrice(100));

    expect($response->json('statistics.0.total'))->toBePrice(100);
});

// ============================================================================
// Bagisto Logo
// ============================================================================

it('should preload and show the Bagisto logo through the image cache route the store configures', function (): void {
    config(['imagecache.route' => 'img/cache']);

    $this->loginAsAdmin();

    $logoUrl = url('img/cache/logo/bagisto.png');

    get(route('admin.dashboard.index'))
        ->assertOk()
        ->assertSee('href="'.$logoUrl.'"', false)
        ->assertSee('src="'.$logoUrl.'"', false)
        ->assertDontSee(url('cache/logo/bagisto.png'), false);
});

it('should leave the Bagisto logo out of the admin panel when the image cache route is off', function (): void {
    config(['imagecache.route' => null]);

    $this->loginAsAdmin();

    get(route('admin.dashboard.index'))
        ->assertOk()
        ->assertDontSee('logo/bagisto.png', false);
});
