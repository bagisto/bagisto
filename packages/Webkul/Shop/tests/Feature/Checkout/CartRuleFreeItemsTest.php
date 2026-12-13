<?php

use function Pest\Laravel\getJson;

// ============================================================================
// Fixed Amount Discount To The Whole Cart
// ============================================================================

it('should split a fixed cart discount between free and paid items', function (array $prices, float $expectedDiscount) {
    $this->createCartRuleForPricing([
        'action_type' => 'cart_fixed',
        'discount_amount' => 10,
        'conditions' => null,
    ]);

    foreach ($prices as $price) {
        $product = $this->createSimpleProduct(['price' => ['float_value' => $price]]);

        $this->addProductToCart($product->id)->assertOk();
    }

    $response = getJson(route('shop.api.checkout.cart.index'))->assertOk();

    expect((float) $response->json('data.discount_amount'))->toBe($expectedDiscount)
        ->and($response->json('data.items'))->toHaveCount(count($prices));
})->with([
    'free items only' => [[0, 0], 0.0],
    'a free item and a paid one' => [[0, 50], 10.0],
    'paid items only' => [[30, 50], 10.0],
]);
