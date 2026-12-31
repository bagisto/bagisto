<?php

use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Webkul\Attribute\Models\Attribute;
use Webkul\Category\Models\Category;
use Webkul\Category\Models\CategoryTranslation;
use Webkul\Core\Models\Channel;
use Webkul\Product\Models\Product;
use Webkul\Product\Models\ProductPriceIndex;
use Webkul\Product\Repositories\ProductRepository;

use function Pest\Laravel\get;
use function Pest\Laravel\getJson;

/**
 * Create a category with a translation in the current locale.
 */
function createTestCategory(): Category
{
    return Category::factory()
        ->has(CategoryTranslation::factory(), 'translations')
        ->create();
}

/**
 * Create products in the category, named "<prefix> a", "<prefix> b", ... with the given prices and created a day apart.
 */
function createCategoryProducts(Category $category, array $prices = [100, 200, 300]): Collection
{
    $prefix = Str::lower(Str::random(8));

    $count = count($prices);

    return collect($prices)->map(function (float $price, int $index) use ($category, $prefix, $count) {
        $product = test()->createSimpleProduct([
            'name' => ['text_value' => $prefix.' '.chr(ord('a') + $index), 'locale' => app()->getLocale()],
            'price' => ['float_value' => $price],
        ]);

        $product->categories()->sync([$category->id]);

        Product::query()->whereKey($product->id)->update(['created_at' => now()->subDays($count - $index)]);

        return $product->fresh();
    });
}

/**
 * The ids of the products the storefront lists for the category in the given sort order.
 */
function listedProductIds(Category $category, string $sort): array
{
    return collect(getJson(route('shop.api.products.index', ['category_id' => $category->id, 'sort' => $sort]))
        ->assertOk()
        ->json('data'))
        ->pluck('id')
        ->all();
}

/**
 * Give the product a value for the attribute on the channel, or none when the value is null.
 */
function setChannelValue(Product $product, Attribute $attribute, Channel $channel, mixed $value): void
{
    $product->attribute_values()
        ->where(['attribute_id' => $attribute->id, 'channel' => $channel->code])
        ->delete();

    if ($value === null) {
        return;
    }

    $product->attribute_values()->create([
        'attribute_id' => $attribute->id,
        'channel' => $channel->code,
        $attribute->column_name => $value,
        'unique_id' => implode('|', [$channel->code, $product->id, $attribute->id]),
    ]);
}

/**
 * Index the product at the price on the channel, for every customer group.
 */
function setChannelPrice(Product $product, Channel $channel, float $price): void
{
    ProductPriceIndex::query()
        ->where(['product_id' => $product->id, 'channel_id' => core()->getDefaultChannel()->id])
        ->get()
        ->each(fn (ProductPriceIndex $index): ProductPriceIndex => ProductPriceIndex::query()->updateOrCreate([
            'product_id' => $product->id,
            'customer_group_id' => $index->customer_group_id,
            'channel_id' => $channel->id,
        ], [
            'min_price' => $price,
            'regular_min_price' => $price,
            'max_price' => $price,
            'regular_max_price' => $price,
        ]));
}

// ============================================================================
// Listing
// ============================================================================

it('should list the products of a category', function (): void {
    $category = createTestCategory();

    $product = $this->createSimpleProduct();

    $product->categories()->sync([$category->id]);

    getJson(route('shop.api.products.index', ['category_id' => $category->id]))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $product->id);
});

it('should leave out the products of other categories', function (): void {
    $category = createTestCategory();

    $product = $this->createSimpleProduct();

    $product->categories()->sync([createTestCategory()->id]);

    getJson(route('shop.api.products.index', ['category_id' => $category->id]))
        ->assertOk()
        ->assertJsonCount(0, 'data');
});

// ============================================================================
// Sorting
// ============================================================================

it('should sort the products of a category by name', function (): void {
    $category = createTestCategory();

    $products = createCategoryProducts($category);

    expect(listedProductIds($category, 'name-asc'))->toBe($products->pluck('id')->all())
        ->and(listedProductIds($category, 'name-desc'))->toBe($products->pluck('id')->reverse()->values()->all());
});

it('should sort the products of a category by the date they were created', function (): void {
    $category = createTestCategory();

    $products = createCategoryProducts($category);

    expect(listedProductIds($category, 'created_at-asc'))->toBe($products->pluck('id')->all())
        ->and(listedProductIds($category, 'created_at-desc'))->toBe($products->pluck('id')->reverse()->values()->all());
});

it('should sort the products of a category by price', function (): void {
    $category = createTestCategory();

    $products = createCategoryProducts($category, [300, 100, 200]);

    $byPrice = $products->sortBy(fn (Product $product) => $product->getTypeInstance()->getMinimalPrice())->pluck('id');

    expect(listedProductIds($category, 'price-asc'))->toBe($byPrice->values()->all())
        ->and(listedProductIds($category, 'price-desc'))->toBe($byPrice->reverse()->values()->all());
});

