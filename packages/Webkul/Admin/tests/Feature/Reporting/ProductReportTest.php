<?php

use Webkul\Core\Models\Channel;
use Webkul\Customer\Models\Customer;
use Webkul\Customer\Models\Wishlist;
use Webkul\Marketing\Models\SearchTerm;
use Webkul\Product\Models\Product;
use Webkul\Product\Models\ProductReview;
use Webkul\Sales\Models\Order;

use function Pest\Laravel\get;

/**
 * Create an order on the channel for a configurable product, with the variant ordered as its child line.
 */
function configurableOrderOnChannel(Channel $channel, int $qty): Order
{
    $parent = test()->createConfigurableProduct();

    $variant = test()->createSimpleProduct();

    $variant->update(['parent_id' => $parent->id]);

    $order = test()->createOrder(['channel_id' => $channel->id], [['product' => $parent, 'qty_ordered' => $qty]]);

    test()->createOrderItem($order, [
        'product' => $variant,
        'parent_id' => $order->items->first()->id,
        'qty_ordered' => $qty,
    ]);

    return $order->refresh()->load('items');
}

/**
 * Create a channel on which a shirt sold for 580 over three prices, currencies and names and a mug sold for 225 at one price.
 */
function channelWithShirtAndMugSales(Product $shirt, Product $mug): Channel
{
    $channel = Channel::factory()->create();

    foreach ([
        ['product' => $shirt, 'name' => 'Shirt', 'price' => 20, 'qty_ordered' => 10],
        ['product' => $shirt, 'name' => 'Shirt', 'price' => 1660, 'base_price' => 20, 'base_total' => 200, 'qty_ordered' => 10],
        ['product' => $shirt, 'name' => 'Chemise', 'price' => 1494, 'base_price' => 18, 'base_total' => 180, 'qty_ordered' => 10],
        ['product' => $mug, 'name' => 'Mug', 'price' => 25, 'qty_ordered' => 9],
    ] as $item) {
        test()->invoiceOrder(test()->createOrder(['channel_id' => $channel->id], [$item]));
    }

    return $channel;
}

// ============================================================================
// Index
// ============================================================================

it('should return the product reporting index page', function (): void {
    $this->loginAsAdmin();

    get(route('admin.reporting.products.index'))
        ->assertOk()
        ->assertSeeText(trans('admin::app.reporting.products.index.title'))
        ->assertSeeText(trans('admin::app.reporting.products.index.last-search-terms'))
        ->assertSeeText(trans('admin::app.reporting.products.index.products-with-most-reviews'))
        ->assertSeeText(trans('admin::app.reporting.products.index.top-selling-products-by-quantity'))
        ->assertSeeText(trans('admin::app.reporting.products.index.top-selling-products-by-revenue'))
        ->assertSeeText(trans('admin::app.reporting.products.index.top-search-terms'));
});

it('should deny guest access to the product reporting page', function (): void {
    get(route('admin.reporting.products.index'))
        ->assertRedirect(route('admin.session.create'));
});

// ============================================================================
// Stats
// ============================================================================

it('should return total sold quantities stats', function (): void {
    $channel = Channel::factory()->create();

    $product = $this->createSimpleProduct();

    $order = $this->createOrder(['channel_id' => $channel->id], [['product' => $product, 'qty_ordered' => 3]]);

    $this->invoiceOrder($order);

    $this->loginAsAdmin();

    $response = get(route('admin.reporting.products.stats', ['type' => 'total-sold-quantities', 'channel' => $channel->code]))
        ->assertOk()
        ->assertJsonPath('statistics.quantities.previous', 0)
        ->assertJsonPath('statistics.quantities.current', 3)
        ->assertJsonPath('statistics.quantities.progress', 100);

    expect((int) collect($response->json('statistics.over_time.current'))->sum('total'))->toBe(3);
});

