<?php

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Webkul\Checkout\Facades\Cart;
use Webkul\Checkout\Models\Cart as CartModel;
use Webkul\Core\Models\CoreConfig;
use Webkul\Customer\Models\Customer;
use Webkul\PayU\Payment\PayU as PayUPayment;
use Webkul\Sales\Models\Invoice;
use Webkul\Sales\Models\Order;
use Webkul\Sales\Models\OrderTransaction;

beforeEach(function (): void {
    Http::preventStrayRequests();

    $this->setConfig([
        'sales.payment_methods.payu.active' => '1',
        'sales.payment_methods.payu.sandbox' => '1',
        'sales.payment_methods.payu.merchant_key' => 'test_merchant_key',
        'sales.payment_methods.payu.merchant_salt' => 'test_merchant_salt',
    ]);
});

// ============================================================================
// Redirect
// ============================================================================

it('should redirect back when the PayU credentials are invalid', function (): void {
    $this->setConfig([
        'sales.payment_methods.payu.merchant_key' => '',
        'sales.payment_methods.payu.merchant_salt' => '',
    ]);

    $response = $this->get(route('payu.redirect'));

    $response->assertRedirect();

    $response->assertSessionHas('error');
});

it('should redirect back when the cart is not found', function (): void {
    Cart::shouldReceive('getCart')->andReturn(null);

    $response = $this->get(route('payu.redirect'));

    $response->assertRedirect();

    $response->assertSessionHas('error');
});

it('should create the PayU payment data and return the redirect view', function (): void {
    $cart = $this->createCartWithItems('payu', ['base_currency_code' => 'INR']);

    $response = $this->get(route('payu.redirect'));

    $response->assertOk();

    $response->assertViewIs('payu::checkout.redirect');

    $response->assertViewHas('paymentUrl');

    $response->assertViewHas('paymentData');

    $paymentData = $response->viewData('paymentData');

    expect($paymentData)->toHaveKey('udf1')
        ->and($paymentData['udf1'])->toBe($cart->id);
});

it('should refuse a cart in a currency PayU does not settle', function (): void {
    $this->createCartWithItems('payu', ['base_currency_code' => 'JPY']);

    $response = $this->get(route('payu.redirect'));

    $response->assertRedirect(route('shop.checkout.cart.index'));

    $response->assertSessionHas('error');
});

it('should send a guest who has to sign in back to checkout instead of building the PayU payment', function (): void {
    $this->setConfig('sales.checkout.shopping_cart.allow_guest_checkout', '0');

    $this->createCartWithItems('payu', ['base_currency_code' => 'INR']);

    $response = $this->get(route('payu.redirect'));

    $response->assertRedirect(route('shop.checkout.onepage.index'));
});

// ============================================================================
// Payment Callbacks
// ============================================================================

it('should process the PayU payment and create the order with an invoice', function (): void {
    $cart = $this->createCartWithItems('payu', ['base_currency_code' => 'INR']);

    $txnid = 'PAYU_TEST123';

    $paymentData = payuSignedResponse($cart, ['txnid' => $txnid]);

    payuGatewayAnswers($paymentData);

    $response = $this->post(route('payu.success'), $paymentData);

    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://test.payu.in/merchant/postservice.php?form=2'
        && $request['key'] === 'test_merchant_key'
        && $request['command'] === 'verify_payment'
        && $request['var1'] === $txnid
        && $request['hash'] === hash('sha512', 'test_merchant_key|verify_payment|'.$txnid.'|test_merchant_salt'));

    $response->assertRedirect(route('shop.checkout.onepage.success'));

    $order = Order::query()->where('cart_id', $cart->id)->first();

    expect($order)->not->toBeNull()
        ->and($order->status)->toBe('processing')
        ->and($order->customer_id)->toBe($cart->customer_id);

    $invoice = Invoice::query()->where('order_id', $order->id)->first();

    expect($invoice)->not->toBeNull()
        ->and($invoice->state)->toBe('paid');

    $orderTransaction = OrderTransaction::query()->where('order_id', $order->id)->first();

    expect($orderTransaction)->not->toBeNull()
        ->and($orderTransaction->transaction_id)->toBe($txnid)
        ->and($orderTransaction->status)->toBe('success')
        ->and($orderTransaction->type)->toBe('payu');
});

it('should handle a payment failure gracefully', function (): void {
    $customer = Customer::factory()->create();

    $cart = CartModel::factory()->create([
        'customer_id' => $customer->id,
        'customer_first_name' => $customer->first_name,
        'customer_last_name' => $customer->last_name,
        'customer_email' => $customer->email,
        'is_guest' => false,
        'base_grand_total' => 100.00,
    ]);

    $txnid = 'PAYU_FAIL_789';

    $response = $this->post(route('payu.failure'), [
        'txnid' => $txnid,
        'status' => 'failure',
        'error' => 'Payment declined',
        'udf1' => $cart->id,
    ]);

    $response->assertRedirect(route('shop.checkout.cart.index'));

    $response->assertSessionHas('error');

    $order = Order::query()->where('cart_id', $cart->id)->first();

    expect($order)->toBeNull();
});

