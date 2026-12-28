<?php

use Webkul\Checkout\Cart;
use Webkul\Sales\Models\Order;

use function Pest\Laravel\get;
use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;

/**
 * Switch the order note customers can leave at checkout on or off.
 */
function allowOrderNote(bool $allowed): void
{
    test()->setConfig('sales.checkout.shopping_cart.order_note', $allowed ? '1' : '0');
}

// ============================================================================
// Checkout Page
// ============================================================================

it('should offer the order note field at checkout when order notes are on', function (): void {
    allowOrderNote(true);

    $this->loginAsCustomer();

    $this->addProductToCart($this->createSimpleProduct()->id);

    get(route('shop.checkout.onepage.index'))
        ->assertOk()
        ->assertSee('id="order_note"', false)
        ->assertSeeText(trans('shop::app.checkout.onepage.order-note.title'));
});

it('should not offer the order note field at checkout when order notes are off', function (): void {
    allowOrderNote(false);

    $this->loginAsCustomer();

    $this->addProductToCart($this->createSimpleProduct()->id);

    get(route('shop.checkout.onepage.index'))
        ->assertOk()
        ->assertDontSee('id="order_note"', false);
});

// ============================================================================
// Store Order Note
// ============================================================================

it('should save the note on the cart and return it with the checkout summary', function (bool $signedIn): void {
    allowOrderNote(true);

    if ($signedIn) {
        $this->loginAsCustomer();
    }

    $cartId = $this->addProductToCart($this->createSimpleProduct()->id)->json('data.id');

    $note = "Leave the parcel with the neighbour.\nRing twice.";

    postJson(route('shop.checkout.onepage.order_note.store'), ['order_note' => $note])
        ->assertOk()
        ->assertJsonPath('data.order_note', $note);

    $this->assertDatabaseHas('cart', [
        'id' => $cartId,
        'order_note' => $note,
    ]);

    getJson(route('shop.checkout.onepage.summary'))
        ->assertOk()
        ->assertJsonPath('data.order_note', $note);
})->with('shoppers');

it('should replace the note on the cart with the one saved last', function (): void {
    allowOrderNote(true);

    $cartId = $this->addProductToCart($this->createSimpleProduct()->id)->json('data.id');

    postJson(route('shop.checkout.onepage.order_note.store'), ['order_note' => 'Leave it at the door.'])
        ->assertOk();

    postJson(route('shop.checkout.onepage.order_note.store'), ['order_note' => 'Gift wrap it, please.'])
        ->assertOk();

    $this->assertDatabaseHas('cart', [
        'id' => $cartId,
        'order_note' => 'Gift wrap it, please.',
    ]);
});

it('should clear the note on the cart when a blank one is saved', function (string $blank): void {
    allowOrderNote(true);

    $cartId = $this->addProductToCart($this->createSimpleProduct()->id)->json('data.id');

    postJson(route('shop.checkout.onepage.order_note.store'), ['order_note' => 'Leave it at the door.'])
        ->assertOk();

    postJson(route('shop.checkout.onepage.order_note.store'), ['order_note' => $blank])
        ->assertOk()
        ->assertJsonPath('data.order_note', null);

    $this->assertDatabaseHas('cart', [
        'id' => $cartId,
        'order_note' => null,
    ]);
})->with([
    'empty' => '',
    'whitespace' => '   ',
]);

