<?php

use Webkul\Checkout\Models\Cart;
use Webkul\Core\Models\Currency;
use Webkul\Core\Models\CurrencyExchangeRate;

/**
 * Create the given cart rules in order, put the quantity of a 100.00 product in the cart and
 * return the cart.
 */
function cartWithCartRules(array $cartRules, int $quantity, array $extra = []): Cart
{
    foreach ($cartRules as $sortOrder => $cartRule) {
        test()->createCartRuleForPricing(array_merge([
            'conditions' => null,
            'sort_order' => $sortOrder,
        ], $cartRule));
    }

    $product = test()->createSimpleProduct(['price' => ['float_value' => 100]]);

    $cartId = test()->addProductToCart($product->id, $quantity, $extra)
        ->assertOk()
        ->json('data.id');

    return Cart::query()->findOrFail($cartId);
}

// ============================================================================
// One Rule
// ============================================================================

it('should give a cart rule its whole discount when it is the only rule', function (array $cartRule, float $expectedDiscount): void {
    $cart = cartWithCartRules([$cartRule], 4);

    expect($cart->discount_amount)->toBePrice($expectedDiscount);
})->with([
    'percentage' => [['action_type' => 'by_percent', 'discount_amount' => 10], 40],
    'fixed amount' => [['action_type' => 'by_fixed', 'discount_amount' => 50], 200],
    'fixed amount to the whole cart' => [['action_type' => 'cart_fixed', 'discount_amount' => 30], 30],
    'buy x get y free' => [['action_type' => 'buy_x_get_y', 'discount_amount' => 1, 'discount_step' => 1], 200],
    'fixed amount with a maximum above the quantity' => [['action_type' => 'by_fixed', 'discount_amount' => 50, 'discount_quantity' => 10], 200],
    'percentage with a maximum quantity' => [['action_type' => 'by_percent', 'discount_amount' => 10, 'discount_quantity' => 1], 10],
]);

it('should not discount more than the price of the maximum quantity with one cart rule', function (): void {
    $cart = cartWithCartRules([
        ['action_type' => 'by_fixed', 'discount_amount' => 150, 'discount_quantity' => 2],
    ], 4);

    expect($cart->discount_amount)->toBePrice(200);
});

// ============================================================================
// Rules With A Maximum Quantity
// ============================================================================

it('should add the discount of a cart rule with a maximum quantity to the one of an earlier rule', function (array $cartRule, float $expectedDiscount): void {
    $cart = cartWithCartRules([
        ['action_type' => 'by_fixed', 'discount_amount' => 50],
        $cartRule,
    ], 4);

    expect($cart->discount_amount)->toBePrice($expectedDiscount);
})->with([
    'fixed amount' => [['action_type' => 'by_fixed', 'discount_amount' => 10, 'discount_quantity' => 1], 210],
    'percentage of the price left by the earlier rule' => [['action_type' => 'by_percent', 'discount_amount' => 10, 'discount_quantity' => 1], 205],
    'fixed amount to the whole cart' => [['action_type' => 'cart_fixed', 'discount_amount' => 10, 'discount_quantity' => 1], 210],
    'buy x get y free on what the earlier rule left' => [['action_type' => 'buy_x_get_y', 'discount_amount' => 1, 'discount_step' => 1, 'discount_quantity' => 2], 250],
]);

it('should apply a later cart rule to the price left after a rule with a maximum quantity', function (): void {
    $cart = cartWithCartRules([
        ['action_type' => 'by_fixed', 'discount_amount' => 50],
        ['action_type' => 'by_fixed', 'discount_amount' => 10, 'discount_quantity' => 1],
        ['action_type' => 'by_percent', 'discount_amount' => 10],
    ], 4);

    expect($cart->discount_amount)->toBePrice(229);
});

it('should not discount more than the price of the item with several cart rules', function (): void {
    $cart = cartWithCartRules([
        ['action_type' => 'by_fixed', 'discount_amount' => 80],
        ['action_type' => 'by_fixed', 'discount_amount' => 60],
    ], 4);

    expect($cart->discount_amount)->toBePrice(400);
});

it('should not let a cart rule discount the units beyond its maximum quantity', function (): void {
    $cart = cartWithCartRules([
        ['action_type' => 'by_fixed', 'discount_amount' => 80],
        ['action_type' => 'by_fixed', 'discount_amount' => 60, 'discount_quantity' => 3],
    ], 4);

    expect($cart->discount_amount)->toBePrice(380);
});

// ============================================================================
// Currencies
// ============================================================================

it('should cap a cart rule with a maximum quantity in the base and the cart currency alike', function (): void {
    $currency = Currency::factory()->create();

    CurrencyExchangeRate::factory()->create([
        'target_currency' => $currency->id,
        'rate' => 2,
    ]);

    core()->getCurrentChannel()->currencies()->attach($currency->id);

    $cart = cartWithCartRules([
        ['action_type' => 'by_fixed', 'discount_amount' => 80],
        ['action_type' => 'by_fixed', 'discount_amount' => 60, 'discount_quantity' => 3],
    ], 4, ['currency' => $currency->code]);

    expect($cart->cart_currency_code)->toBe($currency->code)
        ->and($cart->base_discount_amount)->toBePrice(380)
        ->and($cart->discount_amount)->toBePrice(760);
});
