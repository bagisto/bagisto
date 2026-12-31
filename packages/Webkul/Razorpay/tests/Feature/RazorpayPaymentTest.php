<?php

use Illuminate\Testing\TestResponse;
use Webkul\Checkout\Facades\Cart;
use Webkul\Checkout\Models\Cart as CartModel;
use Webkul\Razorpay\Payment\RazorpayPayment;
use Webkul\Sales\Models\Invoice;
use Webkul\Sales\Models\Order;
use Webkul\Sales\Models\OrderTransaction;

/**
 * A Razorpay API double that is its own order and payment resource: creating an order records its amount
 * and notes, fetching the order returns them, and fetching the payment reports a capture of that amount.
 */
function razorpayApiStub(string $orderId, string $currency = 'INR'): object
{
    return new class($orderId, $currency)
    {
        /**
         * The subunit amount the order was created for.
         */
        public ?int $orderAmount = null;

        /**
         * The notes the order was created with.
         */
        public array $orderNotes = [];

        /**
         * The order resource, which this double serves itself.
         */
        public object $order;

        /**
         * The payment resource, which this double serves itself.
         */
        public object $payment;

        /**
         * Point both resources at this double.
         */
        public function __construct(private readonly string $orderId, private readonly string $currency)
        {
            $this->order = $this;

            $this->payment = $this;
        }

        /**
         * Record the amount and notes an order is created with, as the order resource does.
         *
         * @param  array<string, mixed>  $data
         * @return array<string, mixed>
         */
        public function create(array $data): array
        {
            $this->orderAmount = $data['amount'];

            $this->orderNotes = $data['notes'] ?? [];

            return [
                'id' => $this->orderId,
                'amount' => $data['amount'],
                'currency' => $data['currency'],
            ];
        }

        /**
         * Return the order when asked for it by id, and otherwise a captured payment for the order's amount.
         */
        public function fetch(string $id): object
        {
            if ($id === $this->orderId) {
                return (object) [
                    'id' => $id,
                    'amount' => $this->orderAmount,
                    'currency' => $this->currency,
                    'notes' => $this->orderNotes,
                ];
            }

            return (object) [
                'id' => $id,
                'order_id' => $this->orderId,
                'amount' => $this->orderAmount,
                'currency' => $this->currency,
                'status' => 'captured',
            ];
        }
    };
}

beforeEach(function (): void {
    $this->setConfig([
        'sales.payment_methods.razorpay.active' => '1',
        'sales.payment_methods.razorpay.sandbox' => '1',
        'sales.payment_methods.razorpay.test_client_id' => 'rzp_test_fake_key',
        'sales.payment_methods.razorpay.test_client_secret' => 'fake_test_secret',
        'sales.payment_methods.razorpay.webhook_test_secret' => 'fake_webhook_secret',
    ]);
});

/**
 * The payment Razorpay would report for a cart paid in full.
 */
function razorpayPaymentFor(object $cart, array $overrides = []): array
{
    return array_merge([
        'order_id' => 'order_test123',
        'amount' => (int) round($cart->base_grand_total * 100),
        'currency' => 'INR',
        'status' => 'captured',
    ], $overrides);
}

/**
 * The Razorpay order Bagisto creates for a cart: its amount, currency and cart.
 */
function razorpayOrderFor(object $cart, array $overrides = []): array
{
    return array_merge([
        'amount' => (int) round($cart->base_grand_total * 100),
        'currency' => 'INR',
        'cart_id' => $cart->id,
    ], $overrides);
}

/**
 * Hit the success route with a signature the gateway accepts, Razorpay reporting the given payment and order.
 * The route's cached controller is dropped, so the request is served by this mock rather than an earlier one.
 */
function razorpaySuccess(array $payment, array $order, array $query = []): TestResponse
{
    $mockRazorpay = test()->mock(RazorpayPayment::class)->makePartial();

    $mockRazorpay->shouldReceive('verifySignature')->andReturn(true);

    $mockRazorpay->shouldReceive('fetchPayment')->andReturn($payment);

    $mockRazorpay->shouldReceive('fetchOrder')->andReturn($order);

    app()->instance(RazorpayPayment::class, $mockRazorpay);

    app('router')->getRoutes()->getByName('razorpay.payment.success')->flushController();

    return test()->get(route('razorpay.payment.success', array_merge([
        'razorpay_payment_id' => 'pay_test123',
        'razorpay_order_id' => 'order_test123',
        'razorpay_signature' => 'test_signature',
    ], $query)));
}

