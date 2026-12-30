<?php

namespace Webkul\Admin\DataGrids\Catalog;

use Illuminate\Database\Query\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Webkul\Admin\Exports\ProductDataGridExport;
use Webkul\Attribute\Repositories\AttributeFamilyRepository;
use Webkul\Core\Facades\ElasticSearch;
use Webkul\DataGrid\DataGrid;
use Webkul\Marketing\Repositories\SearchSynonymRepository;
use Webkul\Product\Enums\SearchContextEnum;
use Webkul\Product\Enums\SearchEngineEnum;
use Webkul\Product\Services\Search\Engines\ElasticSearchEngine;
use Webkul\Product\Services\Search\SearchEngineManager;

class ProductDataGrid extends DataGrid
{
    /**
     * Product count the Elasticsearch total stays exact up to, which is its own ceiling.
     */
    protected const TOTAL_PRECISION_THRESHOLD = 40000;

    /**
     * Primary column.
     *
     * @var string
     */
    protected $primaryColumn = 'product_id';

    /**
     * Create a new datagrid instance.
     */
    public function __construct(
        protected AttributeFamilyRepository $attributeFamilyRepository,
        protected SearchSynonymRepository $searchSynonymRepository
    ) {}

    /**
     * Prepare query builder.
     *
     * @return Builder
     */
    public function prepareQueryBuilder()
    {
        $queryBuilder = DB::table('product_flat')
            ->select(
                'product_flat.locale',
                'product_flat.channel',
                'product_flat.product_id',
                'product_flat.sku',
                'product_flat.name',
                'product_flat.type',
                'product_flat.status',
                'product_flat.price',
                'product_flat.url_key',
                'product_flat.visible_individually',
                'product_flat.quantity',
                'product_flat.images_count',
                'product_flat.base_image',
                'product_flat.manage_stock',
                'product_flat.category_name',
                'product_flat.attribute_family_name as attribute_family',
            )
            ->where('product_flat.locale', app()->getLocale());

        $this->addFilter('attribute_family', 'attribute_family_id');

        return $queryBuilder;
    }

    /**
     * Prepare columns.
     *
     * @return void
     */
    public function prepareColumns()
    {
        $channels = core()->getAllChannels();

        if ($channels->count() > 1) {
            $this->addColumn([
                'index' => 'channel',
                'label' => trans('admin::app.catalog.products.index.datagrid.channel'),
                'type' => 'string',
                'filterable' => true,
                'filterable_type' => 'dropdown',
                'filterable_options' => collect($channels)
                    ->map(fn ($channel): array => ['label' => $channel->name, 'value' => $channel->code])
                    ->values()
                    ->toArray(),
                'sortable' => true,
                'visibility' => false,
            ]);
        }

        $this->addColumn([
            'index' => 'name',
            'label' => trans('admin::app.catalog.products.index.datagrid.name'),
            'type' => 'string',
            'searchable' => true,
            'filterable' => true,
            'sortable' => true,
        ]);

        $this->addColumn([
            'index' => 'sku',
            'label' => trans('admin::app.catalog.products.index.datagrid.sku'),
            'type' => 'string',
            'filterable' => true,
            'sortable' => true,
        ]);

        $this->addColumn([
            'index' => 'attribute_family',
            'label' => trans('admin::app.catalog.products.index.datagrid.attribute-family'),
            'type' => 'string',
            'filterable' => true,
            'filterable_type' => 'dropdown',
            'filterable_options' => $this->attributeFamilyRepository->all(['name as label', 'id as value'])->toArray(),
        ]);

        $this->addColumn([
            'index' => 'base_image',
            'label' => trans('admin::app.catalog.products.index.datagrid.image'),
            'type' => 'string',
            'exportable' => false,
            'closure' => function ($row) {
                if (! $row->base_image) {
                    return;
                }

                return Storage::url($row->base_image);
            },
        ]);

        $this->addColumn([
            'index' => 'price',
            'label' => trans('admin::app.catalog.products.index.datagrid.price'),
            'type' => 'decimal',
            'filterable' => true,
            'sortable' => true,
        ]);

        $this->addColumn([
            'index' => 'quantity',
            'label' => trans('admin::app.catalog.products.index.datagrid.qty'),
            'type' => 'integer',
            'sortable' => true,
        ]);

        $this->addColumn([
            'index' => 'product_id',
            'label' => trans('admin::app.catalog.products.index.datagrid.id'),
            'type' => 'integer',
            'filterable' => true,
            'sortable' => true,
        ]);

        $this->addColumn([
            'index' => 'status',
            'label' => trans('admin::app.catalog.products.index.datagrid.status'),
            'type' => 'boolean',
            'filterable' => true,
            'filterable_options' => [
                [
                    'label' => trans('admin::app.catalog.products.index.datagrid.active'),
                    'value' => 1,
                ],
                [
                    'label' => trans('admin::app.catalog.products.index.datagrid.disable'),
                    'value' => 0,
                ],
            ],
            'sortable' => true,
        ]);

        $this->addColumn([
            'index' => 'category_name',
            'label' => trans('admin::app.catalog.products.index.datagrid.category'),
            'type' => 'string',
            'filterable' => true,
        ]);

        $this->addColumn([
            'index' => 'type',
            'label' => trans('admin::app.catalog.products.index.datagrid.type'),
            'type' => 'string',
            'filterable' => true,
            'filterable_type' => 'dropdown',
            'filterable_options' => collect(config('product_types'))
                ->map(fn ($type): array => ['label' => trans($type['name']), 'value' => $type['key']])
                ->values()
                ->toArray(),
            'sortable' => true,
        ]);
    }