// ============================================================================
// Price Filter
// ============================================================================

it('should list only the products priced within the requested range', function (): void {
    $category = createTestCategory();

    $products = createCategoryProducts($category);

    getJson(route('shop.api.products.index', ['category_id' => $category->id, 'price' => '150,250']))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $products[1]->id);
});

it('should answer a price range that is not numeric without an error', function (): void {
    $category = createTestCategory();

    createCategoryProducts($category);

    getJson(route('shop.api.products.index', ['category_id' => $category->id, 'price' => 'abc,def']))
        ->assertOk()
        ->assertJsonCount(0, 'data');
});

// ============================================================================
// Channels
// ============================================================================

it('should list a product when its page opens on the channel', function (?int $here, int $elsewhere, bool $isListed): void {
    $category = createTestCategory();

    $product = createCategoryProducts($category, [100])->first();

    $otherChannel = Channel::factory()->create();

    $product->channels()->sync([core()->getDefaultChannel()->id, $otherChannel->id]);

    $status = Attribute::query()->where('code', 'status')->first();

    setChannelValue($product, $status, core()->getDefaultChannel(), $here);

    setChannelValue($product, $status, $otherChannel, $elsewhere);

    if ($isListed) {
        get('/'.$product->url_key)->assertOk();
    } else {
        get('/'.$product->url_key)->assertNotFound();
    }

    expect(listedProductIds($category, 'name-asc'))->toBe($isListed ? [$product->id] : []);
})->with([
    'disabled here, enabled elsewhere' => [0, 1, false],
    'enabled here, disabled elsewhere' => [1, 0, true],
    'no status here, enabled elsewhere' => [null, 1, true],
    'no status here, disabled elsewhere' => [null, 0, true],
]);

it('should filter and sort by the price of the channel', function (): void {
    $category = createTestCategory();

    $products = createCategoryProducts($category, [100, 70]);

    setChannelPrice($products[0], Channel::factory()->create(), 50);

    getJson(route('shop.api.products.index', ['category_id' => $category->id, 'price' => '40,60']))
        ->assertOk()
        ->assertJsonCount(0, 'data');

    expect(listedProductIds($category, 'price-asc'))->toBe([$products[1]->id, $products[0]->id]);
});

it('should offer the highest price of the channel as the price filter limit', function (): void {
    $category = createTestCategory();

    $product = createCategoryProducts($category, [100])->first();

    setChannelPrice($product, Channel::factory()->create(), 900);

    getJson(route('shop.api.categories.max_price', $category->id))
        ->assertOk()
        ->assertJsonPath('data.max_price', 100);
});

it('should filter by the value an attribute has on the channel', function (string $type, int $here, int $elsewhere, string $hereFilter, string $elsewhereFilter): void {
    $category = createTestCategory();

    $product = createCategoryProducts($category, [100])->first();

    $attribute = Attribute::factory()->create(['type' => $type, 'is_filterable' => true, 'value_per_channel' => true]);

    setChannelValue($product, $attribute, core()->getDefaultChannel(), $here);

    setChannelValue($product, $attribute, Channel::factory()->create(), $elsewhere);

    getJson(route('shop.api.products.index', ['category_id' => $category->id, $attribute->code => $hereFilter]))
        ->assertOk()
        ->assertJsonCount(1, 'data');

    getJson(route('shop.api.products.index', ['category_id' => $category->id, $attribute->code => $elsewhereFilter]))
        ->assertOk()
        ->assertJsonCount(0, 'data');
})->with([
    'select' => ['select', 1, 2, '1', '2'],
    'price' => ['price', 10, 90, '5,15', '85,95'],
]);

it('should offer the highest value of a price attribute on the channel as its filter limit', function (): void {
    $category = createTestCategory();

    $product = createCategoryProducts($category, [100])->first();

    $attribute = Attribute::factory()->create(['type' => 'price', 'is_filterable' => true, 'value_per_channel' => true]);

    setChannelValue($product, $attribute, core()->getDefaultChannel(), 10);

    setChannelValue($product, $attribute, Channel::factory()->create(), 90);

    getJson(route('shop.api.categories.max_price', ['id' => $category->id, 'attribute_code' => $attribute->code]))
        ->assertOk()
        ->assertJsonPath('data.max_price', 10);
});

it('should read the channel a search is narrowed to instead of the current one', function (): void {
    $otherChannel = Channel::factory()->create();

    $category = createTestCategory();

    $product = createCategoryProducts($category, [100])->first();

    $product->channels()->sync([$otherChannel->id]);

    setChannelValue($product, Attribute::query()->where('code', 'status')->first(), core()->getDefaultChannel(), 0);

    setChannelPrice($product, $otherChannel, 50);

    $products = app(ProductRepository::class)->searchFromDatabase([
        'category_id' => $category->id,
        'channel_id' => $otherChannel->id,
        'status' => 1,
        'price' => '40,60',
    ]);

    expect($products->pluck('id')->all())->toBe([$product->id]);
});