/**
 * The body Razorpay posts to the webhook for an event on the test order and payment.
 */
function razorpayWebhookBody(string $event = 'order.paid'): string
{
    return json_encode([
        'entity' => 'event',
        'event' => $event,
        'contains' => ['payment', 'order'],
        'payload' => [
            'payment' => ['entity' => ['id' => 'pay_test123', 'order_id' => 'order_test123', 'status' => 'captured']],
            'order' => ['entity' => ['id' => 'order_test123', 'status' => 'paid']],
        ],
    ]);
}

/**
 * Post a webhook body signed with the given secret, Razorpay reporting the given payment and order.
 * The route's cached controller is dropped, so the request is served by this mock rather than an earlier one.
 */
function razorpayWebhook(array $payment, array $order, ?string $body = null, string $secret = 'fake_webhook_secret'): TestResponse
{
    $mockRazorpay = test()->mock(RazorpayPayment::class)->makePartial();

    $mockRazorpay->shouldReceive('fetchPayment')->andReturn($payment);

    $mockRazorpay->shouldReceive('fetchOrder')->andReturn($order);

    app()->instance(RazorpayPayment::class, $mockRazorpay);

    app('router')->getRoutes()->getByName('razorpay.payment.webhook')->flushController();

    $body ??= razorpayWebhookBody();

    return test()->call('POST', route('razorpay.payment.webhook'), [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_RAZORPAY_SIGNATURE' => hash_hmac('sha256', $body, $secret),
    ], $body);
}

// ============================================================================
// Redirect
// ============================================================================

it('should redirect back when the Razorpay credentials are invalid', function (): void {
    $this->setConfig([
        'sales.payment_methods.razorpay.test_client_id' => '',
        'sales.payment_methods.razorpay.test_client_secret' => '',
    ]);

    $response = $this->get(route('razorpay.payment.redirect'));

    $response->assertRedirect();

    $response->assertSessionHas('error');
});

it('should redirect back when the cart is not found', function (): void {
    Cart::shouldReceive('getCart')->andReturn(null);

    $response = $this->get(route('razorpay.payment.redirect'));

    $response->assertRedirect();

    $response->assertSessionHas('error');
});

it('should create the Razorpay order and return the drop-in UI view', function (): void {
    $cart = $this->createCartWithItems('razorpay', ['base_currency_code' => 'INR']);

    $mockRazorpay = $this->mock(RazorpayPayment::class)->makePartial();

    $mockRazorpay->shouldReceive('createOrder')->andReturn([
        'id' => 'order_test123',
        'amount' => 33415,
        'currency' => 'INR',
        'receipt' => 'receipt_'.$cart->id,
    ]);

    $mockRazorpay->shouldReceive('preparePaymentData')->andReturn([
        'key' => 'test_key',
        'amount' => 33415,
        'currency' => 'INR',
        'order_id' => 'order_test123',
    ]);

    $this->app->instance(RazorpayPayment::class, $mockRazorpay);

    $response = $this->get(route('razorpay.payment.redirect'));

    $response->assertOk();

    $response->assertViewIs('razorpay::drop-in-ui');

    $response->assertViewHas('payment');
});

it('should send a guest who has to sign in back to checkout instead of creating a Razorpay order', function (): void {
    $this->setConfig('sales.checkout.shopping_cart.allow_guest_checkout', '0');

    $this->createCartWithItems('razorpay', ['base_currency_code' => 'INR']);

    $mockRazorpay = $this->mock(RazorpayPayment::class)->makePartial();

    $mockRazorpay->shouldNotReceive('createOrder');

    $this->app->instance(RazorpayPayment::class, $mockRazorpay);

    $response = $this->get(route('razorpay.payment.redirect'));

    $response->assertRedirect(route('shop.checkout.onepage.index'));
});

// ============================================================================
// Payment Callback
// ============================================================================

