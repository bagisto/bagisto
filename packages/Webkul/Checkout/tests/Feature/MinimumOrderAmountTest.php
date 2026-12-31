<?php

use Webkul\Checkout\Facades\Cart;
use Webkul\Checkout\Models\Cart as CartModel;
use Webkul\Core\Models\Currency;
use Webkul\Core\Models\CurrencyExchangeRate;

/**
 * A cart totalling 100.00 with 10.00 of tax and a 5.00 discount, under the two minimum-order flags.
 */
function cartUnderMinimumOrderFlags(bool $includeTax, bool $includeDiscount): CartModel
{
    test()->setConfig([
        'sales.order_settings.minimum_order.enable' => 1,
        'sales.order_settings.minimum_order.minimum_order_amount' => 90,
        'sales.order_settings.minimum_order.include_tax_to_amount' => (int) $includeTax,
        'sales.order_settings.minimum_order.include_discount_amount' => (int) $includeDiscount,
    ]);

    $cart = CartModel::factory()->create([
        'sub_total' => 100,
        'base_sub_total' => 100,
        'tax_total' => 10,
        'base_tax_total' => 10,
        'discount_amount' => 5,
        'base_discount_amount' => 5,
        'grand_total' => 105,
        'base_grand_total' => 105,
    ]);

    Cart::setCart($cart);

    return $cart;
}

/**
 * A cart of the given base subtotal under a minimum of 50, with 5.00 of tax and a 5.00 discount in
 * the base currency, for a shopper browsing in a currency worth the given rate.
 */
function cartInShopperCurrency(float $rate, float $baseSubTotal): CartModel
{
    test()->setConfig([
        'sales.order_settings.minimum_order.enable' => 1,
        'sales.order_settings.minimum_order.minimum_order_amount' => 50,
    ]);

    $currency = Currency::factory()->create();

    CurrencyExchangeRate::factory()->create([
        'target_currency' => $currency->id,
        'rate' => $rate,
    ]);

    core()->getCurrentChannel()->currencies()->attach($currency->id);

    core()->setCurrentCurrency($currency->code);

    $cart = CartModel::factory()->create([
        'sub_total' => $baseSubTotal * $rate,
        'base_sub_total' => $baseSubTotal,
        'tax_total' => 5 * $rate,
        'base_tax_total' => 5,
        'discount_amount' => 5 * $rate,
        'base_discount_amount' => 5,
    ]);

    Cart::setCart($cart);

    return $cart;
}

// ============================================================================
// The Amount The Minimum Order Rule Is Measured Against
// ============================================================================

it('should measure the configured amount for each combination of the two flags', function (
    bool $includeTax,
    bool $includeDiscount,
    float $expected
): void {
    cartUnderMinimumOrderFlags($includeTax, $includeDiscount);

    expect(Cart::getOrderAmount())->toBePrice($expected);
})->with([
    'neither flag: the subtotal alone' => [false, false, 100.0],
    'tax included: the subtotal plus tax' => [true, false, 110.0],
    'discount included: the subtotal less the discount' => [false, true, 95.0],
    'both flags: the subtotal less the discount' => [true, true, 95.0],
]);

// ============================================================================
// Whether The Cart Clears The Minimum
// ============================================================================

it('should clear a minimum of 90 only where the measured amount reaches it', function (
    bool $includeTax,
    bool $includeDiscount,
    bool $clears
): void {
    cartUnderMinimumOrderFlags($includeTax, $includeDiscount);

    expect(Cart::haveMinimumOrderAmount())->toBe($clears);
})->with([
    'neither flag' => [false, false, true],
    'tax included' => [true, false, true],
    'discount included' => [false, true, true],
    'both flags' => [true, true, true],
]);

it('should ignore the minimum entirely while the rule is switched off', function (): void {
    cartUnderMinimumOrderFlags(false, true);

    test()->setConfig('sales.order_settings.minimum_order.enable', 0);

    expect(Cart::haveMinimumOrderAmount())->toBeTrue();
});

// ============================================================================
// The Error Descriptor The Storefront Reads By Key
// ============================================================================

it('should describe a below-minimum cart with the keys its consumers read by name', function (): void {
    cartUnderMinimumOrderFlags(false, false);

    $this->setConfig('sales.order_settings.minimum_order.minimum_order_amount', 500);

    $errors = Cart::getErrors();

    expect(array_keys($errors))->toBe(['error_code', 'message', 'amount'])
        ->and($errors['error_code'])->toBe('MINIMUM_ORDER_AMOUNT')
        ->and($errors['amount'])->toBe(core()->formatPrice(500));
});

it('should prefer the configured description over the generic minimum-order message', function (): void {
    cartUnderMinimumOrderFlags(false, false);

    $this->setConfig([
        'sales.order_settings.minimum_order.minimum_order_amount' => 500,
        'sales.order_settings.minimum_order.description' => 'Spend a little more.',
    ]);

    expect(Cart::getErrors()['message'])->toBe('Spend a little more.');
});

// ============================================================================
// A Shopper Browsing In Another Currency
// ============================================================================

it('should compare the cart with the minimum in the base currency', function (
    float $rate,
    float $baseSubTotal,
    bool $clears
): void {
    cartInShopperCurrency($rate, $baseSubTotal);

    expect(Cart::haveMinimumOrderAmount())->toBe($clears);
})->with([
    'higher rate: 10 in the base currency is shown as 830' => [83.0, 10.0, false],
    'lower rate: 60 in the base currency is shown as 48' => [0.8, 60.0, true],
]);

it('should measure the tax and the discount in the base currency too', function (
    string $flag,
    float $expected
): void {
    cartInShopperCurrency(2, 50);

    $this->setConfig('sales.order_settings.minimum_order.'.$flag, 1);

    expect(Cart::getOrderAmount())->toBePrice($expected);
})->with([
    'tax included' => ['include_tax_to_amount', 55.0],
    'discount included' => ['include_discount_amount', 45.0],
]);

it('should tell the shopper the minimum in the currency they browse in', function (): void {
    cartInShopperCurrency(2, 10);

    expect(Cart::getErrors()['amount'])->toBe(core()->formatPrice(100));
});