it('should redirect to the cart when the hash verification fails', function (): void {
    $cart = CartModel::factory()->create([
        'base_grand_total' => 100.00,
    ]);

    $txnid = 'PAYU_INVALID_HASH';

    $mockPayU = $this->mock(PayUPayment::class)->makePartial();

    $mockPayU->shouldReceive('verifyHash')->andReturn(false);

    $this->app->instance(PayUPayment::class, $mockPayU);

    $response = $this->post(route('payu.success'), [
        'txnid' => $txnid,
        'status' => 'success',
        'hash' => 'invalid_hash',
        'udf1' => $cart->id,
    ]);

    $response->assertRedirect(route('shop.checkout.cart.index'));

    $response->assertSessionHas('error');
});

it('should handle a payment cancellation', function (): void {
    $cart = CartModel::factory()->create([
        'base_grand_total' => 100.00,
    ]);

    $txnid = 'PAYU_CANCEL_101';

    $response = $this->post(route('payu.cancel'), [
        'txnid' => $txnid,
        'status' => 'userCancelled',
        'udf1' => $cart->id,
    ]);

    $response->assertRedirect(route('shop.checkout.cart.index'));

    $response->assertSessionHas('warning');

    $order = Order::query()->where('cart_id', $cart->id)->first();

    expect($order)->toBeNull();
});

// ============================================================================
// Payment Verification
// ============================================================================

/**
 * The response PayU posts back for a cart paid in full.
 */
function payuResponseFor(object $cart, array $overrides = []): array
{
    return array_merge([
        'txnid' => 'PAYU_TEST_'.$cart->id,
        'mihpayid' => 'MIHPAY_TEST_456',
        'mode' => 'CC',
        'status' => 'success',
        'key' => 'test_merchant_key',
        'amount' => round($cart->base_grand_total, 2),
        'productinfo' => 'Order #'.$cart->id,
        'firstname' => $cart->customer_first_name,
        'email' => $cart->customer_email,
        'hash' => 'valid_hash_value',
        'udf1' => $cart->id,
    ], $overrides);
}

/**
 * The response for a cart, hashed the way PayU hashes it with the given salt.
 */
function payuSignedResponse(object $cart, array $overrides = [], string $salt = 'test_merchant_salt'): array
{
    $response = payuResponseFor($cart, $overrides);

    $response['hash'] = hash('sha512', implode('|', [
        $salt,
        $response['status'],
        '|||||||||'.$response['udf1'],
        $response['email'],
        $response['firstname'],
        $response['productinfo'],
        $response['amount'],
        $response['txnid'],
        $response['key'],
    ]));

    return $response;
}

/**
 * The body PayU answers a verification with, agreeing with the response unless overridden.
 *
 * @param  array<string, mixed>  $response
 * @return array<string, mixed>
 */
function payuVerification(array $response, array $overrides = []): array
{
    return [
        'status' => 1,
        'transaction_details' => [
            $response['txnid'] => array_merge([
                'status' => $response['status'],
                'udf1' => (string) $response['udf1'],
                'amt' => number_format((float) $response['amount'], 2, '.', ''),
            ], $overrides),
        ],
    ];
}

/**
 * Fake PayU's verification endpoint for a response.
 */
function payuGatewayAnswers(array $response, array $overrides = []): void
{
    Http::fake(['*' => Http::response(payuVerification($response, $overrides))]);
}

/**
 * Post a PayU response whose hash the gateway accepts.
 */
function payuSuccess(array $response): TestResponse
{
    $mockPayU = test()->mock(PayUPayment::class)->makePartial();

    $mockPayU->shouldReceive('verifyHash')->andReturn(true);

    app()->instance(PayUPayment::class, $mockPayU);

    return test()->post(route('payu.success'), $response);
}

it('should refuse a response PayU did not mark successful', function (): void {
    $cart = $this->createCartWithItems('payu', ['base_currency_code' => 'INR']);

    $response = payuResponseFor($cart, ['status' => 'failure']);

    payuGatewayAnswers($response);

    payuSuccess($response)
        ->assertRedirect(route('shop.checkout.cart.index'));

    expect(Order::query()->where('cart_id', $cart->id)->exists())->toBeFalse();

    Http::assertSentCount(1);
});

it('should refuse a response paying less than the cart total', function (): void {
    $cart = $this->createCartWithItems('payu', ['base_currency_code' => 'INR']);

    $response = payuResponseFor($cart, ['amount' => 1.00]);

    payuGatewayAnswers($response);

    payuSuccess($response)
        ->assertRedirect(route('shop.checkout.cart.index'));

    expect(Order::query()->where('cart_id', $cart->id)->exists())->toBeFalse();

    Http::assertSentCount(1);
});