it('should process the Razorpay payment and create the order with an invoice', function (): void {
    $cart = $this->createCartWithItems('razorpay', ['base_currency_code' => 'INR']);

    $mockRazorpay = $this->mock(RazorpayPayment::class)->makePartial();

    $mockRazorpay->shouldReceive('verifySignature')->andReturn(true);

    $mockRazorpay->shouldReceive('fetchPayment')->andReturn(razorpayPaymentFor($cart));

    $mockRazorpay->shouldReceive('fetchOrder')->andReturn(razorpayOrderFor($cart));

    $this->app->instance(RazorpayPayment::class, $mockRazorpay);

    $response = $this->get(route('razorpay.payment.success', [
        'razorpay_payment_id' => 'pay_test123',
        'razorpay_order_id' => 'order_test123',
        'razorpay_signature' => 'test_signature',
    ]));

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
        ->and($orderTransaction->transaction_id)->toBe('pay_test123')
        ->and($orderTransaction->status)->toBe('captured')
        ->and($orderTransaction->type)->toBe('razorpay');
});

it('should handle a payment failure gracefully', function (): void {
    $response = $this->get(route('razorpay.payment.success', [
        'razorpay_order_id' => 'order_fail_123',
        'error' => 'payment_failed',
    ]));

    $response->assertRedirect(route('shop.checkout.cart.index'));

    $response->assertSessionHas('error');
});

it('should show the store\'s own payment error rather than text from the link', function (): void {
    $this->get(route('razorpay.payment.success', [
        'razorpay_order_id' => 'order_fail_123',
        'error' => ['description' => 'Your payment failed, call +1 555 0100 to complete it'],
    ]))
        ->assertRedirect(route('shop.checkout.cart.index'))
        ->assertSessionHas('error', trans('razorpay::app.response.something-went-wrong'));
});

it('should redirect to the cart when the signature verification fails', function (): void {
    $cart = CartModel::factory()->create([
        'base_grand_total' => 100.00,
    ]);

    $mockRazorpay = $this->mock(RazorpayPayment::class)->makePartial();

    $mockRazorpay->shouldReceive('verifySignature')->andReturn(false);

    $this->app->instance(RazorpayPayment::class, $mockRazorpay);

    $response = $this->get(route('razorpay.payment.success', [
        'razorpay_payment_id' => 'pay_test_456',
        'razorpay_order_id' => 'order_test_456',
        'razorpay_signature' => 'invalid_signature',
    ]));

    $response->assertRedirect(route('shop.checkout.cart.index'));

    $response->assertSessionHas('error');
});

// ============================================================================
// Payment Verification
// ============================================================================

it('should refuse a payment that does not cover the cart total', function (): void {
    $cart = $this->createCartWithItems('razorpay', ['base_currency_code' => 'INR']);

    razorpaySuccess(razorpayPaymentFor($cart, ['amount' => 100]), razorpayOrderFor($cart))
        ->assertRedirect(route('shop.checkout.cart.index'))
        ->assertSessionHas('error');

    expect(Order::query()->where('cart_id', $cart->id)->exists())->toBeFalse();
});

it('should refuse a payment the gateway has not taken money for', function (): void {
    $cart = $this->createCartWithItems('razorpay', ['base_currency_code' => 'INR']);

    razorpaySuccess(razorpayPaymentFor($cart, ['status' => 'failed']), razorpayOrderFor($cart))
        ->assertRedirect(route('shop.checkout.cart.index'))
        ->assertSessionHas('error');

    expect(Order::query()->where('cart_id', $cart->id)->exists())->toBeFalse();
});

it('should refuse a payment belonging to another Razorpay order', function (): void {
    $cart = $this->createCartWithItems('razorpay', ['base_currency_code' => 'INR']);

    razorpaySuccess(razorpayPaymentFor($cart, ['order_id' => 'order_somebody_else']), razorpayOrderFor($cart))
        ->assertRedirect(route('shop.checkout.cart.index'))
        ->assertSessionHas('error');

    expect(Order::query()->where('cart_id', $cart->id)->exists())->toBeFalse();
});

it('should refuse a payment that already paid for an order', function (): void {
    $cart = $this->createCartWithItems('razorpay', ['base_currency_code' => 'INR']);

    razorpaySuccess(razorpayPaymentFor($cart), razorpayOrderFor($cart))->assertRedirect(route('shop.checkout.onepage.success'));

    $replayCart = $this->createCartWithItems('razorpay', ['base_currency_code' => 'INR']);

    razorpaySuccess(razorpayPaymentFor($replayCart), razorpayOrderFor($replayCart))
        ->assertRedirect(route('shop.checkout.cart.index'))
        ->assertSessionHas('error');

    expect(Order::query()->where('cart_id', $replayCart->id)->exists())->toBeFalse();
});

