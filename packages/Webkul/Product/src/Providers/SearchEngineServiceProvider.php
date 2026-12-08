<?php

namespace Webkul\Product\Providers;

use Illuminate\Support\ServiceProvider;
use Webkul\Core\ElasticSearch;
use Webkul\Product\Enums\SearchEngineEnum;
use Webkul\Product\Services\Search\Connections\ElasticConnection;
use Webkul\Product\Services\Search\Engines\DatabaseEngine;
use Webkul\Product\Services\Search\Engines\ElasticSearchEngine;
use Webkul\Product\Services\Search\Indexers\ElasticSearchIndexer;
use Webkul\Product\Services\Search\SearchEngineConfigurator;
use Webkul\Product\Services\Search\SearchEngineManager;

class SearchEngineServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        $this->registerBindings();

        $this->configureElasticsearchOnFirstUse();
    }

    /**
     * Register the search engine manager and configurator, and each engine's services.
     */
    protected function registerBindings(): void
    {
        $this->app->scopedIf(SearchEngineConfigurator::class);

        $this->app->singleton(SearchEngineManager::class);

        $this->app->singleton('product.search.engine.database', DatabaseEngine::class);

        $this->app->singleton('product.search.connection.elastic', ElasticConnection::class);

        $this->app->singleton('product.search.engine.elastic', ElasticSearchEngine::class);

        $this->app->singleton('product.search.indexer.elastic', ElasticSearchIndexer::class);
    }

    /**
     * Apply the recorded Elasticsearch settings once a service that reads them is first resolved in a
     * request or queue job, by binding or by class, as a binding builds its class without events.
     */
    protected function configureElasticsearchOnFirstUse(): void
    {
        $services = [
            ElasticSearch::class,
            'product.search.connection.elastic',
            ElasticConnection::class,
            'product.search.engine.elastic',
            ElasticSearchEngine::class,
            'product.search.indexer.elastic',
            ElasticSearchIndexer::class,
        ];

        foreach ($services as $service) {
            $this->app->beforeResolving(
                $service,
                fn () => app(SearchEngineConfigurator::class)->configureOnce(SearchEngineEnum::ELASTIC)
            );
        }
    }
}
