<?php

use Webkul\Product\Services\Search\Connections\ElasticConnection;
use Webkul\Product\Services\Search\Engines\DatabaseEngine;
use Webkul\Product\Services\Search\Engines\ElasticSearchEngine;
use Webkul\Product\Services\Search\Indexers\ElasticSearchIndexer;

return [
    /*
    |--------------------------------------------------------------------------
    | Search Engines
    |--------------------------------------------------------------------------
    |
    | The engines a store can search and index its catalog with, keyed by the
    | code saved at Configuration > Search Engines. Packages merge their own
    | into `search_engines` from their service provider. Each class is made
    | through the container, and a `product.search.{service}.{code}` binding
    | is used in its place when one is bound.
    |
    |   title              Translation key naming the engine in the admin.
    |   engine             A Webkul\Product\Contracts\SearchEngine answering
    |                      searches.
    |   indexer            A Webkul\Product\Contracts\SearchIndexer keeping
    |                      the engine's index up to date. Optional.
    |   connection         A Webkul\Product\Contracts\SearchEngineConnection
    |                      applying the engine's recorded settings and
    |                      answering the admin's connection test. Optional.
    |   testable_settings  Settings the connection test may try before they
    |                      are saved. Optional.
    |
    */

    /*
    |--------------------------------------------------------------------------
    | Database
    |--------------------------------------------------------------------------
    |
    | Searches the catalog in the store's own database, so it keeps no index
    | and needs no connection of its own.
    |
    */

    'database' => [
        'title' => 'admin::app.configuration.index.search-engines.engines.database',
        'engine' => DatabaseEngine::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Elasticsearch
    |--------------------------------------------------------------------------
    |
    | Searches and indexes the catalog on an Elasticsearch cluster, reached
    | through the settings recorded at Configuration > Search Engines >
    | Elasticsearch.
    |
    */

    'elastic' => [
        'title' => 'admin::app.configuration.index.search-engines.engines.elastic',
        'engine' => ElasticSearchEngine::class,
        'indexer' => ElasticSearchIndexer::class,
        'connection' => ElasticConnection::class,
        'testable_settings' => [
            'auth_type',
            'hosts',
            'cloud_id',
            'username',
            'password',
            'api_key',
            'index_prefix',
        ],
    ],
];
