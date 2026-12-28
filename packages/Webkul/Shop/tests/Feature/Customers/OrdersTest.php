<?php

use Webkul\Customer\Models\Customer;
use Webkul\Sales\Models\Order;

use function Pest\Laravel\get;
use function Pest\Laravel\getJson;
use function Pest\Laravel\post;

// ============================================================================
// Index
// ============================================================================

it('should return the customer orders page', function (): void {
    $this->loginAsCustomer();

    get(route('shop.customers.account.orders.index'))
        ->assertOk()
        ->assertSeeText(trans('shop::app.customers.account.orders.title'));
});

it('should list only the orders of the signed-in customer', function (): void {
    $customer = Customer::factory()->create();

    $order = $this->createOrder(customer: $customer);

    $this->createOrder();

    $this->loginAsCustomer($customer);

    $records = getJson(route('shop.customers.account.orders.index'), ['X-Requested-With' => 'XMLHttpRequest'])
        ->assertOk()
        ->json('records');

    expect(collect($records)->pluck('id')->all())->toBe([$order->id]);
});

// ============================================================================
// View
// ============================================================================

it('should show an order to the customer who placed it', function (): void {
    $customer = Customer::factory()->create();

    $order = $this->createOrder(customer: $customer);

    $this->loginAsCustomer($customer);

    get(route('shop.customers.account.orders.view', $order->id))
        ->assertOk()
        ->assertSeeText($order->increment_id)
        ->assertSeeText($order->items->first()->name);
});

it('should name the status of an order awaiting payment by its label', function (): void {
    $customer = Customer::factory()->create();

    $order = $this->createOrder(['status' => Order::STATUS_PENDING_PAYMENT], customer: $customer);

    $this->loginAsCustomer($customer);

    get(route('shop.customers.account.orders.view', $order->id))
        ->assertOk()
        ->assertSeeText(trans('shop::app.customers.account.orders.status.options.pending-payment'))
        ->assertDontSeeText('Pending_payment');
});

it('should not show the order of another customer', function (): void {
    $order = $this->createOrder();

    $this->loginAsCustomer();

    get(route('shop.customers.account.orders.view', $order->id))
        ->assertNotFound();
});

it('should show the customer the note they left for the order', function (): void {
    $customer = Customer::factory()->create();

    $order = $this->createOrder(['order_note' => 'Leave it at the door.'], customer: $customer);

    $this->loginAsCustomer($customer);

    get(route('shop.customers.account.orders.view', $order->id))
        ->assertOk()
        ->assertSeeText(trans('shop::app.customers.account.orders.view.order-note'))
        ->assertSeeText('Leave it at the door.');
});

it('should not show an order note for an order placed without one', function (): void {
    $customer = Customer::factory()->create();

    $order = $this->createOrder(customer: $customer);

    $this->loginAsCustomer($customer);

    get(route('shop.customers.account.orders.view', $order->id))
        ->assertOk()
        ->assertDontSeeText(trans('shop::app.customers.account.orders.view.order-note'));
});

// ============================================================================
// Cancel
// ============================================================================

it('should cancel a pending order and mark its items canceled', function (): void {
    $customer = Customer::factory()->create();

    $order = $this->createOrder(customer: $customer, items: [['product' => $this->createSimpleProduct(), 'qty_ordered' => 2]]);

    $this->loginAsCustomer($customer);

    post(route('shop.customers.account.orders.cancel', $order->id))
        ->assertRedirect()
        ->assertSessionHas('success');

    $this->assertDatabaseHas('orders', [
        'id' => $order->id,
        'status' => Order::STATUS_CANCELED,
    ]);

    $this->assertDatabaseHas('order_items', [
        'order_id' => $order->id,
        'qty_canceled' => 2,
    ]);
});

