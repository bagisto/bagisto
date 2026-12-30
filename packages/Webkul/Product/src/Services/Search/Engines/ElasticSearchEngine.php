<?php

namespace Webkul\Product\Services\Search\Engines;

use Webkul\Attribute\Enums\AttributeTypeEnum;
use Webkul\Attribute\Repositories\AttributeRepository;
use Webkul\Core\Facades\ElasticSearch;
use Webkul\Customer\Repositories\CustomerRepository;
use Webkul\Marketing\Repositories\SearchSynonymRepository;
use Webkul\Product\Contracts\SearchEngine;
use Webkul\Product\Enums\SearchEngineEnum;
use Webkul\Product\Services\Search\SearchEngineConfigurator;

class ElasticSearchEngine implements SearchEngine
{
    /**
     * Create a new instance.
     */
    public function __construct(
        protected CustomerRepository $customerRepository,
        protected AttributeRepository $attributeRepository,
        protected SearchSynonymRepository $searchSynonymRepository,
    ) {}

    /**
     * Return product ids from elasticsearch.
     */
    public function search(array $params, array $options): array
    {
        $filters = $this->getFilters($params);

        if (! empty($params['category_id'])) {
            $filters['filter'][]['term']['category_ids'] = $params['category_id'];
        }

        if (! empty($params['type'])) {
            $filters['filter'][]['term']['type'] = $params['type'];
        }

        $results = ElasticSearch::search([
            'index' => $this->getIndexName(),
            'ignore_unavailable' => true,
            'body' => [
                'from' => $options['from'],
                'size' => $options['limit'],
                'stored_fields' => [],
                'query' => [
                    'bool' => $filters ?: new \stdClass,
                ],
                'sort' => $this->getSortOptions($options),
            ],
        ]);

        return [
            'total' => $results['hits']['total']['value'],
            'ids' => collect($results['hits']['hits'])->pluck('_id')->toArray(),
        ];
    }

    /**
     * Get search suggestions based on the query text.
     */
    public function getSuggestions(?string $query): ?string
    {
        if (empty($query)) {
            return null;
        }

        $results = ElasticSearch::search([
            'index' => $this->getIndexName(),
            'ignore_unavailable' => true,
            'body' => [
                'suggest' => [
                    'name_suggest' => [
                        'text' => $query,
                        'term' => [
                            'field' => 'name',
                            'suggest_mode' => 'always',
                        ],
                    ],
                ],
                'size' => 1,
            ],
        ]);

        return $results['suggest']['name_suggest'][0]['options'][0]['text'] ?? null;
    }

    /**
     * Get product maximum price from the product indexes.
     */
    public function getMaxPrice(array $params = []): float
    {
        $filters = $this->getFilters($params);

        if (! empty($params['category_id'])) {
            $filters['filter'][]['term']['category_ids'] = $params['category_id'];
        }

        if (! empty($params['type'])) {
            $filters['filter'][]['term']['type'] = $params['type'];
        }

        $attributeCode = $params['attribute_code'] ?? 'price';

        $field = $attributeCode === 'price'
            ? 'price_'.$this->customerRepository->getCurrentGroup()->id
            : $attributeCode;

        $results = ElasticSearch::search([
            'index' => $this->getIndexName(),
            'ignore_unavailable' => true,
            'body' => [
                'size' => 0,
                'query' => [
                    'bool' => $filters ?: new \stdClass,
                ],
                'aggs' => [
                    'max_price' => [
                        'max' => [
                            'field' => $field,
                        ],
                    ],
                ],
            ],
        ]);

        return $results['aggregations']['max_price']['value'] ?? 0;
    }

    /**
     * Find the product whose url key is exactly the slug, matched on the unanalyzed field so a
     * slug never matches another key that merely contains it, such as a copy's.
     */
    public function findBySlug(string $slug): ?int
    {
        $results = ElasticSearch::search([
            'index' => $this->getIndexName(),
            'ignore_unavailable' => true,
            'body' => [
                'size' => 1,
                'stored_fields' => [],
                'query' => [
                    'term' => [
                        'url_key.keyword' => $slug,
                    ],
                ],
            ],
        ]);

        $id = $results['hits']['hits'][0]['_id'] ?? null;

        return $id ? (int) $id : null;
    }

    /**
     * Format the elastic search index name, which Elasticsearch requires to be lowercase, once the
     * recorded settings are applied, as a caller naming an index may not have resolved any of its services.
     */
    public static function formatIndexName(string $channelCode, string $localeCode): string
    {
        app(SearchEngineConfigurator::class)->configureOnce(SearchEngineEnum::ELASTIC);

        $prefix = config('elasticsearch.index_prefix');

        return $prefix.'products_'.strtolower($channelCode).'_'.strtolower($localeCode).'_index';
    }