it('should refuse a response whose transaction already paid for an order', function (): void {
    $cart = $this->createCartWithItems('payu', ['base_currency_code' => 'INR']);

    $paidCart = $cart;

    Http::fake(function () use (&$paidCart, $cart) {
        return Http::response(payuVerification(payuResponseFor($paidCart, ['txnid' => 'PAYU_TEST_'.$cart->id])));
    });

    payuSuccess(payuResponseFor($cart))->assertRedirect(route('shop.checkout.onepage.success'));

    $replayCart = $this->createCartWithItems('payu', ['base_currency_code' => 'INR']);

    $paidCart = $replayCart;

    payuSuccess(payuResponseFor($replayCart, [
        'txnid' => 'PAYU_TEST_'.$cart->id,
        'udf1' => $replayCart->id,
    ]))->assertRedirect(route('shop.checkout.cart.index'));

    expect(Order::query()->where('cart_id', $replayCart->id)->exists())->toBeFalse();

    Http::assertSentCount(1);
});

it('should place one order however many times PayU reports the same payment', function (): void {
    $cart = $this->createCartWithItems('payu', ['base_currency_code' => 'INR']);

    payuGatewayAnswers(payuResponseFor($cart));

    payuSuccess(payuResponseFor($cart))->assertRedirect(route('shop.checkout.onepage.success'));

    $cart->update(['is_active' => 1]);

    payuSuccess(payuResponseFor($cart))->assertRedirect(route('shop.checkout.onepage.success'));

    expect(Order::query()->where('cart_id', $cart->id)->count())->toBe(1);
});

// ============================================================================
// Server To Server Notification
// ============================================================================

/**
 * Post a PayU notification whose hash the gateway accepts or rejects.
 */
function payuWebhook(array $response, bool $hashVerifies = true): TestResponse
{
    $mockPayU = test()->mock(PayUPayment::class)->makePartial();

    $mockPayU->shouldReceive('verifyHash')->andReturn($hashVerifies);

    app()->instance(PayUPayment::class, $mockPayU);

    return test()->post(route('payu.webhook'), $response);
}

it('should place the order from the notification when the customer never returns to the store', function (): void {
    $cart = $this->createCartWithItems('payu', ['base_currency_code' => 'INR']);

    payuGatewayAnswers(payuResponseFor($cart));

    payuWebhook(payuResponseFor($cart))
        ->assertOk()
        ->assertJson(['status' => 'order_placed']);

    $order = Order::query()->where('cart_id', $cart->id)->first();

    expect($order)->not->toBeNull()
        ->and($order->status)->toBe('processing');

    expect(Invoice::query()->where('order_id', $order->id)->exists())->toBeTrue();

    expect(OrderTransaction::query()->where('order_id', $order->id)->value('transaction_id'))
        ->toBe('PAYU_TEST_'.$cart->id);
});

it('should refuse a notification whose hash does not verify', function (): void {
    $cart = $this->createCartWithItems('payu', ['base_currency_code' => 'INR']);

    payuWebhook(payuResponseFor($cart), false)
        ->assertStatus(400)
        ->assertJson(['status' => 'invalid_hash']);

    expect(Order::query()->where('cart_id', $cart->id)->exists())->toBeFalse();
});

it('should refuse a notification PayU did not mark successful', function (): void {
    $cart = $this->createCartWithItems('payu', ['base_currency_code' => 'INR']);

    $response = payuResponseFor($cart, ['status' => 'failure']);

    payuGatewayAnswers($response);

    payuWebhook($response)
        ->assertOk()
        ->assertJson(['status' => 'order_not_placed']);

    expect(Order::query()->where('cart_id', $cart->id)->exists())->toBeFalse();

    Http::assertSentCount(1);
});

it('should place no second order when the notification follows the customer back to the store', function (): void {
    $cart = $this->createCartWithItems('payu', ['base_currency_code' => 'INR']);

    $response = payuResponseFor($cart);

    payuGatewayAnswers($response);

    payuSuccess($response)->assertRedirect(route('shop.checkout.onepage.success'));

    payuWebhook($response)
        ->assertOk()
        ->assertJson(['status' => 'order_placed']);

    expect(Order::query()->where('cart_id', $cart->id)->count())->toBe(1);
});

// ============================================================================
// Forged Callbacks
// ============================================================================

dataset('payu unconfigured credentials', [
    'never saved' => [[]],
    'placeholders saved' => [[
        'sales.payment_methods.payu.merchant_key' => 'MERCHANT_KEY',
        'sales.payment_methods.payu.merchant_salt' => 'MERCHANT_SALT',
    ]],
]);

