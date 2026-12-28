<?php

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Webkul\Admin\Mail\Order\CreatedNotification;
use Webkul\Checkout\Models\Cart;
use Webkul\Product\Helpers\Indexers\Flat as FlatIndexer;
use Webkul\Product\Models\ProductOrderedInventory;
use Webkul\Product\Repositories\ProductFlatRepository;
use Webkul\Product\Repositories\ProductRepository;
use Webkul\Sales\Models\Order;
use Webkul\Shop\Mail\Order\CommentedNotification;

use function Pest\Laravel\get;
use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;

// ============================================================================
// Index
// ============================================================================

it('should return the orders index page', function (): void {
    $this->loginAsAdmin();

    get(route('admin.sales.orders.index'))
        ->assertOk()
        ->assertSeeText(trans('admin::app.sales.orders.index.title'));
});

it('should deny guest access to the orders index page', function (): void {
    get(route('admin.sales.orders.index'))
        ->assertRedirect(route('admin.session.create'));
});

it('should list an order in the orders datagrid by its increment id', function (): void {
    $order = $this->createOrder();

    $this->loginAsAdmin();

    getJson(route('admin.sales.orders.index', [
        'filters' => ['increment_id' => [$order->increment_id]],
    ]), ['X-Requested-With' => 'XMLHttpRequest'])
        ->assertOk()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('records.0.id', $order->id)
        ->assertJsonPath('records.0.customer_email', $order->customer_email);
});

// ============================================================================
// View
// ============================================================================

it('should return the order view page', function (): void {
    $order = $this->createOrder();

    $this->loginAsAdmin();

    get(route('admin.sales.orders.view', $order->id))
        ->assertOk()
        ->assertSeeText(trans('admin::app.sales.orders.view.title', ['order_id' => $order->increment_id]))
        ->assertSeeText($order->customer_email);
});

it('should show the translated status label for an order awaiting payment', function (): void {
    $order = $this->createOrder();

    $order->update(['status' => Order::STATUS_PENDING_PAYMENT]);

    $this->loginAsAdmin();

    $content = get(route('admin.sales.orders.view', $order->id))
        ->assertOk()
        ->assertDontSeeText('admin::app.sales.orders.view.pending_payment')
        ->getContent();

    expect(Str::betweenFirst($content, 'class="label-pending_payment', '</span>'))
        ->toContain(trans('admin::app.sales.orders.view.pending-payment'));
});

it('should show the order status on the information card in the admin language', function (): void {
    $order = $this->createOrder();

    $order->update(['status' => Order::STATUS_PENDING_PAYMENT]);

    $this->loginAsAdmin();

    app()->setLocale('fr');

    $content = get(route('admin.sales.orders.view', $order->id))->assertOk()->getContent();

    expect(Str::betweenFirst(Str::after($content, '<!-- Order Date -->'), '<!-- Order Status -->', '</p>'))
        ->toContain(trans('admin::app.sales.orders.view.pending-payment'))
        ->not->toContain('Pending Payment');
});

it('should return not found for an order that does not exist', function (): void {
    $this->loginAsAdmin();

    get(route('admin.sales.orders.view', Order::query()->max('id') + 1))
        ->assertNotFound();
});

it('should show the note the customer left on the order view page', function (): void {
    $order = $this->createOrder(['order_note' => 'Leave it at the door.']);

    $this->loginAsAdmin();

    get(route('admin.sales.orders.view', $order->id))
        ->assertOk()
        ->assertSeeText(trans('admin::app.sales.orders.view.order-note'))
        ->assertSeeText('Leave it at the door.');
});

it('should not show an order note on the view page of an order placed without one', function (): void {
    $order = $this->createOrder();

    $this->loginAsAdmin();

    get(route('admin.sales.orders.view', $order->id))
        ->assertOk()
        ->assertDontSeeText(trans('admin::app.sales.orders.view.order-note'));
});

// ============================================================================
// Cancel
// ============================================================================