it('should refuse a note longer than the limit', function (): void {
    allowOrderNote(true);

    $cartId = $this->addProductToCart($this->createSimpleProduct()->id)->json('data.id');

    postJson(route('shop.checkout.onepage.order_note.store'), [
        'order_note' => str_repeat('a', Cart::ORDER_NOTE_MAX_LENGTH + 1),
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrorFor('order_note');

    $this->assertDatabaseHas('cart', [
        'id' => $cartId,
        'order_note' => null,
    ]);
});

it('should accept a note as long as the limit', function (): void {
    allowOrderNote(true);

    $cartId = $this->addProductToCart($this->createSimpleProduct()->id)->json('data.id');

    $note = str_repeat('a', Cart::ORDER_NOTE_MAX_LENGTH);

    postJson(route('shop.checkout.onepage.order_note.store'), ['order_note' => $note])
        ->assertOk();

    $this->assertDatabaseHas('cart', [
        'id' => $cartId,
        'order_note' => $note,
    ]);
});

it('should refuse a request that carries no note', function (): void {
    allowOrderNote(true);

    $this->addProductToCart($this->createSimpleProduct()->id);

    postJson(route('shop.checkout.onepage.order_note.store'))
        ->assertUnprocessable()
        ->assertJsonValidationErrorFor('order_note');
});

it('should refuse to save a note while order notes are off', function (): void {
    allowOrderNote(false);

    $cartId = $this->addProductToCart($this->createSimpleProduct()->id)->json('data.id');

    postJson(route('shop.checkout.onepage.order_note.store'), ['order_note' => 'Leave it at the door.'])
        ->assertForbidden();

    $this->assertDatabaseHas('cart', [
        'id' => $cartId,
        'order_note' => null,
    ]);
});

it('should send the shopper back to the cart when there is no cart to leave a note on', function (): void {
    allowOrderNote(true);

    postJson(route('shop.checkout.onepage.order_note.store'), ['order_note' => 'Leave it at the door.'])
        ->assertForbidden()
        ->assertJsonPath('redirect_url', route('shop.checkout.cart.index'));
});

it('should send the shopper back to the cart when the cart cannot be checked out', function (): void {
    allowOrderNote(true);

    $this->setConfig([
        'sales.order_settings.minimum_order.enable' => '1',
        'sales.order_settings.minimum_order.minimum_order_amount' => '500',
    ]);

    $cartId = $this->addProductToCart($this->createSimpleProduct(['price' => ['float_value' => 100]])->id)
        ->json('data.id');

    postJson(route('shop.checkout.onepage.order_note.store'), ['order_note' => 'Leave it at the door.'])
        ->assertForbidden()
        ->assertJsonPath('redirect_url', route('shop.checkout.cart.index'));

    $this->assertDatabaseHas('cart', [
        'id' => $cartId,
        'order_note' => null,
    ]);
});

// ============================================================================
// Place Order
// ============================================================================

it('should place the order with the note left on the cart', function (bool $signedIn): void {
    allowOrderNote(true);

    if ($signedIn) {
        $this->loginAsCustomer();
    }

    $this->prepareCartForCheckout($this->createSimpleProduct()->id);

    postJson(route('shop.checkout.onepage.order_note.store'), ['order_note' => 'Leave it at the door.'])
        ->assertOk();

    $order = $this->assertOrderPlaced(postJson(route('shop.checkout.onepage.orders.store')));

    expect($order->order_note)->toBe('Leave it at the door.');
})->with('shoppers');

it('should keep a buy now note on the buy now cart and place the buy now order with it', function (): void {
    allowOrderNote(true);

    $basketCartId = $this->addProductToCart($this->createSimpleProduct()->id)->json('data.id');

    $buyNowCartId = $this->addProductToCart($this->createSimpleProduct()->id, 1, ['is_buy_now' => 1])->json('data.id');

    $buyNow = ['buy_now' => $this->buyNowToken($buyNowCartId)];

    $address = $this->storefrontAddress();

    postJson(route('shop.checkout.onepage.addresses.store', $buyNow), [
        'billing' => array_merge($address, ['use_for_shipping' => true]),
        'shipping' => $address,
    ])->assertOk();

    postJson(route('shop.checkout.onepage.shipping_methods.store', $buyNow), ['shipping_method' => 'free_free'])
        ->assertOk();

    postJson(route('shop.checkout.onepage.payment_methods.store', $buyNow), ['payment' => ['method' => 'cashondelivery']])
        ->assertOk();

    postJson(route('shop.checkout.onepage.order_note.store', $buyNow), ['order_note' => 'Leave it at the door.'])
        ->assertOk();

    $this->assertDatabaseHas('cart', [
        'id' => $basketCartId,
        'order_note' => null,
    ]);

    postJson(route('shop.checkout.onepage.orders.store', $buyNow))
        ->assertOk()
        ->assertSessionHas('order_id');

    $order = Order::query()->findOrFail(session('order_id'));

    expect($order->cart_id)->toBe($buyNowCartId)
        ->and($order->order_note)->toBe('Leave it at the door.');
});

it('should place the order without a note when none was left', function (): void {
    allowOrderNote(true);

    $order = $this->assertOrderPlaced($this->placeOrder($this->createSimpleProduct()->id));

    expect($order->order_note)->toBeNull();
});