    /**
     * Prepare actions.
     *
     * @return void
     */
    public function prepareActions()
    {
        if (bouncer()->hasPermission('catalog.products.copy')) {
            $this->addAction([
                'icon' => 'icon-copy',
                'title' => trans('admin::app.catalog.products.index.datagrid.copy'),
                'method' => 'POST',
                'url' => function ($row): string {
                    return route('admin.catalog.products.copy', $row->product_id);
                },
            ]);
        }

        if (bouncer()->hasPermission('catalog.products.edit')) {
            $this->addAction([
                'icon' => 'icon-sort-right',
                'title' => trans('admin::app.catalog.products.index.datagrid.edit'),
                'method' => 'GET',
                'url' => function ($row): string {
                    $filteredChannel = request()->input('filters.channel')[0] ?? null;

                    return route('admin.catalog.products.edit', [
                        'id' => $row->product_id,
                        'channel' => $filteredChannel,
                    ]);
                },
            ]);
        }
    }

    /**
     * Prepare mass actions.
     *
     * @return void
     */
    public function prepareMassActions()
    {
        if (bouncer()->hasPermission('catalog.products.delete')) {
            $this->addMassAction([
                'title' => trans('admin::app.catalog.products.index.datagrid.delete'),
                'url' => route('admin.catalog.products.mass_delete'),
                'method' => 'POST',
            ]);
        }

        if (bouncer()->hasPermission('catalog.products.edit')) {
            $this->addMassAction([
                'title' => trans('admin::app.catalog.products.index.datagrid.update-status'),
                'url' => route('admin.catalog.products.mass_update'),
                'method' => 'POST',
                'options' => [
                    [
                        'label' => trans('admin::app.catalog.products.index.datagrid.active'),
                        'value' => 1,
                    ],
                    [
                        'label' => trans('admin::app.catalog.products.index.datagrid.disable'),
                        'value' => 0,
                    ],
                ],
            ]);
        }
    }

    /**
     * Return a custom exporter that includes all product attribute values.
     */
    public function getExporter(): ProductDataGridExport
    {
        return new ProductDataGridExport($this);
    }

    /**
     * One flat row id per product, so a product carried by several channels is listed once, narrowed
     * to the given products when they are already known.
     */
    protected function representativeRowIds(?array $productIds = null): Builder
    {
        $channelCodes = (array) request()->input('filters.channel');

        return DB::table('product_flat')
            ->selectRaw('MIN(id)')
            ->where('locale', app()->getLocale())
            ->when($channelCodes, fn ($query) => $query->whereIn('channel', $channelCodes))
            ->when($productIds !== null, fn ($query) => $query->whereIn('product_id', $productIds))
            ->groupBy('product_id');
    }

