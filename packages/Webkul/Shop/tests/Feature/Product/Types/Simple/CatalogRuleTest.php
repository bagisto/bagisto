<?php

use Illuminate\Pagination\Cursor;
use Illuminate\Support\Facades\Event;
use Webkul\CatalogRule\Models\CatalogRule;
use Webkul\CatalogRule\Repositories\CatalogRuleRepository;
use Webkul\Product\Helpers\Indexers\Price as PriceIndexer;
use Webkul\Product\Models\ProductPriceIndex;

/**
 * Save a catalog rule with the given changes, the way the admin panel does.
 */
function saveCatalogRule(CatalogRule $catalogRule, array $changes): void
{
    Event::dispatch('promotions.catalog_rule.update.before', $catalogRule->id);

    $savedRule = app(CatalogRuleRepository::class)->update([
        ...$catalogRule->only(['name', 'status', 'action_type', 'discount_amount', 'conditions']),
        'channels' => $catalogRule->channels->pluck('id')->all(),
        'customer_groups' => $catalogRule->customer_groups->pluck('id')->all(),
        ...$changes,
    ], $catalogRule->id);

    Event::dispatch('promotions.catalog_rule.update.after', $savedRule);
}

/**
 * Delete a catalog rule, the way the admin panel does.
 */
function deleteCatalogRule(CatalogRule $catalogRule): void
{
    Event::dispatch('promotions.catalog_rule.delete.before', $catalogRule->id);

    app(CatalogRuleRepository::class)->delete($catalogRule->id);
}

// ============================================================================
// Discounts
// ============================================================================

it('should apply a percentage catalog rule to a simple product', function (array $ruleGroups, ?int $customerGroupId): void {
    $product = $this->createSimpleProduct(['price' => ['float_value' => 1000]]);

    $this->createCatalogRuleForPricing(['action_type' => 'by_percent', 'discount_amount' => 20], $ruleGroups);

    $this->actAsCustomerGroup($customerGroupId);

    $response = $this->addProductToCart($product->id)->assertOk();

    $this->assertCartItemPrice($response, 800);
})->with('customer groups');

it('should apply a fixed catalog rule to a simple product', function (array $ruleGroups, ?int $customerGroupId): void {
    $product = $this->createSimpleProduct(['price' => ['float_value' => 1000]]);

    $this->createCatalogRuleForPricing(['action_type' => 'by_fixed', 'discount_amount' => 150], $ruleGroups);

    $this->actAsCustomerGroup($customerGroupId);

    $response = $this->addProductToCart($product->id)->assertOk();

    $this->assertCartItemPrice($response, 850);
})->with('customer groups');

it('should not apply a catalog rule limited to another customer group to a simple product', function (): void {
    $product = $this->createSimpleProduct(['price' => ['float_value' => 1000]]);

    $this->createCatalogRuleForPricing(['action_type' => 'by_percent', 'discount_amount' => 20], [3]);

    $this->actAsCustomerGroup(2);

    $response = $this->addProductToCart($product->id)->assertOk();

    $this->assertCartItemPrice($response, 1000);
});

// ============================================================================
// Batched Reindexing
// ============================================================================

it('should reprice the products of a saved catalog rule when an earlier batched reindex left its cursor in the request', function (): void {
    $product = $this->createSimpleProduct(['price' => ['float_value' => 1000]]);

    request()->query->add(['cursor' => (new Cursor(['products.id' => $product->id]))->encode()]);

    $this->createCatalogRuleForPricing(['action_type' => 'by_percent', 'discount_amount' => 20]);

    expect($this->listedPrice($product))->toBePrice(800);
});

it('should reprice every product in a full price reindex when an earlier batched reindex left its cursor in the request', function (): void {
    $product = $this->createSimpleProduct(['price' => ['float_value' => 1000]]);

    $this->createCatalogRuleForPricing(['action_type' => 'by_percent', 'discount_amount' => 20]);

    ProductPriceIndex::query()->where('product_id', $product->id)->update(['min_price' => 1000]);

    request()->query->add(['cursor' => (new Cursor(['products.id' => $product->id]))->encode()]);

    app(PriceIndexer::class)->reindexFull();

    expect($this->listedPrice($product))->toBePrice(800);
});

// ============================================================================
// Several Rules
// ============================================================================

it('should keep the discount of a catalog rule in the cart when another rule is saved as inactive', function (): void {
    $product = $this->createSimpleProduct(['price' => ['float_value' => 1000]]);

    $this->createCatalogRuleForPricing(['discount_amount' => 20]);

    $this->createCatalogRuleForPricing(['discount_amount' => 50, 'status' => 0]);

    expect($this->listedPrice($product))->toBePrice(800);

    $response = $this->addProductToCart($product->id, 2)->assertOk();

    $this->assertCartItemPrice($response, 800);
});

it('should keep the discount of the other catalog rule when one of two is disabled', function (int $disabled, float $expectedPrice): void {
    $product = $this->createSimpleProduct(['price' => ['float_value' => 1000]]);

    $rules = [
        $this->createCatalogRuleForPricing(['discount_amount' => 20]),
        $this->createCatalogRuleForPricing(['discount_amount' => 10]),
    ];

    expect($this->listedPrice($product))->toBePrice(720);

    saveCatalogRule($rules[$disabled], ['status' => 0]);

    expect($this->listedPrice($product))->toBePrice($expectedPrice);
})->with([
    'the first rule' => [0, 900],
    'the second rule' => [1, 800],
]);

it('should keep only the discount of the other catalog rule when one of two is deleted', function (int $deleted, float $expectedPrice): void {
    $product = $this->createSimpleProduct(['price' => ['float_value' => 1000]]);

    $rules = [
        $this->createCatalogRuleForPricing(['discount_amount' => 20]),
        $this->createCatalogRuleForPricing(['discount_amount' => 10]),
    ];

    deleteCatalogRule($rules[$deleted]);

    expect($this->listedPrice($product))->toBePrice($expectedPrice);
})->with([
    'the first rule' => [0, 900],
    'the second rule' => [1, 800],
]);

it('should apply the catalog rule held back by an end other rules rule once that one is disabled', function (): void {
    $product = $this->createSimpleProduct(['price' => ['float_value' => 1000]]);

    $endingRule = $this->createCatalogRuleForPricing(['discount_amount' => 20, 'end_other_rules' => 1]);

    $this->createCatalogRuleForPricing(['discount_amount' => 10]);

    expect($this->listedPrice($product))->toBePrice(800);

    saveCatalogRule($endingRule, ['status' => 0]);

    expect($this->listedPrice($product))->toBePrice(900);
});

it('should keep the discount of the other catalog rule when one of two no longer matches the product', function (): void {
    $product = $this->createSimpleProduct(['price' => ['float_value' => 1000]]);

    $narrowedRule = $this->createCatalogRuleForPricing(['discount_amount' => 20]);

    $this->createCatalogRuleForPricing(['discount_amount' => 10]);

    saveCatalogRule($narrowedRule, [
        'conditions' => [
            [
                'attribute' => 'product|sku',
                'operator' => '==',
                'value' => 'another-sku',
                'attribute_type' => 'text',
            ],
        ],
    ]);

    expect($this->listedPrice($product))->toBePrice(900);
});