    /**
     * Return elastic search index name for current request context.
     */
    public function getIndexName(): string
    {
        return static::formatIndexName(
            core()->getRequestedChannelCode(),
            core()->getRequestedLocaleCodeInRequestedChannel()
        );
    }

    /**
     * Prepare filters for search results.
     *
     * @param  array<string, mixed>  $params
     */
    public function getFilters(array $params): array
    {
        if (! empty($params['query'])) {
            $params['name'] = $params['query'];
        }

        $filterableAttributes = $this->attributeRepository
            ->getProductDefaultAttributes(array_keys($params));

        $filters = [];

        foreach ($filterableAttributes as $attribute) {
            $filter = $this->getFilterValue($attribute, $params);

            if (
                $attribute->is_configurable
                || $attribute->is_filterable
            ) {
                $filters['must'][]['bool']['should'] = $filter;
            } else {
                $filters['filter'][] = $filter;
            }
        }

        return $filters;
    }

    /**
     * Return applied filters.
     */
    public function getFilterValue(mixed $attribute, array $params): array
    {
        switch ($attribute->type) {
            case AttributeTypeEnum::BOOLEAN->value:
                $values = array_map(intval(...), explode(',', $params[$attribute->code]));

                return [
                    'terms' => [
                        $attribute->code => $values,
                    ],
                ];

            case AttributeTypeEnum::PRICE->value:
                $range = explode(',', $params[$attribute->code]);

                $field = $attribute->code === 'price'
                    ? 'price_'.$this->customerRepository->getCurrentGroup()->id
                    : $attribute->code;

                return [
                    'range' => [
                        $field => [
                            'gte' => core()->convertToBasePrice((float) current($range)),
                            'lte' => core()->convertToBasePrice((float) end($range)),
                        ],
                    ],
                ];

            case AttributeTypeEnum::TEXT->value:
                $filter = [];

                foreach ($this->searchSynonymRepository->getSynonymsByQuery($params[$attribute->code]) as $synonym) {
                    $filter['bool']['should'][] = [
                        'match_phrase_prefix' => [
                            $attribute->code => $synonym,
                        ],
                    ];
                }

                return $filter;

            case AttributeTypeEnum::SELECT->value:
                $filter[]['terms'][$attribute->code] = explode(',', $params[$attribute->code]);

                if ($attribute->is_configurable) {
                    $filter[]['terms']['ca_'.$attribute->code] = explode(',', $params[$attribute->code]);
                }

                return $filter;

            case AttributeTypeEnum::CHECKBOX->value:
            case AttributeTypeEnum::MULTISELECT->value:
                $values = explode(',', $params[$attribute->code]);

                $filter[]['terms'][$attribute->code] = $values;

                return $filter;

            default:
                throw new \InvalidArgumentException(
                    'Unsupported attribute type: '.$attribute->type
                );
        }
    }

    /**
     * Returns sort options.
     *
     * @param  array<string, mixed>  $options
     */
    public function getSortOptions(array $options): array
    {
        if ($options['order'] == 'rand') {
            return [
                '_script' => [
                    'type' => 'number',
                    'script' => 'Math.random()',
                    'order' => 'asc',
                ],
            ];
        }

        $sort = $options['sort'];

        if ($options['sort'] == 'price') {
            $customerGroup = $this->customerRepository->getCurrentGroup();

            $sort = 'price_'.$customerGroup->id;
        }

        if ($options['sort'] == 'name') {
            $sort .= '.keyword';
        }

        return [
            $sort => [
                'order' => $options['order'],
            ],
        ];
    }

    /**
     * Get product minimum price from the product indexes.
     *
     * @param  array<string, mixed>  $params
     */
    public function getMinPrice(array $params = []): float
    {
        $filters = $this->getFilters($params);

        if (! empty($params['category_id'])) {
            $filters['filter'][]['term']['category_ids'] = $params['category_id'];
        }

        if (! empty($params['type'])) {
            $filters['filter'][]['term']['type'] = $params['type'];
        }

        $customerGroupId = $this->customerRepository->getCurrentGroup()->id;

        $results = ElasticSearch::search([
            'index' => $this->getIndexName(),
            'ignore_unavailable' => true,
            'body' => [
                'size' => 0,
                'query' => [
                    'bool' => $filters ?: new \stdClass,
                ],
                'aggs' => [
                    'min_price' => [
                        'min' => [
                            'field' => 'price_'.$customerGroupId,
                        ],
                    ],
                ],
            ],
        ]);

        return $results['aggregations']['min_price']['value'] ?? 0;
    }
}