it('should count a sold configurable product once in the sold quantities', function (): void {
    $channel = Channel::factory()->create();

    $order = configurableOrderOnChannel($channel, 2);

    $this->invoiceOrder($order, [$order->items->whereNull('parent_id')->first()->id => 2]);

    $this->loginAsAdmin();

    $response = get(route('admin.reporting.products.stats', ['type' => 'total-sold-quantities', 'channel' => $channel->code]))
        ->assertOk()
        ->assertJsonPath('statistics.quantities.current', 2);

    expect((int) collect($response->json('statistics.over_time.current'))->sum('total'))->toBe(2);
});

it('should return total products added to wishlist stats', function (): void {
    $channel = Channel::factory()->create();

    $product = $this->createSimpleProduct();

    $customer = Customer::factory()->create();

    Wishlist::factory()->create([
        'product_id' => $product->id,
        'customer_id' => $customer->id,
        'channel_id' => $channel->id,
    ]);

    $this->loginAsAdmin();

    get(route('admin.reporting.products.stats', ['type' => 'total-products-added-to-wishlist', 'channel' => $channel->code]))
        ->assertOk()
        ->assertJsonPath('statistics.wishlist.previous', 0)
        ->assertJsonPath('statistics.wishlist.current', 1)
        ->assertJsonPath('statistics.wishlist.progress', 100);
});

it('should return top selling products by revenue stats', function (): void {
    $channel = Channel::factory()->create();

    $expensive = $this->createSimpleProduct();

    $cheap = $this->createSimpleProduct();

    $order = $this->createOrder(['channel_id' => $channel->id], [
        ['product' => $expensive, 'price' => 300],
        ['product' => $cheap, 'price' => 100, 'qty_ordered' => 2],
    ]);

    $this->invoiceOrder($order);

    $this->loginAsAdmin();

    $response = get(route('admin.reporting.products.stats', ['type' => 'top-selling-products-by-revenue', 'channel' => $channel->code]))
        ->assertOk()
        ->assertJsonCount(2, 'statistics')
        ->assertJsonPath('statistics.0.id', $expensive->id)
        ->assertJsonPath('statistics.0.formatted_revenue', core()->formatBasePrice(300))
        ->assertJsonPath('statistics.1.id', $cheap->id)
        ->assertJsonPath('statistics.1.formatted_revenue', core()->formatBasePrice(200));

    expect($response->json('statistics.0.revenue'))->toBePrice(300)
        ->and($response->json('statistics.0.progress'))->toBePrice(60);
});

it('should return top selling products by quantity stats', function (): void {
    $channel = Channel::factory()->create();

    $popular = $this->createSimpleProduct();

    $other = $this->createSimpleProduct();

    $order = $this->createOrder(['channel_id' => $channel->id], [
        ['product' => $popular, 'qty_ordered' => 5],
        ['product' => $other, 'qty_ordered' => 1],
    ]);

    $this->invoiceOrder($order);

    $this->loginAsAdmin();

    $response = get(route('admin.reporting.products.stats', ['type' => 'top-selling-products-by-quantity', 'channel' => $channel->code]))
        ->assertOk()
        ->assertJsonCount(2, 'statistics')
        ->assertJsonPath('statistics.0.id', $popular->id)
        ->assertJsonPath('statistics.1.id', $other->id);

    expect($response->json('statistics.0.total_qty_ordered'))->toEqual(5)
        ->and($response->json('statistics.1.total_qty_ordered'))->toEqual(1);
});

it('should list a product once by revenue when its price, currency or name differs between orders', function (): void {
    $shirt = $this->createSimpleProduct();

    $mug = $this->createSimpleProduct();

    $channel = channelWithShirtAndMugSales($shirt, $mug);

    $this->loginAsAdmin();

    get(route('admin.reporting.products.stats', ['type' => 'top-selling-products-by-revenue', 'channel' => $channel->code]))
        ->assertOk()
        ->assertJsonCount(2, 'statistics')
        ->assertJsonPath('statistics.0.id', $shirt->id)
        ->assertJsonPath('statistics.0.name', 'Chemise')
        ->assertJsonPath('statistics.0.formatted_price', core()->formatBasePrice(18))
        ->assertJsonPath('statistics.0.formatted_revenue', core()->formatBasePrice(580))
        ->assertJsonPath('statistics.1.id', $mug->id)
        ->assertJsonPath('statistics.1.formatted_revenue', core()->formatBasePrice(225));
});

