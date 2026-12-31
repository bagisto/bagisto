<?php

namespace Webkul\Product\Repositories;

use DateTimeInterface;
use Illuminate\Container\Container;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\DB;
use Webkul\Attribute\Enums\AttributeTypeEnum;
use Webkul\Attribute\Repositories\AttributeRepository;
use Webkul\Core\Contracts\Channel;
use Webkul\Core\Eloquent\Repository;
use Webkul\Customer\Repositories\CustomerRepository;
use Webkul\Marketing\Repositories\SearchSynonymRepository;
use Webkul\Product\Contracts\Product;
use Webkul\Product\Enums\SearchContextEnum;
use Webkul\Product\Enums\SearchEngineEnum;
use Webkul\Product\Services\Search\SearchEngineManager;

class ProductRepository extends Repository
{
    /**
     * Search context (storefront or admin).
     */
    protected SearchContextEnum $searchContext = SearchContextEnum::STOREFRONT;

    /**
     * Create a new repository instance.
     */
    public function __construct(
        protected CustomerRepository $customerRepository,
        protected AttributeRepository $attributeRepository,
        protected ProductAttributeValueRepository $productAttributeValueRepository,
        protected SearchSynonymRepository $searchSynonymRepository,
        protected SearchEngineManager $searchEngineManager,
        Container $container
    ) {
        parent::__construct($container);
    }

    /**
     * Specify model class name.
     */
    public function model(): string
    {
        return Product::class;
    }

    /**
     * Whether any product created before the given time has no price index.
     */
    public function hasUnindexedPrices(DateTimeInterface $createdBefore): bool
    {
        return $this->model->newQuery()
            ->where('created_at', '<', $createdBefore)
            ->whereDoesntHave('price_indices')
            ->exists();
    }

    /**
     * Create product.
     *
     * @return Product
     */
    public function create(array $data)
    {
        $typeInstance = app(config('product_types.'.$data['type'].'.class'));

        return $typeInstance->create($data);
    }

    /**
     * Update product.
     *
     * @param  int  $id
     * @param  array  $attributes
     * @return Product
     */
    public function update(array $data, $id, $attributes = [])
    {
        $product = $this->findOrFail($id);

        $product = DB::transaction(
            fn () => $product->getTypeInstance()->update($data, $id, $attributes)
        );

        $product->refresh();

        return $product;
    }

    /**
     * Suggest products based on query.
     */
    public function getSuggestions(?string $query): ?string
    {
        if (empty($query)) {
            return null;
        }

        return $this->searchEngineManager
            ->engine($this->searchContext)
            ->getSuggestions($query);
    }

    /**
     * Copy product.
     *
     * @param  int  $id
     * @return Product
     */
    public function copy($id)
    {
        $product = $this->with([
            'attribute_family',
            'categories',
            'customer_group_prices',
            'inventories',
            'inventory_sources',
        ])->findOrFail($id);

        if ($product->parent_id) {
            throw new \Exception(trans('product::app.datagrid.variant-already-exist-message'));
        }

        return DB::transaction(function () use ($product) {
            return $product->getTypeInstance()->copy();
        });
    }

    /**
     * Set the search context (storefront or admin).
     */
    public function setSearchContext(SearchContextEnum $context): self
    {
        $this->searchContext = $context;

        return $this;
    }

    /**
     * Return product by filtering through attribute values.
     *
     * @param  string  $code
     * @param  mixed  $value
     * @return Product
     */
    public function findByAttributeCode($code, $value)
    {
        $attribute = $this->attributeRepository->findOneByField('code', $code);

        $attributeValues = $this->productAttributeValueRepository->findWhere([
            'attribute_id' => $attribute->id,
            $attribute->column_name => $value,
        ]);

        if ($attribute->value_per_channel) {
            if ($attribute->value_per_locale) {
                $filteredAttributeValues = $attributeValues
                    ->where('channel', core()->getRequestedChannelCode())
                    ->where('locale', core()->getRequestedLocaleCode());

                if ($filteredAttributeValues->isEmpty()) {
                    $filteredAttributeValues = $attributeValues
                        ->where('channel', core()->getRequestedChannelCode())
                        ->where('locale', core()->getDefaultLocaleCodeFromDefaultChannel());
                }

                if ($filteredAttributeValues->isEmpty()) {
                    $filteredAttributeValues = $attributeValues;
                }
            } else {
                $filteredAttributeValues = $attributeValues
                    ->where('channel', core()->getRequestedChannelCode());
            }
        } else {
            if ($attribute->value_per_locale) {
                $filteredAttributeValues = $attributeValues
                    ->where('locale', core()->getRequestedLocaleCode());

                if ($filteredAttributeValues->isEmpty()) {
                    $filteredAttributeValues = $attributeValues
                        ->where('locale', core()->getDefaultLocaleCodeFromDefaultChannel());
                }

                if ($filteredAttributeValues->isEmpty()) {
                    $filteredAttributeValues = $attributeValues;
                }
            } else {
                $filteredAttributeValues = $attributeValues;
            }
        }

        return $filteredAttributeValues->first()?->product;
    }

