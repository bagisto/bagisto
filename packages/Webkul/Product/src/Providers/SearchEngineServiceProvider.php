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
use Webkul\Product\Services\Search\SearchEngineRegistry;

class SearchEngineServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(dirname(__DIR__).'/Config/search-engines.php', 'search_engines');

        $this->registerBindings();

        $this->configureElasticsearchOnFirstUse();
    }

    /**
     * Register the search engine registry, manager and configurator, and the built-in engines' services.
     */
    protected function registerBindings(): void
    {
        $this->app->singletonIf(SearchEngineRegistry::class);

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
                fn () => app(SearchEngineConfigurator::class)->configureOnce(SearchEngineEnum::ELASTIC->value)
            );
        }
    }
}