it('should list a product once by quantity when its price, currency or name differs between orders', function (): void {
    $shirt = $this->createSimpleProduct();

    $mug = $this->createSimpleProduct();

    $channel = channelWithShirtAndMugSales($shirt, $mug);

    $this->loginAsAdmin();

    $response = get(route('admin.reporting.products.stats', ['type' => 'top-selling-products-by-quantity', 'channel' => $channel->code]))
        ->assertOk()
        ->assertJsonCount(2, 'statistics')
        ->assertJsonPath('statistics.0.id', $shirt->id)
        ->assertJsonPath('statistics.1.id', $mug->id);

    expect($response->json('statistics.0.total_qty_ordered'))->toEqual(30)
        ->and($response->json('statistics.1.total_qty_ordered'))->toEqual(9);
});

it('should return products with most reviews stats', function (): void {
    $channel = Channel::factory()->create();

    $product = $this->createSimpleProduct();

    $product->channels()->attach($channel->id);

    $customer = Customer::factory()->create();

    ProductReview::factory()->count(2)->create([
        'status' => 'approved',
        'customer_id' => $customer->id,
        'name' => $customer->name,
        'product_id' => $product->id,
    ]);

    $this->loginAsAdmin();

    get(route('admin.reporting.products.stats', ['type' => 'products-with-most-reviews', 'channel' => $channel->code]))
        ->assertOk()
        ->assertJsonCount(1, 'statistics')
        ->assertJsonPath('statistics.0.product_id', $product->id)
        ->assertJsonPath('statistics.0.product_name', $product->name)
        ->assertJsonPath('statistics.0.reviews', 2);
});

it('should return last search terms stats', function (): void {
    $channel = Channel::factory()->create();

    $older = SearchTerm::factory()->create(['channel_id' => $channel->id, 'updated_at' => now()->subDay()]);

    $latest = SearchTerm::factory()->create(['channel_id' => $channel->id]);

    $this->loginAsAdmin();

    get(route('admin.reporting.products.stats', ['type' => 'last-search-terms', 'channel' => $channel->code]))
        ->assertOk()
        ->assertJsonCount(2, 'statistics')
        ->assertJsonPath('statistics.0.id', $latest->id)
        ->assertJsonPath('statistics.0.term', $latest->term)
        ->assertJsonPath('statistics.1.id', $older->id);
});

it('should return top search terms stats', function (): void {
    $channel = Channel::factory()->create();

    $popular = SearchTerm::factory()->create(['channel_id' => $channel->id, 'uses' => 5]);

    $rare = SearchTerm::factory()->create(['channel_id' => $channel->id, 'uses' => 1]);

    $this->loginAsAdmin();

    get(route('admin.reporting.products.stats', ['type' => 'top-search-terms', 'channel' => $channel->code]))
        ->assertOk()
        ->assertJsonCount(2, 'statistics')
        ->assertJsonPath('statistics.0.id', $popular->id)
        ->assertJsonPath('statistics.0.uses', 5)
        ->assertJsonPath('statistics.1.id', $rare->id);
});

// ============================================================================
// View
// ============================================================================

it('should return the product report view page', function (): void {
    $this->loginAsAdmin();

    get(route('admin.reporting.products.view', ['type' => 'total-sold-quantities']))
        ->assertOk();
});

// ============================================================================
// Export
// ============================================================================

it('should export the product stats', function (): void {
    $this->loginAsAdmin();

    get(route('admin.reporting.products.export', ['type' => 'total-sold-quantities', 'period' => 'day', 'format' => 'csv']))
        ->assertOk()
        ->assertDownload();
});
