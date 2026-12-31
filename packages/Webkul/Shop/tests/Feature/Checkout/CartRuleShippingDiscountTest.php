<?php

use Illuminate\Testing\TestResponse;
use Webkul\Checkout\Facades\Cart;
use Webkul\Tax\Models\TaxCategory;
use Webkul\Tax\Models\TaxMap;
use Webkul\Tax\Models\TaxRate;

use function Pest\Laravel\postJson;

/**
 * Put one unit of a product in the cart, ship it to the default storefront address with the
 * given shipping method, and return the cart the shipping step left behind.
 */
function cartShippedWith(string $shippingMethod): TestResponse
{
    $product = test()->createSimpleProduct();

    test()->addProductToCart($product->id)->assertOk();

    postJson(route('shop.checkout.onepage.addresses.store'), [
        'billing' => array_merge(test()->storefrontAddress(), ['use_for_shipping' => true]),
    ])->assertOk();

    postJson(route('shop.checkout.onepage.shipping_methods.store'), [
        'shipping_method' => $shippingMethod,
    ])->assertOk();

    return test()->getJson(route('shop.api.checkout.cart.index'))->assertOk();
}

/**
 * Estimate the flat rate shipping of the cart to the given country and return the estimate. The first
 * request collects the rates the second one chooses from.
 */
function estimateFlatRateTo(string $country): TestResponse
{
    $address = ['country' => $country, 'state' => 'CA', 'postcode' => '90001'];

    postJson(route('shop.api.checkout.cart.estimate_shipping'), $address)->assertOk();

    Cart::refreshCart();

    return postJson(route('shop.api.checkout.cart.estimate_shipping'), array_merge($address, [
        'shipping_method' => 'flatrate_flatrate',
    ]))->assertOk();
}

/**
 * Tax shipping to the US at the given rate.
 */
function taxShippingToUs(float $rate): void
{
    $taxRate = TaxRate::factory()->create([
        'country' => 'US',
        'state' => '',
        'zip_code' => '*',
        'tax_rate' => $rate,
    ]);

    $taxCategory = TaxCategory::factory()->create();

    TaxMap::factory()->create([
        'tax_category_id' => $taxCategory->id,
        'tax_rate_id' => $taxRate->id,
    ]);

    test()->setConfig('sales.taxes.categories.shipping', $taxCategory->id);
}

// ============================================================================
// Shipping Discount
// ============================================================================

it('should keep the discount of a cart rule that applies to shipping', function (bool $taxedShipping, float $expectedTax): void {
    if ($taxedShipping) {
        taxShippingToUs(10);
    }

    $this->createCartRuleForPricing([
        'action_type' => 'by_percent',
        'discount_amount' => 50,
        'apply_to_shipping' => 1,
        'free_shipping' => 0,
    ]);

    $response = cartShippedWith('flatrate_flatrate');

    $this->assertDatabaseHas('cart_shipping_rates', [
        'cart_id' => $response->json('data.id'),
        'method' => 'flatrate_flatrate',
        'discount_amount' => 5,
        'base_discount_amount' => 5,
    ]);

    expect(Cart::getCart()->selected_shipping_rate->tax_amount)->toBePrice($expectedTax);
})->with([
    'untaxed shipping' => [false, 0.0],
    'taxed shipping' => [true, 0.5],
]);

it('should leave no shipping discount once a cart rule makes shipping free', function (bool $taxedShipping): void {
    if ($taxedShipping) {
        taxShippingToUs(10);
    }

    $this->createCartRuleForPricing([
        'action_type' => 'by_percent',
        'discount_amount' => 50,
        'apply_to_shipping' => 1,
        'free_shipping' => 1,
    ]);

    $response = cartShippedWith('flatrate_flatrate');

    $this->assertDatabaseHas('cart_shipping_rates', [
        'cart_id' => $response->json('data.id'),
        'method' => 'flatrate_flatrate',
        'price' => 0,
        'discount_amount' => 0,
        'base_discount_amount' => 0,
    ]);

    expect(Cart::getCart()->selected_shipping_rate->tax_amount)->toBePrice(0.0);
})->with([
    'untaxed shipping' => [false],
    'taxed shipping' => [true],
]);