it('should show the order a payment placed when its success url is opened again', function (): void {
    $cart = $this->createCartWithItems('razorpay', ['base_currency_code' => 'INR']);

    razorpaySuccess(razorpayPaymentFor($cart), razorpayOrderFor($cart))->assertRedirect(route('shop.checkout.onepage.success'));

    $order = Order::query()->where('cart_id', $cart->id)->firstOrFail();

    razorpaySuccess(razorpayPaymentFor($cart), razorpayOrderFor($cart))
        ->assertRedirect(route('shop.checkout.onepage.success'))
        ->assertSessionHas('order_id', $order->id);

    expect(Order::query()->where('cart_id', $cart->id)->count())->toBe(1);
});

it('should place the order at the cart total when the payment carries a convenience fee on top', function (): void {
    $cart = $this->createCartWithItems('razorpay', ['base_currency_code' => 'INR']);

    $amount = (int) round($cart->base_grand_total * 100);

    razorpaySuccess(razorpayPaymentFor($cart, ['amount' => $amount + 236]), razorpayOrderFor($cart))
        ->assertRedirect(route('shop.checkout.onepage.success'));

    $order = Order::query()->where('cart_id', $cart->id)->firstOrFail();

    expect((float) OrderTransaction::query()->where('order_id', $order->id)->value('amount'))
        ->toBe((float) $order->base_grand_total);
});

it('should refuse a payment whose Razorpay order was made for a different cart total', function (int $difference): void {
    $cart = $this->createCartWithItems('razorpay', ['base_currency_code' => 'INR']);

    $orderAmount = (int) round($cart->base_grand_total * 100) + $difference;

    razorpaySuccess(
        razorpayPaymentFor($cart, ['amount' => $orderAmount]),
        razorpayOrderFor($cart, ['amount' => $orderAmount])
    )
        ->assertRedirect(route('shop.checkout.cart.index'))
        ->assertSessionHas('error');

    expect(Order::query()->where('cart_id', $cart->id)->exists())->toBeFalse();
})->with([
    'cart grown since' => [-1000],
    'cart shrunk since' => [1000],
]);

it('should refuse a payment whose Razorpay order was made for another cart', function (): void {
    $cart = $this->createCartWithItems('razorpay', ['base_currency_code' => 'INR']);

    razorpaySuccess(razorpayPaymentFor($cart), razorpayOrderFor($cart, ['cart_id' => $cart->id + 1000]))
        ->assertRedirect(route('shop.checkout.cart.index'))
        ->assertSessionHas('error');

    expect(Order::query()->where('cart_id', $cart->id)->exists())->toBeFalse();
});

// ============================================================================
// Webhook
// ============================================================================

it('should place the order from a signed order.paid webhook when the browser never returns', function (): void {
    $cart = $this->createCartWithItems('razorpay', ['base_currency_code' => 'INR']);

    Cart::resetCart();

    $this->flushSession();

    razorpayWebhook(razorpayPaymentFor($cart), razorpayOrderFor($cart))
        ->assertOk()
        ->assertJson(['status' => 'order_placed']);

    $order = Order::query()->where('cart_id', $cart->id)->firstOrFail();

    expect($order->status)->toBe('processing')
        ->and(OrderTransaction::query()->where('order_id', $order->id)->value('transaction_id'))->toBe('pay_test123')
        ->and(CartModel::query()->find($cart->id)->is_active)->toBeFalsy();
});

it('should refuse a webhook that is not signed with the store webhook secret', function (): void {
    $cart = $this->createCartWithItems('razorpay', ['base_currency_code' => 'INR']);

    razorpayWebhook(razorpayPaymentFor($cart), razorpayOrderFor($cart), secret: 'somebody_else')
        ->assertStatus(400)
        ->assertJson(['status' => 'invalid_signature']);

    expect(Order::query()->where('cart_id', $cart->id)->exists())->toBeFalse();
});

it('should ignore a webhook event other than order.paid', function (): void {
    $cart = $this->createCartWithItems('razorpay', ['base_currency_code' => 'INR']);

    razorpayWebhook(razorpayPaymentFor($cart), razorpayOrderFor($cart), razorpayWebhookBody('payment.failed'))
        ->assertOk()
        ->assertJson(['status' => 'ignored']);

    expect(Order::query()->where('cart_id', $cart->id)->exists())->toBeFalse();
});