it('should cancel a pending order, mark its items canceled and release the ordered stock', function (): void {
    $product = $this->createSimpleProduct();

    $order = $this->createOrder(items: [['product' => $product, 'qty_ordered' => 2]]);

    ProductOrderedInventory::query()->create([
        'product_id' => $product->id,
        'channel_id' => $order->channel_id,
        'qty' => 2,
    ]);

    $this->loginAsAdmin();

    postJson(route('admin.sales.orders.cancel', $order->id))
        ->assertRedirect(route('admin.sales.orders.view', $order->id))
        ->assertSessionHas('success', trans('admin::app.sales.orders.view.cancel-success'));

    $this->assertDatabaseHas('orders', [
        'id' => $order->id,
        'status' => Order::STATUS_CANCELED,
    ]);

    $this->assertDatabaseHas('order_items', [
        'order_id' => $order->id,
        'qty_canceled' => 2,
    ]);

    $this->assertDatabaseHas('product_ordered_inventories', [
        'product_id' => $product->id,
        'channel_id' => $order->channel_id,
        'qty' => 0,
    ]);
});

it('should refuse to cancel an order whose items are already invoiced', function (): void {
    $order = $this->createOrder(items: [['product' => $this->createSimpleProduct(), 'qty_ordered' => 2]]);

    $this->invoiceOrder($order);

    $this->loginAsAdmin();

    postJson(route('admin.sales.orders.cancel', $order->id))
        ->assertRedirect(route('admin.sales.orders.view', $order->id))
        ->assertSessionHas('error', trans('admin::app.sales.orders.view.cancel-error'));

    $this->assertDatabaseHas('orders', [
        'id' => $order->id,
        'status' => Order::STATUS_PROCESSING,
    ]);

    $this->assertDatabaseHas('order_items', [
        'order_id' => $order->id,
        'qty_canceled' => 0,
    ]);
});

it('should cancel an order when refreshing the product listing hits a deadlock', function (): void {
    $order = $this->createOrder(items: [['product' => $this->createSimpleProduct(), 'qty_ordered' => 2]]);

    $indexer = Mockery::mock(FlatIndexer::class.'[refreshDerivedColumns]', [
        app(ProductRepository::class),
        app(ProductFlatRepository::class),
    ]);

    $indexer->shouldReceive('refreshDerivedColumns')->once()->andThrow(new QueryException('mysql', 'update product_flat', [], new PDOException(
        'SQLSTATE[40001]: Serialization failure: 1213 Deadlock found when trying to get lock; try restarting transaction'
    )));

    $indexer->shouldReceive('refreshDerivedColumns')->once();

    app()->instance(FlatIndexer::class, $indexer);

    $this->loginAsAdmin();

    postJson(route('admin.sales.orders.cancel', $order->id))
        ->assertRedirect(route('admin.sales.orders.view', $order->id))
        ->assertSessionHas('success', trans('admin::app.sales.orders.view.cancel-success'));

    $this->assertDatabaseHas('orders', [
        'id' => $order->id,
        'status' => Order::STATUS_CANCELED,
    ]);
});

// ============================================================================
// Comment
// ============================================================================

it('should add a comment to an order', function (): void {
    $order = $this->createOrder();

    $this->loginAsAdmin();

    postJson(route('admin.sales.orders.comment', $order->id), [
        'comment' => $comment = fake()->sentence(),
    ])
        ->assertRedirect(route('admin.sales.orders.view', $order->id))
        ->assertSessionHas('success', trans('admin::app.sales.orders.view.comment-success'));

    $this->assertDatabaseHas('order_comments', [
        'order_id' => $order->id,
        'comment' => $comment,
        'customer_notified' => 0,
    ]);
});

it('should add a comment and notify the customer', function (): void {
    Mail::fake();

    $order = $this->createOrder();

    $this->loginAsAdmin();

    postJson(route('admin.sales.orders.comment', $order->id), [
        'comment' => $comment = fake()->sentence(),
        'customer_notified' => 1,
    ])
        ->assertRedirect(route('admin.sales.orders.view', $order->id));

    $this->assertDatabaseHas('order_comments', [
        'order_id' => $order->id,
        'comment' => $comment,
        'customer_notified' => 1,
    ]);

    Mail::assertQueued(CommentedNotification::class, fn (CommentedNotification $mail) => $mail->hasTo($order->customer_email));
});

