<?php

use Webkul\Core\Helpers\CacheGeneration;
use Webkul\Core\Repositories\CoreConfigRepository;
use Webkul\Paypal\Payment\SmartButton;
use Webkul\Sales\Models\Order;

use function Pest\Laravel\get;
use function Pest\Laravel\postJson;

/**
 * A PayPal order for the given amount, shaped the way the SDK returns one.
 *
 * @return array<string, array<int|string, mixed>|string>
 */
function paypalOrder($cart, ?float $amount = null, string $status = 'APPROVED', int $units = 1): array
{
    $unit = [
        'amount' => [
            'value' => number_format($amount ?? $cart->grand_total, 2, '.', ''),
            'currency_code' => $cart->cart_currency_code,
        ],
    ];

    return [
        'id' => 'PAYPAL-ORDER-1',
        'intent' => 'CAPTURE',
        'status' => $status,
        'payer' => ['email_address' => $cart->customer_email],
        'purchase_units' => array_fill(0, $units, $unit),
    ];
}

/**
 * The same order as PayPal reports it once the money has been taken.
 *
 * @param  array<string, mixed>  $order
 */
function capturedPaypalOrder(array $order): array
{
    $order['status'] = 'COMPLETED';

    $order['purchase_units'][0]['payments']['captures'][] = [
        'id' => 'PAYPAL-CAPTURE-1',
        'amount' => $order['purchase_units'][0]['amount'],
    ];

    return $order;
}

/**
 * Swap the PayPal SDK for one returning the given order, asserting whether it captured.
 */
function fakeSmartButton(array $order, bool $captures): void
{
    test()->partialMock(SmartButton::class, function ($mock) use ($order, $captures): void {
        if (! $captures) {
            $mock->shouldReceive('getOrder')->andReturn($order);

            $mock->shouldNotReceive('captureOrder');

            return;
        }

        $captured = false;

        $mock->shouldReceive('captureOrder')->once()->andReturnUsing(function () use (&$captured, $order): array {
            $captured = true;

            return capturedPaypalOrder($order);
        });

        $mock->shouldReceive('getOrder')->andReturnUsing(function () use (&$captured, $order) {
            return $captured ? capturedPaypalOrder($order) : $order;
        });
    });
}

/**
 * Hit the capture endpoint for a PayPal order id.
 */
function captureSmartButtonOrder()
{
    return postJson(route('paypal.smart_button.capture_order'), [
        'orderData' => ['orderID' => 'PAYPAL-ORDER-1'],
    ]);
}

// ============================================================================
// Nothing Is Captured For An Amount That Is Not The Cart's
// ============================================================================

it('should not capture when PayPal approved less than the cart comes to', function (): void {
    $cart = $this->createCartWithItems('paypal_smart_button');

    fakeSmartButton(paypalOrder($cart, 1.00), captures: false);

    captureSmartButtonOrder()
        ->assertForbidden()
        ->assertJsonPath('redirect_url', route('shop.checkout.cart.index'));

    expect(Order::query()->where('cart_id', $cart->id)->exists())->toBeFalse();
});

it('should not capture an order the shopper has not approved', function (): void {
    $cart = $this->createCartWithItems('paypal_smart_button');

    fakeSmartButton(paypalOrder($cart, status: 'CREATED'), captures: false);

    captureSmartButtonOrder()->assertForbidden();

    expect(Order::query()->where('cart_id', $cart->id)->exists())->toBeFalse();
});

it('should not capture an order carrying more than one purchase unit', function (): void {
    $cart = $this->createCartWithItems('paypal_smart_button');

    fakeSmartButton(paypalOrder($cart, units: 2), captures: false);

    captureSmartButtonOrder()->assertForbidden();

    expect(Order::query()->where('cart_id', $cart->id)->exists())->toBeFalse();
});

it('should not capture when PayPal approved another currency', function (): void {
    $cart = $this->createCartWithItems('paypal_smart_button');

    $order = paypalOrder($cart);

    $order['purchase_units'][0]['amount']['currency_code'] = $cart->cart_currency_code === 'EUR' ? 'USD' : 'EUR';

    fakeSmartButton($order, captures: false);

    captureSmartButtonOrder()->assertForbidden();

    expect(Order::query()->where('cart_id', $cart->id)->exists())->toBeFalse();
});

// ============================================================================
// Nothing Is Captured For A Guest Who Has To Sign In
// ============================================================================

it('should not capture for a guest while guest checkout is off', function (): void {
    $this->setConfig('sales.checkout.shopping_cart.allow_guest_checkout', '0');

    $cart = $this->createCartWithItems('paypal_smart_button');

    fakeSmartButton(paypalOrder($cart), captures: false);

    captureSmartButtonOrder()
        ->assertForbidden()
        ->assertJsonPath('redirect_url', route('shop.checkout.cart.index'));

    expect(Order::query()->where('cart_id', $cart->id)->exists())->toBeFalse();
});

// ============================================================================
// A Matching Approval Still Places The Order
// ============================================================================

it('should capture and place the order when the approved amount is the cart total', function (): void {
    $cart = $this->createCartWithItems('paypal_smart_button');

    fakeSmartButton(paypalOrder($cart), captures: true);

    captureSmartButtonOrder()
        ->assertOk()
        ->assertJsonPath('success', true);

    expect(Order::query()->where('cart_id', $cart->id)->count())->toBe(1);
});

// ============================================================================
// A Failed Call Says Why
// ============================================================================

it('should report our own failure message rather than an empty body', function (): void {
    $this->createCartWithItems('paypal_smart_button');

    test()->partialMock(SmartButton::class, function ($mock): void {
        $mock->shouldReceive('getOrder')->andThrow(new Exception('Please specify a payment method'));
    });

    captureSmartButtonOrder()
        ->assertBadRequest()
        ->assertJsonPath('message', 'Please specify a payment method');
});

it('should pass a gateway failure through as the gateway reported it', function (): void {
    $this->createCartWithItems('paypal_smart_button');

    test()->partialMock(SmartButton::class, function ($mock): void {
        $mock->shouldReceive('getOrder')->andThrow(new Exception('{"error":"invalid_client"}'));
    });

    captureSmartButtonOrder()
        ->assertBadRequest()
        ->assertJsonPath('error', 'invalid_client');
});

it('should not leak a database or runtime error to the shopper', function (): void {
    $this->createCartWithItems('paypal_smart_button');

    test()->partialMock(SmartButton::class, function ($mock): void {
        $mock->shouldReceive('getOrder')->andThrow(new ErrorException('Undefined array key "token" in /var/www/secret.php'));
    });

    captureSmartButtonOrder()
        ->assertBadRequest()
        ->assertJsonPath('message', trans('paypal::app.errors.something-went-wrong'))
        ->assertDontSee('secret.php');
});

// ============================================================================
// A Switched Off Smart Button Serves Nothing
// ============================================================================

it('should not create or capture a PayPal order while the smart button is disabled', function (): void {
    $cart = $this->createCartWithItems('paypal_smart_button');

    $this->setConfig('sales.payment_methods.paypal_smart_button.active', 0);

    CacheGeneration::bump(CoreConfigRepository::class);

    fakeSmartButton(paypalOrder($cart), captures: false);

    get(route('paypal.smart_button.create_order'))->assertNotFound();

    captureSmartButtonOrder()->assertNotFound();

    expect(Order::query()->where('cart_id', $cart->id)->exists())->toBeFalse();
});
