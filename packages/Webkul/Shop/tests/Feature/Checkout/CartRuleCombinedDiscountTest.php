<?php

/**
 * Create the given cart rules in order, put the quantity of a 100.00 product in the cart and
 * return the cart's discount.
 */
function discountWithCartRules(array $cartRules, int $quantity): float
{
    foreach ($cartRules as $sortOrder => $cartRule) {
        test()->createCartRuleForPricing(array_merge([
            'conditions' => null,
            'sort_order' => $sortOrder,
        ], $cartRule));
    }

    $product = test()->createSimpleProduct(['price' => ['float_value' => 100]]);

    return (float) test()->addProductToCart($product->id, $quantity)
        ->assertOk()
        ->json('data.discount_amount');
}

// ============================================================================
// Rules With A Maximum Quantity
// ============================================================================

it('should add the discount of a cart rule with a maximum quantity to the one of an earlier rule', function (array $cartRule, float $expectedDiscount) {
    $discount = discountWithCartRules([
        ['action_type' => 'by_fixed', 'discount_amount' => 50],
        $cartRule,
    ], 4);

    expect($discount)->toBe($expectedDiscount);
})->with([
    'fixed amount' => [['action_type' => 'by_fixed', 'discount_amount' => 10, 'discount_quantity' => 1], 210.0],
    'percentage of the price left by the earlier rule' => [['action_type' => 'by_percent', 'discount_amount' => 10, 'discount_quantity' => 1], 205.0],
    'fixed amount to the whole cart' => [['action_type' => 'cart_fixed', 'discount_amount' => 10, 'discount_quantity' => 1], 210.0],
    'buy x get y free on what the earlier rule left' => [['action_type' => 'buy_x_get_y', 'discount_amount' => 1, 'discount_step' => 1, 'discount_quantity' => 2], 250.0],
]);

it('should not discount more than the price of the maximum quantity with one cart rule', function () {
    $discount = discountWithCartRules([
        ['action_type' => 'by_fixed', 'discount_amount' => 150, 'discount_quantity' => 2],
    ], 4);

    expect($discount)->toBe(200.0);
});

it('should not discount more than the price of the item with several cart rules', function () {
    $discount = discountWithCartRules([
        ['action_type' => 'by_fixed', 'discount_amount' => 80],
        ['action_type' => 'by_fixed', 'discount_amount' => 60],
    ], 4);

    expect($discount)->toBe(400.0);
});

it('should not let a cart rule discount the units beyond its maximum quantity', function () {
    $discount = discountWithCartRules([
        ['action_type' => 'by_fixed', 'discount_amount' => 80],
        ['action_type' => 'by_fixed', 'discount_amount' => 60, 'discount_quantity' => 3],
    ], 4);

    expect($discount)->toBe(380.0);
});
