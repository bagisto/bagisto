<?php

namespace Webkul\DataTransfer\Helpers\Importers\Product;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Webkul\Product\Repositories\ProductRepository;

class SKUStorage
{
    /**
     * Delimiter for SKU information
     */
    private const string DELIMITER = '|';

    /**
     * Items contains SKU as key and product information as value
     */
    protected array $items = [];

    /**
     * Columns which will be selected from database
     */
    protected array $selectColumns = [
        'id',
        'type',
        'sku',
        'attribute_family_id',
    ];

    /**
     * Create a new helper instance.
     */
    public function __construct(protected ProductRepository $productRepository) {}

    /**
     * Initialize storage
     */
    public function init(): void
    {
        $this->items = [];

        $this->load();
    }

    /**
     * Load the SKU
     */
    public function load(array $skus = []): void
    {
        if ($skus === []) {
            $products = $this->productRepository->all($this->selectColumns);
        } else {
            $products = $this->productRepository->findWhereIn(
                DB::raw('LOWER('.DB::getTablePrefix().'products.sku)'),
                array_map(fn ($sku): string => $this->key((string) $sku), $skus),
                $this->selectColumns
            );
        }

        foreach ($products as $product) {
            $this->set($product->sku, [
                'id' => $product->id,
                'type' => $product->type,
                'attribute_family_id' => $product->attribute_family_id,
            ]);
        }
    }

    /**
     * Get SKU information
     *
     * @param  array<string, mixed>  $data
     */
    public function set(string $sku, array $data): self
    {
        $this->items[$this->key($sku)] = implode(self::DELIMITER, [
            $data['id'],
            $data['type'],
            $data['attribute_family_id'],
            $sku,
        ]);

        return $this;
    }

    /**
     * Check if SKU exists
     */
    public function has(string $sku): bool
    {
        return isset($this->items[$this->key($sku)]);
    }

    /**
     * Get SKU information
     */
    public function get(string $sku): ?array
    {
        if (! $this->has($sku)) {
            return null;
        }

        $data = explode(self::DELIMITER, $this->items[$this->key($sku)]);

        return [
            'id' => $data[0],
            'type' => $data[1],
            'attribute_family_id' => $data[2],
            'sku' => $data[3] ?? $sku,
        ];
    }

    /**
     * Return SKU filtered by product type
     */
    public function getByType(string $type): ?array
    {
        return Arr::where($this->items, function (string $row, string $key) use ($type): bool {
            return str_contains($row, '|'.$type.'|');
        });
    }

    /**
     * Is storage is empty
     */
    public function isEmpty(): int
    {
        return $this->items === [];
    }

    /**
     * Normalise a SKU so that lookups match regardless of case, as the catalogue treats it.
     */
    public function key(string $sku): string
    {
        return mb_strtolower($sku);
    }
}