    /**
     * Process the request through Elasticsearch when the admin grid is set to search with it.
     */
    protected function processRequest(): void
    {
        $manager = app(SearchEngineManager::class);

        if ($manager->engineCode(SearchContextEnum::ADMIN) !== SearchEngineEnum::ELASTIC->value) {
            $this->processDatabaseRequest();

            return;
        }

        $params = $this->validatedRequest();

        if (
            isset($params['export'])
            && (bool) $params['export']
        ) {
            $this->processDatabaseRequest();

            return;
        }

        $this->dispatchEvent('process_request.before', $this);

        $pagination = $params['pagination'] ?? [];

        $page = (int) ($pagination['page'] ?? 1);

        $perPage = (int) ($pagination['per_page'] ?? $this->itemsPerPage);

        $channels = core()->getAllChannels();

        $channelCodes = (array) request()->input('filters.channel') ?: $channels->pluck('code')->toArray();

        $indexNames = collect($channelCodes)->map(function ($channelCode) use ($channels): string {
            $localeCode = $channels->firstWhere('code', $channelCode)?->resolveLocaleCode(app()->getLocale()) ?? app()->getLocale();

            return ElasticSearchEngine::formatIndexName($channelCode, $localeCode);
        })->toArray();

        $results = ElasticSearch::search([
            'index' => $indexNames,
            'ignore_unavailable' => true,
            'body' => [
                'from' => ($page * $perPage) - $perPage,
                'size' => $perPage,
                'stored_fields' => [],
                'query' => [
                    'bool' => $this->getElasticFilters($params['filters'] ?? []) ?: new \stdClass,
                ],
                'collapse' => [
                    'field' => 'id',
                ],
                'aggs' => [
                    'total' => [
                        'cardinality' => [
                            'field' => 'id',
                            'precision_threshold' => self::TOTAL_PRECISION_THRESHOLD,
                        ],
                    ],
                ],
                'sort' => $this->getElasticSort($params['sort'] ?? []),
            ],
        ]);

        $ids = collect($results['hits']['hits'])
            ->pluck('_id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        $this->queryBuilder
            ->whereIn('product_flat.id', $this->representativeRowIds($ids))
            ->whereIn('product_flat.product_id', $ids);

        if ($ids) {
            $this->queryBuilder
                ->orderByRaw(db_grammar()->orderByField(DB::getTablePrefix().'product_flat.product_id', $ids));
        }

        $total = (int) ($results['aggregations']['total']['value'] ?? 0);

        $this->paginator = new LengthAwarePaginator(
            $total ? $this->queryBuilder->get() : [],
            $total,
            $perPage,
            $page,
            [
                'path' => request()->url(),
                'query' => [],
            ]
        );

        $this->dispatchEvent('process_request.after', $this);
    }

    /**
     * List one row per product and answer the request from the database.
     */
    protected function processDatabaseRequest(): void
    {
        $this->queryBuilder->whereIn('product_flat.id', $this->representativeRowIds());

        parent::processRequest();
    }

    /**
     * Return the Elasticsearch filters for every requested datagrid filter.
     */
    protected function getElasticFilters(array $params): array
    {
        $filters = [];

        foreach ($params as $attribute => $value) {
            if (in_array($attribute, ['channel', 'locale'])) {
                continue;
            }

            if ($attribute == 'all') {
                $attribute = 'name';
            }

            $filters['filter'][] = $this->getFilterValue($attribute, $value);
        }

        return $filters;
    }

    /**
     * Return applied filter clause for the given attribute.
     */
    protected function getFilterValue(string $attribute, mixed $values): array
    {
        return match ($attribute) {
            'product_id' => [
                'terms' => [
                    'id' => $values,
                ],
            ],

            'attribute_family' => [
                'terms' => [
                    'attribute_family_id' => $values,
                ],
            ],

            'sku', 'name', 'category_name' => $this->getTextFilterValue($attribute, $values),

            default => [
                'terms' => [
                    $attribute => $values,
                ],
            ],
        };
    }

    /**
     * Build a text filter that matches each value as a phrase prefix, and a name on its synonyms as well.
     */
    protected function getTextFilterValue(string $attribute, mixed $values): array
    {
        $filters = [];

        foreach ($values as $value) {
            $terms = $attribute === 'name'
                ? $this->searchSynonymRepository->getSynonymsByQuery($value)
                : [$value];

            foreach ($terms as $term) {
                $filters['bool']['should'][] = [
                    'match_phrase_prefix' => [
                        $attribute => $term,
                    ],
                ];
            }
        }

        return $filters;
    }

    /**
     * Return the Elasticsearch sort for the requested column, sorting analyzed text on its keyword
     * copy and leaving a column the index never held unordered rather than failing.
     *
     * @param  array<string, mixed>  $params
     */
    protected function getElasticSort(array $params): array
    {
        $sortable = collect($this->getColumns())
            ->filter(fn ($column) => $column->getSortable())
            ->map(fn ($column) => $column->getIndex())
            ->all();

        $sort = in_array($params['column'] ?? null, $sortable, true)
            ? $params['column']
            : $this->primaryColumn;

        $sort = match ($sort) {
            'name', 'sku', 'type' => $sort.'.keyword',
            'attribute_family' => $sort.'_id',
            'product_id' => 'id',
            default => $sort,
        };

        $order = strtolower($params['order'] ?? '');

        return [
            $sort => [
                'order' => in_array($order, ['asc', 'desc'], true) ? $order : $this->sortOrder,
                'unmapped_type' => 'keyword',
            ],
        ];
    }
}
