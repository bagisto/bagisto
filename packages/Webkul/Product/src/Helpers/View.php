<?php

namespace Webkul\Product\Helpers;

use Illuminate\Support\Collection;
use Webkul\Attribute\Repositories\AttributeOptionRepository;
use Webkul\Product\Contracts\Product;

class View
{
    /**
     * Return the product's attributes shown on the product page, each with its label and display value.
     *
     * @param  Product  $product
     * @return array
     */
    public function getAdditionalData($product)
    {
        $data = [];

        $attributes = $product->attribute_family
            ->custom_attributes()
            ->where('attributes.is_visible_on_front', 1)
            ->with('translations')
            ->get();

        $options = $this->getOptions($product, $attributes);

        foreach ($attributes as $attribute) {
            $value = $product->{$attribute->code};

            if ($attribute->type == 'boolean') {
                $value = $value ? 'Yes' : 'No';
            } elseif ($value) {
                if ($attribute->type == 'select') {
                    $attributeOption = $options->get($value);

                    if ($attributeOption) {
                        $value = $attributeOption->label ?? null;

                        if (! $value) {
                            continue;
                        }
                    }
                } elseif (
                    $attribute->type == 'multiselect'
                    || $attribute->type == 'checkbox'
                ) {
                    $labels = [];

                    $attributeOptions = $options->only(explode(',', $value));

                    foreach ($attributeOptions as $attributeOption) {
                        if ($label = $attributeOption->label) {
                            $labels[] = $label;
                        }
                    }

                    $value = implode(', ', $labels);
                }
            }

            $data[] = [
                'id' => $attribute->id,
                'code' => $attribute->code,
                'label' => $attribute->name,
                'value' => $value,
                'admin_name' => $attribute->admin_name,
                'type' => $attribute->type,
            ];
        }

        return $data;
    }

    /**
     * Load the options every select, multiselect and checkbox value points at, with their translations,
     * in one query, keyed by id.
     */
    protected function getOptions(Product $product, Collection $attributes): Collection
    {
        $ids = $attributes
            ->whereIn('type', ['select', 'multiselect', 'checkbox'])
            ->flatMap(fn ($attribute): array => explode(',', (string) $product->{$attribute->code}))
            ->filter()
            ->unique()
            ->values();

        if ($ids->isEmpty()) {
            return collect();
        }

        return app(AttributeOptionRepository::class)
            ->with('translations')
            ->findWhereIn('id', $ids->all())
            ->keyBy('id');
    }
}
