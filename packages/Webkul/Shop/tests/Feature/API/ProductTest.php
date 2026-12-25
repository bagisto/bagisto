<?php

use Pest\Expectation;

use function Pest\Laravel\get;
use function Pest\Laravel\getJson;

dataset('linked product listings', [
    'related products' => ['related_products', 'shop.api.products.related.index', 'no_of_related_products'],
    'up-sell products' => ['up_sells', 'shop.api.products.up_sell.index', 'no_of_up_sells_products'],
]);

// ============================================================================
// Product Listing API
// ============================================================================

it('should list only new products when asked for them', function (): void {
    $product = $this->createSimpleProduct();

    $response = getJson(route('shop.api.products.index', ['new' => 1, 'sort' => 'created_at-desc']))
        ->assertOk()
        ->assertJsonPath('data.0.id', $product->id)
        ->collect();

    expect($response['data'])->each(function (Expectation $product) {
        return $product->is_new->toBeTrue();
    });
});

it('should list only featured products when asked for them', function (): void {
    $product = $this->createSimpleProduct();

    $response = getJson(route('shop.api.products.index', ['featured' => 1, 'sort' => 'created_at-desc']))
        ->assertOk()
        ->assertJsonPath('data.0.id', $product->id)
        ->collect();

    expect($response['data'])->each(function (Expectation $product) {
        return $product->is_featured->toBeTrue();
    });
});

it('should list the newest product first when sorted by creation date', function (): void {
    $product = $this->createSimpleProduct();

    getJson(route('shop.api.products.index', ['sort' => 'created_at-desc']))
        ->assertOk()
        ->assertJsonIsArray('data')
        ->assertJsonPath('data.0.id', $product->id)
        ->assertJsonPath('data.0.sku', $product->sku);
});

it('should leave inactive products out of the listing', function (): void {
    $product = $this->createSimpleProduct([
        'status' => ['boolean_value' => false, 'channel' => core()->getCurrentChannelCode()],
    ]);

    getJson(route('shop.api.products.index', ['sort' => 'created_at-desc']))
        ->assertOk()
        ->assertJsonMissing(['id' => $product->id]);
});

// ============================================================================
// Related And Up-Sell Products API
// ============================================================================

it('should list only the linked products that have a storefront page', function (string $relation, string $route, string $limit): void {
    $product = $this->createSimpleProduct();

    $disabled = $this->createSimpleProduct([
        'status' => ['boolean_value' => false, 'channel' => core()->getCurrentChannelCode()],
    ]);

    $notVisible = $this->createSimpleProduct(['visible_individually' => ['boolean_value' => false]]);

    $otherChannel = $this->createSimpleProduct();
    $otherChannel->channels()->detach();

    $visible = $this->createSimpleProduct();

    foreach ([$disabled, $notVisible, $otherChannel] as $hidden) {
        get('/'.$hidden->url_key)->assertNotFound();
    }

    get('/'.$visible->url_key)->assertOk();

    $product->{$relation}()->attach([$disabled->id, $notVisible->id, $otherChannel->id, $visible->id]);

    $this->setConfig('catalog.products.product_view_page.'.$limit, 1);

    getJson(route($route, $product->id))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $visible->id);
})->with('linked product listings');

it('should list the linked products up to the configured number', function (string $relation, string $route, string $limit, string $configured, int $expected): void {
    $product = $this->createSimpleProduct();

    $product->{$relation}()->attach([
        $this->createSimpleProduct()->id,
        $this->createSimpleProduct()->id,
        $this->createSimpleProduct()->id,
    ]);

    $this->setConfig('catalog.products.product_view_page.'.$limit, $configured);

    getJson(route($route, $product->id))
        ->assertOk()
        ->assertJsonCount($expected, 'data');
})->with('linked product listings')->with([
    'two' => ['2', 2],
    'none' => ['0', 0],
    'left blank' => ['', 3],
]);
