<?php

use Webkul\Product\Models\Product;

/**
 * Load the product as a model that counts how often it works out an attribute's value.
 */
function countingProduct(Product $product): Product
{
    $model = new class extends Product
    {
        protected $table = 'products';

        public int $lookups = 0;

        public function getForeignKey()
        {
            return 'product_id';
        }

        public function getCustomAttributeValue($attribute)
        {
            $this->lookups++;

            return parent::getCustomAttributeValue($attribute);
        }
    };

    return $model->newQuery()->findOrFail($product->id);
}

// ============================================================================
// Product Attribute Reads
// ============================================================================

it('should work out an attribute with no value once however many times it is read', function (): void {
    $product = countingProduct($this->createSimpleProduct());

    foreach (range(1, 10) as $read) {
        expect($product->special_price)->toBeNull();
    }

    expect($product->lookups)->toBe(1);
});

it('should work out an attribute with a value once however many times it is read', function (): void {
    $product = countingProduct($this->createSimpleProduct(['name' => ['text_value' => 'Blue Shirt', 'locale' => app()->getLocale()]]));

    foreach (range(1, 10) as $read) {
        expect($product->name)->toBe('Blue Shirt');
    }

    expect($product->lookups)->toBe(1);
});

it('should read the values of different attributes independently', function (): void {
    $product = countingProduct($this->createSimpleProduct(['name' => ['text_value' => 'Blue Shirt', 'locale' => app()->getLocale()]]));

    expect($product->special_price)->toBeNull()
        ->and($product->name)->toBe('Blue Shirt')
        ->and($product->special_price)->toBeNull()
        ->and($product->name)->toBe('Blue Shirt')
        ->and($product->lookups)->toBe(2);
});