it('should place one order however many times the webhook is delivered', function (): void {
    $cart = $this->createCartWithItems('razorpay', ['base_currency_code' => 'INR']);

    razorpayWebhook(razorpayPaymentFor($cart), razorpayOrderFor($cart))->assertJson(['status' => 'order_placed']);

    razorpayWebhook(razorpayPaymentFor($cart), razorpayOrderFor($cart))->assertJson(['status' => 'order_placed']);

    expect(Order::query()->where('cart_id', $cart->id)->count())->toBe(1)
        ->and(OrderTransaction::query()->where('transaction_id', 'pay_test123')->count())->toBe(1);
});

it('should show the order the webhook placed when the browser returns after it', function (): void {
    $cart = $this->createCartWithItems('razorpay', ['base_currency_code' => 'INR']);

    razorpayWebhook(razorpayPaymentFor($cart), razorpayOrderFor($cart))->assertJson(['status' => 'order_placed']);

    $order = Order::query()->where('cart_id', $cart->id)->firstOrFail();

    razorpaySuccess(razorpayPaymentFor($cart), razorpayOrderFor($cart))
        ->assertRedirect(route('shop.checkout.onepage.success'))
        ->assertSessionHas('order_id', $order->id);

    expect(Order::query()->where('cart_id', $cart->id)->count())->toBe(1);
});

it('should not place a second order when the webhook arrives after the browser', function (): void {
    $cart = $this->createCartWithItems('razorpay', ['base_currency_code' => 'INR']);

    razorpaySuccess(razorpayPaymentFor($cart), razorpayOrderFor($cart))->assertRedirect(route('shop.checkout.onepage.success'));

    razorpayWebhook(razorpayPaymentFor($cart), razorpayOrderFor($cart))->assertJson(['status' => 'order_placed']);

    expect(Order::query()->where('cart_id', $cart->id)->count())->toBe(1);
});

it('should place the order when the browser returns without its session', function (): void {
    $cart = $this->createCartWithItems('razorpay', ['base_currency_code' => 'INR']);

    Cart::resetCart();

    $this->flushSession();

    razorpaySuccess(razorpayPaymentFor($cart), razorpayOrderFor($cart))
        ->assertRedirect(route('shop.checkout.onepage.success'));

    expect(Order::query()->where('cart_id', $cart->id)->exists())->toBeTrue();
});

it('should not place an order from a webhook whose Razorpay order no longer matches the cart total', function (): void {
    $cart = $this->createCartWithItems('razorpay', ['base_currency_code' => 'INR']);

    $orderAmount = (int) round($cart->base_grand_total * 100) + 1000;

    razorpayWebhook(
        razorpayPaymentFor($cart, ['amount' => $orderAmount]),
        razorpayOrderFor($cart, ['amount' => $orderAmount])
    )
        ->assertOk()
        ->assertJson(['status' => 'order_not_placed']);

    expect(Order::query()->where('cart_id', $cart->id)->exists())->toBeFalse();
});

// ============================================================================
// Order Amount Rounding
// ============================================================================

it('should place the order when the payment matches the amount the Razorpay order was created for', function (float $price): void {
    $cart = $this->createCartWithItems('razorpay', ['base_currency_code' => 'INR'], [
        'price' => ['float_value' => $price],
    ]);

    $razorpayApi = razorpayApiStub('order_round_1');

    $mockRazorpay = $this->mock(RazorpayPayment::class)->makePartial();

    $mockRazorpay->shouldReceive('getApi')->andReturn($razorpayApi);

    app()->instance(RazorpayPayment::class, $mockRazorpay);

    $this->get(route('razorpay.payment.redirect'))->assertOk();

    $this->get(route('razorpay.payment.success', [
        'razorpay_payment_id' => 'pay_round_1',
        'razorpay_order_id' => 'order_round_1',
        'razorpay_signature' => hash_hmac('sha256', 'order_round_1|pay_round_1', 'fake_test_secret'),
    ]))->assertRedirect(route('shop.checkout.onepage.success'));

    expect(Order::query()->where('cart_id', $cart->id)->exists())->toBeTrue()
        ->and($razorpayApi->orderAmount)->toBe((int) round($price * 100));
})->with([19.99, 156.45, 1169.10, 250.00]);