it('should discount shipping only when an item meets the product conditions of the cart rule', function (string $operator, float $expectedDiscount): void {
    $otherProduct = $this->createSimpleProduct();

    $this->createCartRuleForPricing([
        'action_type' => 'by_percent',
        'discount_amount' => 50,
        'apply_to_shipping' => 1,
        'free_shipping' => 0,
        'condition_type' => 1,
        'conditions' => [[
            'value' => $otherProduct->sku,
            'operator' => $operator,
            'attribute' => 'product|sku',
            'attribute_type' => 'text',
        ]],
    ]);

    $response = cartShippedWith('flatrate_flatrate');

    $this->assertDatabaseHas('cart_shipping_rates', [
        'cart_id' => $response->json('data.id'),
        'method' => 'flatrate_flatrate',
        'discount_amount' => $expectedDiscount,
        'base_discount_amount' => $expectedDiscount,
    ]);
})->with([
    'no item meets them' => ['==', 0.0],
    'an item meets them' => ['!=', 5.0],
]);

it('should discount shipping when an item meets one of the alternative conditions of the cart rule', function (): void {
    $otherProduct = $this->createSimpleProduct();

    $this->createCartRuleForPricing([
        'action_type' => 'by_percent',
        'discount_amount' => 50,
        'apply_to_shipping' => 1,
        'free_shipping' => 0,
        'condition_type' => 2,
        'conditions' => [[
            'value' => $otherProduct->sku,
            'operator' => '!=',
            'attribute' => 'product|sku',
            'attribute_type' => 'text',
        ], [
            'value' => '1000000',
            'operator' => '>=',
            'attribute' => 'cart|base_sub_total',
            'attribute_type' => 'price',
        ]],
    ]);

    $response = cartShippedWith('flatrate_flatrate');

    $this->assertDatabaseHas('cart_shipping_rates', [
        'cart_id' => $response->json('data.id'),
        'method' => 'flatrate_flatrate',
        'discount_amount' => 5,
        'base_discount_amount' => 5,
    ]);
});

it('should keep checking the cart conditions of a cart rule that applies to shipping', function (string $value, float $expectedDiscount): void {
    $this->createCartRuleForPricing([
        'action_type' => 'by_percent',
        'discount_amount' => 50,
        'apply_to_shipping' => 1,
        'free_shipping' => 0,
        'condition_type' => 1,
        'conditions' => [[
            'value' => $value,
            'operator' => '==',
            'attribute' => 'cart|shipping_method',
            'attribute_type' => 'select',
        ]],
    ]);

    $response = cartShippedWith('flatrate_flatrate');

    $this->assertDatabaseHas('cart_shipping_rates', [
        'cart_id' => $response->json('data.id'),
        'method' => 'flatrate_flatrate',
        'discount_amount' => $expectedDiscount,
        'base_discount_amount' => $expectedDiscount,
    ]);
})->with([
    'the chosen shipping method' => ['flatrate', 5.0],
    'another shipping method' => ['free', 0.0],
]);

// ============================================================================
// Shipping Estimates
// ============================================================================

it('should check the country of a cart rule that applies to shipping against the estimated address', function (bool $configurable, string $ruleCountry, bool $savedAddress, float $expectedDiscount): void {
    $this->createCartRuleForPricing([
        'action_type' => 'by_percent',
        'discount_amount' => 50,
        'apply_to_shipping' => 1,
        'free_shipping' => 0,
        'condition_type' => 1,
        'conditions' => [[
            'value' => $ruleCountry,
            'operator' => '==',
            'attribute' => 'cart|country',
            'attribute_type' => 'select',
        ]],
    ]);

    $response = $configurable
        ? $this->addConfigurableProductToCart($this->createConfigurableProduct())
        : $this->addProductToCart($this->createSimpleProduct()->id);

    $response->assertOk();

    if ($savedAddress) {
        postJson(route('shop.checkout.onepage.addresses.store'), [
            'billing' => array_merge($this->storefrontAddress(), ['use_for_shipping' => true]),
        ])->assertOk();
    }

    $response = estimateFlatRateTo('FR');

    expect($response->json('data.cart.shipping_discount_amount'))->toBePrice($expectedDiscount);
})->with([
    'simple product' => [false],
    'configurable product' => [true],
])->with([
    'the estimated country, no saved address' => ['FR', false, 5.0],
    'another country, no saved address' => ['DE', false, 0.0],
    'the estimated country, another one saved' => ['FR', true, 5.0],
    'the saved country, another one estimated' => ['US', true, 0.0],
]);

