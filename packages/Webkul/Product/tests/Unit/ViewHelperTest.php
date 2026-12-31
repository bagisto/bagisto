<?php

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Webkul\Attribute\Models\Attribute;
use Webkul\Attribute\Models\AttributeOption;
use Webkul\Product\Helpers\View as ViewHelper;
use Webkul\Product\Models\Product;
use Webkul\Product\Models\ProductAttributeValue;

/**
 * Add an attribute shown on the product page to the product's family, with options labelled as given
 * (an empty label is an option with no label in this locale), and return the attribute and its options.
 *
 * @return array<int, Model|Collection<int|string, Illuminate\Database\Eloquent\Collection<int, Model>|Model>>
 */
function specAttribute(Product $product, string $type, string $name, array $labels = []): array
{
    $attribute = Attribute::factory()->create([
        'type' => $type,
        'is_visible_on_front' => true,
        app()->getLocale() => ['name' => $name],
    ]);

    $options = collect($labels)->map(function ($label, $index) use ($attribute) {
        return AttributeOption::factory()->create([
            'attribute_id' => $attribute->id,
            'sort_order' => $index,
            ...($label === '' ? [] : [app()->getLocale() => ['label' => $label]]),
        ]);
    });

    DB::table('attribute_group_mappings')->insert([
        'attribute_id' => $attribute->id,
        'attribute_group_id' => $product->attribute_family->attribute_groups()->value('id'),
        'position' => 100 + $attribute->id,
    ]);

    return [$attribute, $options];
}

/**
 * Save the product's value of an attribute.
 */
function specValue(Product $product, Attribute $attribute, mixed $value): void
{
    ProductAttributeValue::query()->create([
        'product_id' => $product->id,
        'attribute_id' => $attribute->id,
        ProductAttributeValue::$attributeTypeFields[$attribute->type] => $value,
        'unique_id' => $product->id.'|'.$attribute->id,
    ]);
}

/**
 * The spec sheet rows by attribute code: label and value.
 */
function specSheet(Product $product): array
{
    return collect(app(ViewHelper::class)->getAdditionalData(Product::query()->find($product->id)))
        ->mapWithKeys(fn ($row): array => [$row['code'] => [$row['label'], $row['value']]])
        ->all();
}

/**
 * The queries that read the given table, from the log, whatever the engine's quoting and the table prefix.
 */
function queriesOn(string $table): int
{
    $table = preg_quote(DB::getTablePrefix().$table, '/');

    return collect(DB::getQueryLog())
        ->filter(fn ($query): int|false => preg_match('/from\s+[`"]?'.$table.'[`"]?(\s|$)/i', $query['query']))
        ->count();
}

// ============================================================================
// Product Page Attribute Table
// ============================================================================

it('should show each attribute with the labels of the options it holds', function (): void {
    $product = Product::factory()->create();

    [$material, $materials] = specAttribute($product, 'select', 'Material', ['Cotton', 'Wool']);
    [$features, $featureOptions] = specAttribute($product, 'multiselect', 'Features', ['Waterproof', 'Breathable', 'Recycled']);
    [$care, $careOptions] = specAttribute($product, 'checkbox', 'Care', ['Hand wash', 'Dry clean']);
    [$organic] = specAttribute($product, 'boolean', 'Organic');
    [$origin] = specAttribute($product, 'text', 'Made in');

    specValue($product, $material, $materials[1]->id);
    specValue($product, $features, $featureOptions[2]->id.','.$featureOptions[0]->id);
    specValue($product, $care, $careOptions[0]->id);
    specValue($product, $organic, true);
    specValue($product, $origin, 'Portugal');

    expect(specSheet($product))->toMatchArray([
        $material->code => ['Material', 'Wool'],
        $features->code => ['Features', 'Waterproof, Recycled'],
        $care->code => ['Care', 'Hand wash'],
        $organic->code => ['Organic', 'Yes'],
        $origin->code => ['Made in', 'Portugal'],
    ]);
});

it('should leave out a select attribute whose option has no label and keep an unknown option as stored', function (): void {
    $product = Product::factory()->create();

    [$unlabelled, $unlabelledOptions] = specAttribute($product, 'select', 'Finish', ['']);
    [$removed] = specAttribute($product, 'select', 'Pattern', ['Striped']);
    [$features, $featureOptions] = specAttribute($product, 'multiselect', 'Features', ['', 'Breathable']);

    specValue($product, $unlabelled, $unlabelledOptions[0]->id);
    specValue($product, $removed, 999999);
    specValue($product, $features, $featureOptions[0]->id.','.$featureOptions[1]->id);

    $sheet = specSheet($product);

    expect($sheet)->not->toHaveKey($unlabelled->code)
        ->and($sheet[$removed->code])->toBe(['Pattern', 999999])
        ->and($sheet[$features->code])->toBe(['Features', 'Breathable']);
});

it('should read the attribute names and option labels in a fixed number of queries however many attributes are shown', function (): void {
    $product = Product::factory()->create();

    $codes = [];

    foreach (range(1, 4) as $index) {
        [$select, $selectOptions] = specAttribute($product, 'select', "Select {$index}", ['One', 'Two']);
        [$multiselect, $multiselectOptions] = specAttribute($product, 'multiselect', "Multiselect {$index}", ['One', 'Two']);

        specValue($product, $select, $selectOptions[0]->id);
        specValue($product, $multiselect, $multiselectOptions->pluck('id')->join(','));

        array_push($codes, $select->code, $multiselect->code);
    }

    $product = Product::query()->find($product->id);

    $product->attribute_values;

    DB::flushQueryLog();

    DB::enableQueryLog();

    $rows = app(ViewHelper::class)->getAdditionalData($product);

    expect(array_column($rows, 'code'))->toContain(...$codes)
        ->and(queriesOn('attribute_translations'))->toBeLessThanOrEqual(1)
        ->and(queriesOn('attribute_options'))->toBeLessThanOrEqual(1)
        ->and(queriesOn('attribute_option_translations'))->toBeLessThanOrEqual(1);
});
