<?php

use Webkul\Checkout\Cart;

use function Pest\Laravel\get;
use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;

/**
 * Switch the order note customers can leave at checkout on or off.
 */
function allowCustomerNote(bool $allowed): void
{
    test()->setConfig('sales.checkout.shopping_cart.customer_note', $allowed ? '1' : '0');
}

// ============================================================================
// Checkout Page
// ============================================================================

it('should offer the order note field at checkout when customer notes are on', function () {
    allowCustomerNote(true);

    $this->loginAsCustomer();

    $this->addProductToCart($this->createSimpleProduct()->id);

    get(route('shop.checkout.onepage.index'))
        ->assertOk()
        ->assertSee('id="customer_note"', false)
        ->assertSeeText(trans('shop::app.checkout.onepage.customer-note.title'));
});

it('should not offer the order note field at checkout when customer notes are off', function () {
    allowCustomerNote(false);

    $this->loginAsCustomer();

    $this->addProductToCart($this->createSimpleProduct()->id);

    get(route('shop.checkout.onepage.index'))
        ->assertOk()
        ->assertDontSee('id="customer_note"', false);
});

// ============================================================================
// Store Customer Note
// ============================================================================

it('should save the note on the cart and return it with the checkout summary', function (bool $signedIn) {
    allowCustomerNote(true);

    if ($signedIn) {
        $this->loginAsCustomer();
    }

    $cartId = $this->addProductToCart($this->createSimpleProduct()->id)->json('data.id');

    $note = "Leave the parcel with the neighbour.\nRing twice.";

    postJson(route('shop.checkout.onepage.customer_note.store'), ['customer_note' => $note])
        ->assertOk()
        ->assertJsonPath('data.customer_note', $note);

    $this->assertDatabaseHas('cart', [
        'id' => $cartId,
        'customer_note' => $note,
    ]);

    getJson(route('shop.checkout.onepage.summary'))
        ->assertOk()
        ->assertJsonPath('data.customer_note', $note);
})->with('shoppers');

it('should replace the note on the cart with the one saved last', function () {
    allowCustomerNote(true);

    $cartId = $this->addProductToCart($this->createSimpleProduct()->id)->json('data.id');

    postJson(route('shop.checkout.onepage.customer_note.store'), ['customer_note' => 'Leave it at the door.'])
        ->assertOk();

    postJson(route('shop.checkout.onepage.customer_note.store'), ['customer_note' => 'Gift wrap it, please.'])
        ->assertOk();

    $this->assertDatabaseHas('cart', [
        'id' => $cartId,
        'customer_note' => 'Gift wrap it, please.',
    ]);
});

it('should clear the note on the cart when a blank one is saved', function (string $blank) {
    allowCustomerNote(true);

    $cartId = $this->addProductToCart($this->createSimpleProduct()->id)->json('data.id');

    postJson(route('shop.checkout.onepage.customer_note.store'), ['customer_note' => 'Leave it at the door.'])
        ->assertOk();

    postJson(route('shop.checkout.onepage.customer_note.store'), ['customer_note' => $blank])
        ->assertOk()
        ->assertJsonPath('data.customer_note', null);

    $this->assertDatabaseHas('cart', [
        'id' => $cartId,
        'customer_note' => null,
    ]);
})->with([
    'empty' => '',
    'whitespace' => '   ',
]);

it('should refuse a note longer than the limit', function () {
    allowCustomerNote(true);

    $cartId = $this->addProductToCart($this->createSimpleProduct()->id)->json('data.id');

    postJson(route('shop.checkout.onepage.customer_note.store'), [
        'customer_note' => str_repeat('a', Cart::CUSTOMER_NOTE_MAX_LENGTH + 1),
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrorFor('customer_note');

    $this->assertDatabaseHas('cart', [
        'id' => $cartId,
        'customer_note' => null,
    ]);
});

it('should accept a note as long as the limit', function () {
    allowCustomerNote(true);

    $cartId = $this->addProductToCart($this->createSimpleProduct()->id)->json('data.id');

    $note = str_repeat('a', Cart::CUSTOMER_NOTE_MAX_LENGTH);

    postJson(route('shop.checkout.onepage.customer_note.store'), ['customer_note' => $note])
        ->assertOk();

    $this->assertDatabaseHas('cart', [
        'id' => $cartId,
        'customer_note' => $note,
    ]);
});

it('should refuse a request that carries no note', function () {
    allowCustomerNote(true);

    $this->addProductToCart($this->createSimpleProduct()->id);

    postJson(route('shop.checkout.onepage.customer_note.store'))
        ->assertUnprocessable()
        ->assertJsonValidationErrorFor('customer_note');
});

it('should refuse to save a note while customer notes are off', function () {
    allowCustomerNote(false);

    $cartId = $this->addProductToCart($this->createSimpleProduct()->id)->json('data.id');

    postJson(route('shop.checkout.onepage.customer_note.store'), ['customer_note' => 'Leave it at the door.'])
        ->assertForbidden();

    $this->assertDatabaseHas('cart', [
        'id' => $cartId,
        'customer_note' => null,
    ]);
});

it('should send the shopper back to the cart when there is no cart to leave a note on', function () {
    allowCustomerNote(true);

    postJson(route('shop.checkout.onepage.customer_note.store'), ['customer_note' => 'Leave it at the door.'])
        ->assertForbidden()
        ->assertJsonPath('redirect_url', route('shop.checkout.cart.index'));
});

it('should send the shopper back to the cart when the cart cannot be checked out', function () {
    allowCustomerNote(true);

    $this->setConfig([
        'sales.order_settings.minimum_order.enable' => '1',
        'sales.order_settings.minimum_order.minimum_order_amount' => '500',
    ]);

    $cartId = $this->addProductToCart($this->createSimpleProduct(['price' => ['float_value' => 100]])->id)
        ->json('data.id');

    postJson(route('shop.checkout.onepage.customer_note.store'), ['customer_note' => 'Leave it at the door.'])
        ->assertForbidden()
        ->assertJsonPath('redirect_url', route('shop.checkout.cart.index'));

    $this->assertDatabaseHas('cart', [
        'id' => $cartId,
        'customer_note' => null,
    ]);
});

// ============================================================================
// Place Order
// ============================================================================

it('should place the order with the note left on the cart', function (bool $signedIn) {
    allowCustomerNote(true);

    if ($signedIn) {
        $this->loginAsCustomer();
    }

    $this->prepareCartForCheckout($this->createSimpleProduct()->id);

    postJson(route('shop.checkout.onepage.customer_note.store'), ['customer_note' => 'Leave it at the door.'])
        ->assertOk();

    $order = $this->assertOrderPlaced(postJson(route('shop.checkout.onepage.orders.store')));

    expect($order->customer_note)->toBe('Leave it at the door.');
})->with('shoppers');

it('should place the order without a note when none was left', function () {
    allowCustomerNote(true);

    $order = $this->assertOrderPlaced($this->placeOrder($this->createSimpleProduct()->id));

    expect($order->customer_note)->toBeNull();
});