it('should fail validation when comment is missing', function (): void {
    $order = $this->createOrder();

    $this->loginAsAdmin();

    postJson(route('admin.sales.orders.comment', $order->id))
        ->assertUnprocessable()
        ->assertJsonValidationErrorFor('comment');

    $this->assertDatabaseMissing('order_comments', ['order_id' => $order->id]);
});

// ============================================================================
// Search
// ============================================================================

it('should search orders by customer email regardless of case', function (): void {
    $order = $this->createOrder();

    $this->loginAsAdmin();

    get(route('admin.sales.orders.search', ['query' => strtoupper($order->customer_email)]))
        ->assertOk()
        ->assertJsonFragment(['customer_email' => $order->customer_email]);
});

it('should search orders by their increment id', function (): void {
    $order = $this->createOrder();

    $this->loginAsAdmin();

    get(route('admin.sales.orders.search', ['query' => $order->increment_id]))
        ->assertOk()
        ->assertJsonPath('data.0.id', $order->id);
});

it('should label a found order with its status in the admin language', function (): void {
    $order = $this->createOrder();

    $order->update(['status' => Order::STATUS_PENDING_PAYMENT]);

    $this->loginAsAdmin();

    app()->setLocale('fr');

    get(route('admin.sales.orders.search', ['query' => $order->increment_id]))
        ->assertOk()
        ->assertJsonPath('data.0.status_label', trans('admin::app.sales.orders.view.pending-payment'));
});

// ============================================================================
// Reorder
// ============================================================================

it('should build an inactive cart holding the items of the order for its customer', function (): void {
    $product = $this->createSimpleProduct();

    $order = $this->createOrder(items: [['product' => $product, 'qty_ordered' => 2]]);

    $this->loginAsAdmin();

    $response = get(route('admin.sales.orders.reorder', $order->id));

    $cart = Cart::query()->where('customer_id', $order->customer_id)->latest('id')->firstOrFail();

    $response->assertRedirect(route('admin.sales.orders.create', $cart->id));

    expect($cart->is_active)->toBeFalsy();

    $this->assertDatabaseHas('cart_items', [
        'cart_id' => $cart->id,
        'product_id' => $product->id,
        'quantity' => 2,
    ]);
});

it('should refuse to reorder while reorder is turned off for the admin', function (): void {
    $order = $this->createOrder(items: [['product' => $this->createSimpleProduct()]]);

    $this->setConfig('sales.order_settings.reorder.admin', 0);

    $this->loginAsAdmin();

    get(route('admin.sales.orders.reorder', $order->id))
        ->assertNotFound();

    $this->assertDatabaseMissing('cart', [
        'customer_id' => $order->customer_id,
        'is_active' => 0,
    ]);
});

it('should refuse to reorder a guest order', function (): void {
    $order = $this->createGuestOrder();

    $this->loginAsAdmin();

    get(route('admin.sales.orders.reorder', $order->id))
        ->assertRedirect(route('admin.sales.orders.view', $order->id))
        ->assertSessionHas('error', trans('admin::app.sales.orders.view.reorder-customer-missing'));

    $this->assertDatabaseMissing('cart', ['customer_email' => $order->customer_email]);
});

// ============================================================================
// New Order Mail
// ============================================================================

it('should show the order note, line breaks kept and markup escaped, in the new order mail', function (): void {
    $order = $this->createOrder(['order_note' => "Leave it at the door.\nRing <b>twice</b>."]);

    (new CreatedNotification($order))
        ->assertSeeInHtml(trans('admin::app.emails.orders.order-note'))
        ->assertSeeInHtml('Leave it at the door.<br />', false)
        ->assertSeeInHtml('Ring &lt;b&gt;twice&lt;/b&gt;.', false)
        ->assertDontSeeInHtml('<b>twice</b>', false);
});

it('should leave the order note out of the new order mail of an order placed without one', function (): void {
    $order = $this->createOrder();

    (new CreatedNotification($order))
        ->assertDontSeeInHtml(trans('admin::app.emails.orders.order-note'));
});
