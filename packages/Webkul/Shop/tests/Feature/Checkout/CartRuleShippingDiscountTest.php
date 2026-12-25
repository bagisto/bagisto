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

    expect((float) Cart::getCart()->selected_shipping_rate->tax_amount)->toBe($expectedTax);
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

    expect((float) Cart::getCart()->selected_shipping_rate->tax_amount)->toBe(0.0);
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
