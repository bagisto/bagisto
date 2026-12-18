<?php

use Illuminate\Support\Facades\DB;
use Webkul\Core\ElasticSearch;
use Webkul\Product\Services\Search\Engines\ElasticSearchEngine;
use Webkul\Product\Services\Search\SearchEngineConfigurator;

/**
 * The hosts the default Elasticsearch connection is pointed at.
 */
function elasticsearchHosts(): mixed
{
    return config('elasticsearch.connections.default.hosts');
}

/**
 * How many times the recorded Elasticsearch settings were read from the database since the query log began.
 */
function elasticsearchSettingsReads(): int
{
    return collect(DB::getQueryLog())
        ->filter(fn (array $query): bool => in_array('search_engines.elastic.settings.%', $query['bindings'], true))
        ->count();
}

beforeEach(function (): void {
    app()->forgetScopedInstances();

    config([
        'elasticsearch.connection' => 'default',
        'elasticsearch.connections.default.hosts' => ['http://environment-host:9200'],
    ]);

    $this->setConfig('search_engines.elastic.settings.hosts', 'http://recorded-host:9200');
});

// ============================================================================
// Applying The Settings On First Use
// ============================================================================

it('should leave the recorded Elasticsearch settings unapplied until a service that reads them is resolved', function (): void {
    expect(elasticsearchHosts())->toBe(['http://environment-host:9200']);

    app('product.search.engine.elastic');

    expect(elasticsearchHosts())->toBe(['http://recorded-host:9200']);
});

it('should apply the recorded settings before the service that reads them is resolved', function (string $service): void {
    app($service);

    expect(elasticsearchHosts())->toBe(['http://recorded-host:9200']);
})->with([
    'Elasticsearch client' => ElasticSearch::class,
    'connection' => 'product.search.connection.elastic',
    'search engine' => 'product.search.engine.elastic',
    'search engine by class' => ElasticSearchEngine::class,
    'indexer' => 'product.search.indexer.elastic',
]);

it('should apply the recorded index prefix before an index is named', function (): void {
    $this->setConfig('search_engines.elastic.settings.index_prefix', 'recorded_');

    config(['elasticsearch.index_prefix' => '']);

    expect(ElasticSearchEngine::formatIndexName('default', 'en'))->toBe('recorded_products_default_en_index');
});

it('should read the recorded settings once however many Elasticsearch services are resolved', function (): void {
    DB::enableQueryLog();

    app(ElasticSearch::class);
    app('product.search.connection.elastic');
    app('product.search.engine.elastic');
    app('product.search.indexer.elastic');

    expect(elasticsearchSettingsReads())->toBe(1);
});

it('should keep settings a connection test applies when another Elasticsearch service is resolved', function (): void {
    app('product.search.connection.elastic')->configure(['hosts' => 'http://unsaved-host:9200']);

    app('product.search.engine.elastic');

    expect(elasticsearchHosts())->toBe(['http://unsaved-host:9200']);
});

it('should read the recorded settings again in the next request or queue job', function (): void {
    app('product.search.engine.elastic');

    $this->setConfig('search_engines.elastic.settings.hosts', 'http://changed-host:9200');

    app()->forgetScopedInstances();

    app('product.search.engine.elastic');

    expect(elasticsearchHosts())->toBe(['http://changed-host:9200']);
});

// ============================================================================
// Configuring On Demand
// ============================================================================

it('should apply the recorded settings every time every engine is configured', function (): void {
    $configurator = app(SearchEngineConfigurator::class);

    $configurator->configure();

    $this->setConfig('search_engines.elastic.settings.hosts', 'http://changed-host:9200');

    $configurator->configure();

    expect(elasticsearchHosts())->toBe(['http://changed-host:9200']);
});