it('should check the country of a cart rule against the estimated address when it discounts the items', function (string $actionType, float $discountAmount, string $ruleCountry, bool $savedAddress, float $expectedDiscount): void {
    $this->createCartRuleForPricing([
        'action_type' => $actionType,
        'discount_amount' => $discountAmount,
        'apply_to_shipping' => 0,
        'free_shipping' => 0,
        'condition_type' => 1,
        'conditions' => [[
            'value' => $ruleCountry,
            'operator' => '==',
            'attribute' => 'cart|country',
            'attribute_type' => 'select',
        ]],
    ]);

    foreach (range(1, 2) as $_) {
        $product = $this->createSimpleProduct(['price' => ['float_value' => 100]]);

        $this->addProductToCart($product->id)->assertOk();
    }

    if ($savedAddress) {
        postJson(route('shop.checkout.onepage.addresses.store'), [
            'billing' => array_merge($this->storefrontAddress(), ['use_for_shipping' => true]),
        ])->assertOk();
    }

    $response = estimateFlatRateTo('FR');

    expect($response->json('data.cart.discount_amount'))->toBePrice($expectedDiscount);
})->with([
    'fixed amount per item' => ['by_fixed', 5.0],
    'fixed amount for the whole cart' => ['cart_fixed', 10.0],
])->with([
    'the estimated country, no saved address' => ['FR', false, 10.0],
    'another country, no saved address' => ['DE', false, 0.0],
    'the estimated country, another one saved' => ['FR', true, 10.0],
    'the saved country, another one estimated' => ['US', true, 0.0],
]);

it('should check the country of a free shipping cart rule against the estimated address', function (string $ruleCountry, float $expectedAmount): void {
    $this->createCartRuleForPricing([
        'action_type' => 'by_percent',
        'discount_amount' => 0,
        'apply_to_shipping' => 0,
        'free_shipping' => 1,
        'condition_type' => 1,
        'conditions' => [[
            'value' => $ruleCountry,
            'operator' => '==',
            'attribute' => 'cart|country',
            'attribute_type' => 'select',
        ]],
    ]);

    $this->addProductToCart($this->createSimpleProduct()->id)->assertOk();

    $response = estimateFlatRateTo('FR');

    expect($response->json('data.cart.shipping_amount'))->toBePrice($expectedAmount);
})->with([
    'the estimated country' => ['FR', 0.0],
    'another country' => ['DE', 10.0],
]);

it('should keep the coupon of the saved address when a shipping estimate does not meet its cart rule', function (int $applyToShipping): void {
    $this->createCouponCartRule('SAVEDUS', [
        'action_type' => 'by_percent',
        'discount_amount' => 50,
        'apply_to_shipping' => $applyToShipping,
        'free_shipping' => 0,
        'condition_type' => 1,
        'conditions' => [[
            'value' => 'US',
            'operator' => '==',
            'attribute' => 'cart|country',
            'attribute_type' => 'select',
        ]],
    ]);

    $product = $this->createSimpleProduct(['price' => ['float_value' => 100]]);

    $this->addProductToCart($product->id)->assertOk();

    postJson(route('shop.checkout.onepage.addresses.store'), [
        'billing' => array_merge($this->storefrontAddress(), ['use_for_shipping' => true]),
    ])->assertOk();

    $this->applyCoupon('SAVEDUS')->assertOk();

    $response = estimateFlatRateTo('FR');

    expect($response->json('data.cart.coupon_code'))->toBe('SAVEDUS')
        ->and($response->json('data.cart.discount_amount'))->toBePrice(0.0)
        ->and($response->json('data.cart.shipping_discount_amount'))->toBePrice(0.0);

    Cart::refreshCart();

    $response = $this->getJson(route('shop.api.checkout.cart.index'))->assertOk();

    expect($response->json('data.coupon_code'))->toBe('SAVEDUS')
        ->and($response->json('data.discount_amount'))->toBePrice(50.0 + 5 * $applyToShipping);
})->with([
    'items only' => [0],
    'items and shipping' => [1],
]);

it('should remove the coupon of a disabled cart rule when shipping is estimated', function (): void {
    $cartRule = $this->createCouponCartRule('GONE', [
        'action_type' => 'by_percent',
        'discount_amount' => 50,
        'apply_to_shipping' => 1,
        'free_shipping' => 0,
    ]);

    $this->addProductToCart($this->createSimpleProduct()->id)->assertOk();

    $this->applyCoupon('GONE')->assertOk();

    $cartRule->update(['status' => 0]);

    Cart::refreshCart();

    $response = estimateFlatRateTo('FR');

    expect($response->json('data.cart.coupon_code'))->toBeNull()
        ->and($response->json('data.cart.discount_amount'))->toBePrice(0.0);

    Cart::refreshCart();

    $response = $this->getJson(route('shop.api.checkout.cart.index'))->assertOk();

    expect($response->json('data.coupon_code'))->toBeNull();
});