/**
 * Put the store's credentials back to unsaved, then save the given ones.
 */
function payuUnconfigure(array $saved): void
{
    CoreConfig::query()->whereIn('code', [
        'sales.payment_methods.payu.merchant_key',
        'sales.payment_methods.payu.merchant_salt',
    ])->delete();

    test()->setConfig($saved);
}

/**
 * The success callback anyone can compute from the public placeholders.
 */
function payuForgedResponse(object $cart): array
{
    return payuSignedResponse($cart, [
        'key' => 'MERCHANT_KEY',
        'amount' => number_format((float) $cart->base_grand_total, 2, '.', ''),
    ], 'MERCHANT_SALT');
}

it('should refuse a success callback forged with the placeholder salt', function (array $saved): void {
    payuUnconfigure($saved);

    $cart = $this->createCartWithItems('payu', ['base_currency_code' => 'INR']);

    $response = payuForgedResponse($cart);

    payuGatewayAnswers($response);

    $this->post(route('payu.success'), $response)
        ->assertRedirect(route('shop.checkout.cart.index'))
        ->assertSessionHas('error');

    expect(Order::query()->where('cart_id', $cart->id)->exists())->toBeFalse();

    Http::assertNothingSent();
})->with('payu unconfigured credentials');

it('should refuse a notification forged with the placeholder salt', function (array $saved): void {
    payuUnconfigure($saved);

    $cart = $this->createCartWithItems('payu', ['base_currency_code' => 'INR']);

    $response = payuForgedResponse($cart);

    payuGatewayAnswers($response);

    $this->post(route('payu.webhook'), $response)
        ->assertStatus(400)
        ->assertJson(['status' => 'invalid_hash']);

    expect(Order::query()->where('cart_id', $cart->id)->exists())->toBeFalse();

    Http::assertNothingSent();
})->with('payu unconfigured credentials');

it('should refuse a correctly signed callback while PayU is inactive', function (string $route): void {
    $this->setConfig('sales.payment_methods.payu.active', '0');

    $cart = $this->createCartWithItems('payu', ['base_currency_code' => 'INR']);

    $response = payuSignedResponse($cart);

    payuGatewayAnswers($response);

    $this->post(route($route), $response);

    expect(Order::query()->where('cart_id', $cart->id)->exists())->toBeFalse();

    Http::assertNothingSent();
})->with(['payu.success', 'payu.webhook']);

it('should refuse a confirmed payment for a cart being paid by another method', function (): void {
    $cart = $this->createCartWithItems('cashondelivery', ['base_currency_code' => 'INR']);

    $response = payuSignedResponse($cart);

    payuGatewayAnswers($response);

    $this->post(route('payu.webhook'), $response)
        ->assertOk()
        ->assertJson(['status' => 'order_not_placed']);

    expect(Order::query()->where('cart_id', $cart->id)->exists())->toBeFalse();
});

// ============================================================================
// Gateway Confirmation
// ============================================================================

it('should refuse a signed success callback the gateway does not confirm', function (array $answer): void {
    $cart = $this->createCartWithItems('payu', ['base_currency_code' => 'INR']);

    $response = payuSignedResponse($cart);

    payuGatewayAnswers($response, $answer);

    $this->post(route('payu.webhook'), $response)
        ->assertOk()
        ->assertJson(['status' => 'order_not_placed']);

    expect(Order::query()->where('cart_id', $cart->id)->exists())->toBeFalse();

    Http::assertSentCount(1);
})->with([
    'failed payment' => [['status' => 'failure']],
    'another cart' => [['udf1' => '0']],
    'short amount' => [['amt' => '1.00']],
]);

it('should refuse a signed success callback when the gateway errors', function (): void {
    $cart = $this->createCartWithItems('payu', ['base_currency_code' => 'INR']);

    $response = payuSignedResponse($cart);

    Http::fake(['*' => Http::response(payuVerification($response), 500)]);

    $this->post(route('payu.webhook'), $response)
        ->assertOk()
        ->assertJson(['status' => 'order_not_placed']);

    expect(Order::query()->where('cart_id', $cart->id)->exists())->toBeFalse();

    Http::assertSentCount(1);
});

it('should refuse a signed success callback when the gateway is unreachable', function (): void {
    $cart = $this->createCartWithItems('payu', ['base_currency_code' => 'INR']);

    $attempts = 0;

    Http::fake(function (Request $request) use (&$attempts) {
        $attempts++;

        return Http::failedConnection()($request);
    });

    $this->post(route('payu.success'), payuSignedResponse($cart))
        ->assertRedirect(route('shop.checkout.cart.index'))
        ->assertSessionHas('error');

    expect(Order::query()->where('cart_id', $cart->id)->exists())->toBeFalse()
        ->and($attempts)->toBe(1);
});