    /**
     * Retrieve product from slug without throwing an exception.
     */
    public function findBySlug(string $slug): ?Product
    {
        $engine = $this->searchEngineManager->engine($this->searchContext);

        $productId = $engine->findBySlug($slug);

        if ($productId) {
            return $this->find($productId);
        }

        return $this->findByAttributeCode('url_key', $slug);
    }

    /**
     * Retrieve product from slug.
     */
    public function findBySlugOrFail(string $slug): ?Product
    {
        $product = $this->findBySlug($slug);

        if (! $product instanceof Product) {
            throw (new ModelNotFoundException)->setModel(
                $this->model::class, $slug
            );
        }

        return $product;
    }

    /**
     * Get all products.
     *
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
    public function getAll(array $params = [])
    {
        $driver = $this->searchEngineManager->engineCode($this->searchContext);

        if ($driver !== SearchEngineEnum::DATABASE->value) {
            return $this->searchFromExternalEngine($params);
        }

        return $this->searchFromDatabase($params);
    }

    /**
     * Get the products of a query that have a storefront page. The limit counts only those, so a hidden product does
     * not take the place of a visible one.
     */
    public function getVisibleInStorefront($query, $limit = null): Collection
    {
        $products = $query
            ->with(['attribute_values', 'channels'])
            ->get()
            ->filter(fn ($product): bool => $product->isVisibleInStorefront())
            ->values();

        return is_numeric($limit) ? $products->take((int) $limit) : $products;
    }

    /**
     * Search product from database.
     *
     * @param  array<string, mixed>  $params
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
    public function searchFromDatabase(array $params = [])
    {
        $params['url_key'] ??= null;

        if (! empty($params['query'])) {
            $params['name'] = $params['query'];
        }

        $query = $this->with([
            'attribute_family',
            'images',
            'videos',
            'attribute_values',
            'price_indices',
            'inventory_indices',
            'reviews',
            'variants',
            'variants.attribute_family',
            'variants.attribute_values',
            'variants.price_indices',
            'variants.inventory_indices',
        ])->scopeQuery(function ($query) use ($params) {
            $prefix = DB::getTablePrefix();

            $qb = $query
                ->select('products.*')
                ->leftJoin('products as variants', DB::raw('COALESCE('.$prefix.'variants.parent_id, '.$prefix.'variants.id)'), '=', 'products.id')
                ->leftJoin('product_price_indices', function ($join) use ($params): void {
                    $customerGroup = $this->customerRepository->getCurrentGroup();

                    $join->on('products.id', '=', 'product_price_indices.product_id')
                        ->where('product_price_indices.customer_group_id', $customerGroup->id)
                        ->where('product_price_indices.channel_id', $this->getSearchedChannel($params)->id);
                });

            $this->applyCategoryFilter($qb, $params);

            $this->applyChannelFilter($qb, $params);

            $this->applyTypeFilter($qb, $params);

            $this->applyPriceFilter($qb, $params);

            $filterableAttributes = $this->attributeRepository->getProductDefaultAttributes(array_keys($params));

            $this->applyPriceAttributeFilters($qb, $params, $filterableAttributes);

            $this->applyCoreAttributeFilters($qb, $params, $filterableAttributes);

            $this->applyCustomAttributeFilters($qb, $params, $filterableAttributes, $prefix);

            return $this->applySorting($qb, $params, $prefix);
        });

        $limit = $this->getPerPageLimit($params);

        return $query->paginate($limit);
    }

    /**
     * Search products via external search engine (Elasticsearch, Algolia, etc).
     *
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
    public function searchFromExternalEngine(array $params = [])
    {
        $currentPage = Paginator::resolveCurrentPage('page');

        $limit = $this->getPerPageLimit($params);

        $sortOptions = $this->getSortOptions($params);

        $engine = $this->searchEngineManager->engine($this->searchContext);

        $indices = $engine->search($params, [
            'from' => ($currentPage * $limit) - $limit,
            'limit' => $limit,
            'sort' => $sortOptions['sort'],
            'order' => $sortOptions['order'],
        ]);

        $query = $this->with([
            'attribute_family',
            'images',
            'videos',
            'attribute_values',
            'price_indices',
            'inventory_indices',
            'reviews',
            'variants',
            'variants.attribute_family',
            'variants.attribute_values',
            'variants.price_indices',
            'variants.inventory_indices',
        ])->scopeQuery(function ($query) use ($params, $indices) {
            $qb = $query
                ->select('products.*')
                ->whereIn('products.id', $indices['ids']);

            if (
                ! empty($params['type'])
                && $params['type'] === 'simple'
                && ! empty($params['exclude_customizable_products'])
            ) {
                $qb->leftJoin('product_customizable_options', 'products.id', '=', 'product_customizable_options.product_id')
                    ->whereNull('product_customizable_options.id');
            }

            $table = DB::getTablePrefix().$query->getModel()->getTable();

            $qb->orderByRaw(db_grammar()->orderByField($table.'.id', $indices['ids']));

            return $qb;
        });

        $items = $indices['total'] ? $query->get() : [];

        return new LengthAwarePaginator($items, $indices['total'], $limit, $currentPage, [
            'path' => request()->url(),
            'query' => $params,
        ]);
    }

    /**
     * Fetch per page limit from toolbar helper. Adapter for this repository.
     */
    public function getPerPageLimit(array $params): int
    {
        return product_toolbar()->getLimit($params);
    }

