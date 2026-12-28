<?php

use Webkul\Attribute\Models\Attribute;
use Webkul\Attribute\Repositories\AttributeOptionRepository;
use Webkul\Attribute\Repositories\AttributeRepository;
use Webkul\Product\Models\Product;

/**
 * Bind an attribute repository that counts how often a family's attribute list is handed out,
 * the list a read used to search for each attribute it reads.
 */
function countFamilyAttributeLists(): AttributeRepository
{
    $repository = new class(app(AttributeOptionRepository::class), app()) extends AttributeRepository
    {
        public int $lists = 0;

        public function getFamilyAttributes($attributeFamily)
        {
            $this->lists++;

            return parent::getFamilyAttributes($attributeFamily);
        }
    };

    app()->instance(AttributeRepository::class, $repository);

    return $repository;
}

// ============================================================================
// Product Family Attributes
// ============================================================================

it('should find a family attribute by its code', function (): void {
    $product = $this->createSimpleProduct();

    $attribute = $product->getFamilyAttribute('price');

    expect($attribute)->toBeInstanceOf(Attribute::class)
        ->and($attribute->code)->toBe('price')
        ->and($product->getFamilyAttribute('no_such_attribute'))->toBeNull();
});

it('should not find an attribute that is not in the product family', function (): void {
    $product = $this->createSimpleProduct();

    $attribute = Attribute::factory()->create(['type' => 'text']);

    expect($product->getFamilyAttribute($attribute->code))->toBeNull()
        ->and(Product::query()->find($product->id)->{$attribute->code})->toBeNull();
});

it('should read the values of the family attributes by code', function (): void {
    $product = $this->createSimpleProduct([
        'name' => ['text_value' => 'Blue Shirt', 'locale' => app()->getLocale()],
        'price' => ['float_value' => 25],
    ]);

    $product = Product::query()->find($product->id);

    expect($product->name)->toBe('Blue Shirt')
        ->and((float) $product->price)->toBe(25.0)
        ->and($product->sku)->toBe($product->getAttributes()['sku'])
        ->and($product->special_price)->toBeNull();
});

it('should search a family attribute list once however many attributes and products are read', function (): void {
    $repository = countFamilyAttributeLists();

    $products = collect(range(1, 5))->map(fn () => $this->createSimpleProduct());

    $codes = ['name', 'price', 'special_price', 'cost', 'weight', 'status', 'visible_individually', 'url_key', 'description', 'short_description'];

    $repository->lists = 0;

    foreach (Product::query()->findMany($products->pluck('id')) as $product) {
        foreach ($codes as $code) {
            $product->{$code};
        }
    }

    expect($repository->lists)->toBeLessThanOrEqual(1);
});