it('should refuse to cancel an order that has already been invoiced', function (): void {
    $customer = Customer::factory()->create();

    $order = $this->createOrder(customer: $customer, items: [['product' => $this->createSimpleProduct()]]);

    $this->invoiceOrder($order);

    $this->loginAsCustomer($customer);

    post(route('shop.customers.account.orders.cancel', $order->id))
        ->assertRedirect()
        ->assertSessionHas('error');

    $this->assertDatabaseHas('orders', [
        'id' => $order->id,
        'status' => Order::STATUS_PROCESSING,
    ]);
});

it('should not cancel the order of another customer', function (): void {
    $order = $this->createOrder();

    $this->loginAsCustomer();

    post(route('shop.customers.account.orders.cancel', $order->id))
        ->assertNotFound();

    $this->assertDatabaseHas('orders', [
        'id' => $order->id,
        'status' => Order::STATUS_PENDING,
    ]);
});

// ============================================================================
// Reorder
// ============================================================================

it('should put the items of a previous order back into the cart', function (): void {
    $customer = Customer::factory()->create();

    $product = $this->createSimpleProduct();

    $order = $this->createOrder(['status' => Order::STATUS_COMPLETED], [['product' => $product, 'qty_ordered' => 2]], $customer);

    $this->loginAsCustomer($customer);

    get(route('shop.customers.account.orders.reorder', $order->id))
        ->assertRedirect(route('shop.checkout.cart.index'));

    $this->assertCartHasProduct($product->id, 2);
});

it('should refuse to reorder while reorder is turned off for the storefront', function (): void {
    $customer = Customer::factory()->create();

    $order = $this->createOrder(['status' => Order::STATUS_COMPLETED], [['product' => $this->createSimpleProduct()]], $customer);

    $this->setConfig('sales.order_settings.reorder.shop', 0);

    $this->loginAsCustomer($customer);

    get(route('shop.customers.account.orders.reorder', $order->id))
        ->assertNotFound();

    $this->assertCartIsEmpty();
});

it('should offer reorder on the order page while reorder is turned on for the storefront', function (): void {
    $customer = Customer::factory()->create();

    $order = $this->createOrder(['status' => Order::STATUS_COMPLETED], [['product' => $this->createSimpleProduct()]], $customer);

    $this->setConfig('sales.order_settings.reorder.shop', 1);

    $this->loginAsCustomer($customer);

    get(route('shop.customers.account.orders.view', $order->id))
        ->assertOk()
        ->assertSee(route('shop.customers.account.orders.reorder', $order->id));
});

it('should offer no reorder link on the order page while reorder is turned off for the storefront', function (): void {
    $customer = Customer::factory()->create();

    $order = $this->createOrder(['status' => Order::STATUS_COMPLETED], [['product' => $this->createSimpleProduct()]], $customer);

    $this->setConfig('sales.order_settings.reorder.shop', 0);

    $this->loginAsCustomer($customer);

    get(route('shop.customers.account.orders.view', $order->id))
        ->assertOk()
        ->assertDontSee(route('shop.customers.account.orders.reorder', $order->id));
});

it('should not reorder the order of another customer', function (): void {
    $order = $this->createOrder(['status' => Order::STATUS_COMPLETED], [['product' => $this->createSimpleProduct()]]);

    $this->loginAsCustomer();

    get(route('shop.customers.account.orders.reorder', $order->id))
        ->assertNotFound();

    $this->assertCartIsEmpty();
});

// ============================================================================
// Invoice
// ============================================================================

it('should let the customer download the invoice of their order', function (): void {
    $customer = Customer::factory()->create();

    $order = $this->createOrder(customer: $customer);

    $invoice = $this->invoiceOrder($order);

    $this->loginAsCustomer($customer);

    get(route('shop.customers.account.orders.print_invoice', $invoice->id))
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');
});

it('should not serve the invoice of another customer', function (): void {
    $invoice = $this->invoiceOrder($this->createOrder());

    $this->loginAsCustomer();

    get(route('shop.customers.account.orders.print_invoice', $invoice->id))
        ->assertNotFound();
});