    /**
     * Fetch sort option from toolbar helper. Adapter for this repository.
     */
    public function getSortOptions(array $params): array
    {
        return product_toolbar()->getOrder($params);
    }

    /**
     * Returns product's super attribute with options.
     *
     * @param  Product  $product
     * @return array
     */
    public function getSuperAttributes($product)
    {
        $superAttributes = [];

        foreach ($product->super_attributes as $key => $attribute) {
            $superAttributes[$key] = $attribute->toArray();

            foreach ($attribute->options as $option) {
                $superAttributes[$key]['options'][] = [
                    'id' => $option->id,
                    'admin_name' => $option->admin_name,
                    'sort_order' => $option->sort_order,
                    'swatch_value' => $option->swatch_value,
                ];
            }
        }

        return $superAttributes;
    }

    /**
     * Get the ids of the configurable, bundle and grouped products whose prices are built from the given products.
     */
    public function getCompositeParentIds(array $productIds): array
    {
        if ($productIds === []) {
            return [];
        }

        $configurableIds = $this->findWhereIn('id', $productIds, ['parent_id'])
            ->pluck('parent_id')
            ->filter();

        $bundleAndGroupedIds = $this->scopeQuery(function ($query) use ($productIds) {
            return $query
                ->whereHas('bundle_options.bundle_option_products', function ($optionProducts) use ($productIds): void {
                    $optionProducts->whereIn($optionProducts->qualifyColumn('product_id'), $productIds);
                })
                ->orWhereHas('grouped_products', function ($groupedProducts) use ($productIds): void {
                    $groupedProducts->whereIn($groupedProducts->qualifyColumn('associated_product_id'), $productIds);
                });
        })->all(['id'])->pluck('id');

        return $configurableIds
            ->merge($bundleAndGroupedIds)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Return category product maximum price.
     *
     * @param  array  $params
     * @return float
     */
    public function getMaxPrice($params = [])
    {
        return $this->searchEngineManager
            ->engine($this->searchContext)
            ->getMaxPrice($params);
    }

    /**
     * The channel whose prices and attribute values the search reads: the one it is narrowed to, or
     * the requested one.
     *
     * @param  array<string, mixed>  $params
     */
    protected function getSearchedChannel(array $params): Channel
    {
        $requestedChannel = core()->getRequestedChannel();

        $channelId = (int) ($params['channel_id'] ?? 0);

        if (
            ! $channelId
            || $channelId === $requestedChannel->id
        ) {
            return $requestedChannel;
        }

        return core()->getAllChannels()->find($channelId) ?? $requestedChannel;
    }

    /**
     * Join the values of an attribute, only those of the given channel when it has one per channel.
     */
    protected function joinAttributeValues($qb, $attribute, string $alias, Channel $channel, string $table = 'products'): void
    {
        $qb->leftJoin('product_attribute_values as '.$alias, function ($join) use ($attribute, $alias, $channel, $table): void {
            $join->on($table.'.id', '=', $alias.'.product_id')
                ->where($alias.'.attribute_id', $attribute->id);

            if ($attribute->value_per_channel) {
                $join->where($alias.'.channel', $channel->code);
            }
        });
    }

    /**
     * Narrow the search to the given comma separated category ids.
     *
     * @param  array<string, mixed>  $params
     */
    protected function applyCategoryFilter($qb, array $params): void
    {
        if (! empty($params['category_id'])) {
            $qb->leftJoin('product_categories', 'product_categories.product_id', '=', 'products.id')
                ->whereIn('product_categories.category_id', explode(',', $params['category_id']));
        }
    }

    /**
     * Narrow the search to the given comma separated channel ids.
     *
     * @param  array<string, mixed>  $params
     */
    protected function applyChannelFilter($qb, array $params): void
    {
        if (! empty($params['channel_id'])) {
            $qb->leftJoin('product_channels', 'products.id', '=', 'product_channels.product_id')
                ->where('product_channels.channel_id', explode(',', $params['channel_id']));
        }
    }

    /**
     * Narrow the search to one product type, excluding customizable simples when asked.
     *
     * @param  array<string, mixed>  $params
     */
    protected function applyTypeFilter($qb, array $params): void
    {
        if (! empty($params['type'])) {
            $qb->where('products.type', $params['type']);

            if (
                $params['type'] === 'simple'
                && ! empty($params['exclude_customizable_products'])
            ) {
                $qb->leftJoin('product_customizable_options', 'products.id', '=', 'product_customizable_options.product_id')
                    ->whereNull('product_customizable_options.id');
            }
        }
    }

    /**
     * Narrow the search to the indexed price range, converted to the base currency.
     *
     * @param  array<string, mixed>  $params
     */
    protected function applyPriceFilter($qb, array $params): void
    {
        if (! empty($params['price'])) {
            $priceRange = explode(',', $params['price']);

            $qb->whereBetween('product_price_indices.min_price', [
                core()->convertToBasePrice((float) current($priceRange)),
                core()->convertToBasePrice((float) end($priceRange)),
            ]);
        }
    }

    /**
     * Narrow the search by every price typed attribute other than price itself.
     */
    protected function applyPriceAttributeFilters($qb, array $params, $filterableAttributes): void
    {
        foreach ($filterableAttributes as $priceAttribute) {
            if (
                $priceAttribute->type !== AttributeTypeEnum::PRICE->value
                || $priceAttribute->code === 'price'
                || empty($params[$priceAttribute->code])
            ) {
                continue;
            }

            $range = explode(',', $params[$priceAttribute->code]);
            $alias = $priceAttribute->code.'_price_range_values';

            $this->joinAttributeValues($qb, $priceAttribute, $alias, $this->getSearchedChannel($params));

            $qb->whereBetween($alias.'.float_value', [
                core()->convertToBasePrice((float) current($range)),
                core()->convertToBasePrice((float) end($range)),
            ]);
        }
    }

    /**
     * Narrow the search by name, status, visibility and url key, expanding search synonyms for the name
     * and reading a value the channel does not have as the attribute's default, as the product page does.
     */
    protected function applyCoreAttributeFilters($qb, array $params, $filterableAttributes): void
    {
        $attributes = $filterableAttributes->whereIn('code', [
            'name',
            'status',
            'visible_individually',
            'url_key',
        ]);

        $channel = $this->getSearchedChannel($params);

        foreach ($attributes as $attribute) {
            $alias = $attribute->code.'_product_attribute_values';

            $this->joinAttributeValues($qb, $attribute, $alias, $channel);

            if ($attribute->code == 'name') {
                $synonyms = $this->searchSynonymRepository->getSynonymsByQuery(urldecode($params['name']));

                $qb->where(function ($subQuery) use ($alias, $synonyms): void {
                    foreach ($synonyms as $synonym) {
                        $subQuery->orWhere($alias.'.text_value', db_grammar()->caseInsensitiveLike(), '%'.$synonym.'%');
                    }
                });
            } elseif ($attribute->code == 'url_key') {
                if (empty($params['url_key'])) {
                    $qb->whereNotNull($alias.'.text_value');
                } else {
                    $qb->where($alias.'.text_value', db_grammar()->caseInsensitiveLike(), '%'.urldecode($params['url_key']).'%');
                }
            } else {
                if (is_null($params[$attribute->code])) {
                    continue;
                }

                $qb->where(function ($subQuery) use ($alias, $attribute): void {
                    $subQuery->where($alias.'.'.$attribute->column_name, 1);

                    if (
                        $attribute->value_per_channel
                        && $attribute->default_value
                    ) {
                        $subQuery->orWhereNull($alias.'.'.$attribute->column_name);
                    }
                });
            }
        }
    }

    /**
     * Narrow the search by the remaining filterable attributes, matching a product or any of its variants.
     */
    protected function applyCustomAttributeFilters($qb, array $params, $filterableAttributes, string $prefix): void
    {
        $attributes = $filterableAttributes->whereNotIn('code', [
            'name',
            'status',
            'visible_individually',
            'url_key',
        ])->filter(function ($attribute): bool {
            return $attribute->type !== AttributeTypeEnum::PRICE->value;
        });

        if ($attributes->isNotEmpty()) {
            $channel = $this->getSearchedChannel($params);

            $qb->where(function ($filterQuery) use ($qb, $params, $attributes, $prefix, $channel): void {
                $aliases = [
                    'products' => 'product_attribute_values',
                    'variants' => 'variant_attribute_values',
                ];

                foreach ($aliases as $table => $tableAlias) {
                    $filterQuery->orWhere(function ($subFilterQuery) use ($qb, $params, $attributes, $prefix, $channel, $table, $tableAlias): void {
                        foreach ($attributes as $attribute) {
                            $alias = $attribute->code.'_'.$tableAlias;

                            $this->joinAttributeValues($qb, $attribute, $alias, $channel, $table);

                            if (in_array($attribute->type, [
                                AttributeTypeEnum::CHECKBOX->value,
                                AttributeTypeEnum::MULTISELECT->value,
                            ])) {
                                $paramValues = explode(',', $params[$attribute->code]);

                                $subFilterQuery->where(function ($query) use ($paramValues, $alias, $attribute, $prefix): void {
                                    foreach ($paramValues as $value) {
                                        $query->orWhereRaw(db_grammar()->findInSet('?', "{$prefix}{$alias}.{$attribute->column_name}"), [$value]);
                                    }
                                });
                            } else {
                                $subFilterQuery->whereIn($alias.'.'.$attribute->column_name, explode(',', $params[$attribute->code]));
                            }
                        }
                    });
                }
            });

            $qb->groupBy('products.id');
        }
    }

    /**
     * Order the search, returning the builder because a random order replaces the grouping.
     */
    protected function applySorting($qb, array $params, string $prefix)
    {
        $sortOptions = $this->getSortOptions($params);

        if ($sortOptions['order'] != 'rand') {
            $attribute = $this->attributeRepository->findOneByField('code', $sortOptions['sort']);

            if ($attribute) {
                if ($attribute->code === 'price') {
                    $qb->orderByRaw('MIN('.$prefix.'product_price_indices.min_price) '.$sortOptions['order']);
                } else {
                    $alias = 'sort_product_attribute_values';

                    $qb->leftJoin('product_attribute_values as '.$alias, function ($join) use ($alias, $attribute): void {
                        $join->on('products.id', '=', $alias.'.product_id')
                            ->where($alias.'.attribute_id', $attribute->id);

                        if ($attribute->value_per_channel) {
                            if ($attribute->value_per_locale) {
                                $join->where($alias.'.channel', core()->getRequestedChannelCode())
                                    ->where($alias.'.locale', core()->getRequestedLocaleCode());
                            } else {
                                $join->where($alias.'.channel', core()->getRequestedChannelCode());
                            }
                        } else {
                            if ($attribute->value_per_locale) {
                                $join->where($alias.'.locale', core()->getRequestedLocaleCode());
                            }
                        }
                    })
                        ->orderByRaw('MIN('.$prefix.$alias.'.'.$attribute->column_name.') '.$sortOptions['order']);
                }
            } else {
                $qb->orderBy('products.created_at', $sortOptions['order']);
            }
        } else {
            return $qb->inRandomOrder();
        }

        return $qb->groupBy('products.id');
    }
}
