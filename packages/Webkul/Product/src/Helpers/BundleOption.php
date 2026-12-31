<?php

namespace Webkul\Product\Helpers;

use Webkul\Product\Contracts\Product;
use Webkul\Product\Contracts\ProductBundleOption;

class BundleOption
{
    /**
     * The bundle product.
     *
     * @var Product
     */
    protected $product;

    /**
     * Returns bundle option config.
     *
     * @param  Product  $product
     * @return array<string, mixed[]>
     */
    public function getBundleConfig($product)
    {
        $this->product = $product;

        return [
            'options' => $this->getOptions(),
        ];
    }

    /**
     * Returns bundle options.
     *
     * @return array
     */
    public function getOptions()
    {
        $options = [];

        $this->product->bundle_options->load('bundle_option_products.product.inventories');

        foreach ($this->product->bundle_options as $option) {
            $data = $this->getOptionItemData($option);

            if (
                ! $option->is_required
                && ! count($data['products'])
            ) {
                continue;
            }

            $options[$option->id] = $data;
        }

        usort($options, function (array $a, array $b): int {
            return $a['sort_order'] <=> $b['sort_order'];
        });

        return $options;
    }

    /**
     * Get formed data from bundle option.
     *
     * @param  ProductBundleOption  $option
     * @return array<string, mixed>
     */
    private function getOptionItemData($option): array
    {
        return [
            'id' => $option->id,
            'label' => $option->label,
            'type' => $option->type,
            'is_required' => $option->is_required,
            'products' => $this->getOptionProducts($option),
            'sort_order' => $option->sort_order,
        ];
    }

    /**
     * Get formed data from bundle option product.
     *
     * @param  ProductBundleOption  $option
     */
    private function getOptionProducts($option): array
    {
        $products = [];

        foreach ($option->bundle_option_products as $bundleOptionProduct) {
            if (! $bundleOptionProduct->product->getTypeInstance()->isSaleable()) {
                continue;
            }

            $products[$bundleOptionProduct->id] = [
                'id' => $bundleOptionProduct->id,
                'qty' => $bundleOptionProduct->qty,
                'price' => $bundleOptionProduct->product->getTypeInstance()->getProductPrices(),
                'name' => $bundleOptionProduct->product->name,
                'product_id' => $bundleOptionProduct->product_id,
                'is_default' => $bundleOptionProduct->is_default,
                'sort_order' => $bundleOptionProduct->sort_order,
                'in_stock' => $bundleOptionProduct->product->inventories->sum('qty') >= $bundleOptionProduct->qty,
                'inventory' => $bundleOptionProduct->product->inventories->sum('qty'),
            ];
        }

        usort($products, function (array $a, array $b): int {
            return $a['sort_order'] <=> $b['sort_order'];
        });

        return $products;
    }
}
