<?php

use Webkul\Core\Helpers\CacheGeneration;
use Webkul\Core\Repositories\CoreConfigRepository;
use Webkul\Product\Contracts\SearchEngine;
use Webkul\Product\Contracts\SearchEngineConnection;
use Webkul\Product\Contracts\SearchIndexer;
use Webkul\Product\Enums\SearchContextEnum;
use Webkul\Product\Enums\SearchEngineEnum;
use Webkul\Product\Enums\SearchEngineStatusEnum;
use Webkul\Product\Services\Search\Engines\DatabaseEngine;
use Webkul\Product\Services\Search\Engines\ElasticSearchEngine;
use Webkul\Product\Services\Search\Indexers\NullIndexer;
use Webkul\Product\Services\Search\SearchEngineAvailability;
use Webkul\Product\Services\Search\SearchEngineManager;
use Webkul\Product\Services\Search\SearchEngineOptions;

/**
 * Register a search engine the way a package would, under the code "acme", binding each of the
 * given services in the container and returning them by name.
 */
function registerAcmeSearchEngine(array $services = ['engine']): array
{
    $bound = [
        'engine' => new class implements SearchEngine
        {
            public function search(array $params, array $options): array
            {
                return ['ids' => [], 'total' => 0];
            }

            public function getSuggestions(?string $query): ?string
            {
                return null;
            }

            public function getMaxPrice(array $params = []): float
            {
                return 0;
            }

            public function findBySlug(string $slug): ?int
            {
                return null;
            }
        },

        'indexer' => new class implements SearchIndexer
        {
            public function indexBatch(array $products): void {}

            public function deleteBatch(array $productIds): void {}

            public function reindexFull(): void {}
        },

        'connection' => new class implements SearchEngineConnection
        {
            public int $configured = 0;

            public function configure(array $overrides = []): void
            {
                $this->configured++;
            }

            public function probe(array $overrides = []): array
            {
                return ['status' => SearchEngineStatusEnum::AVAILABLE->value];
            }

            public function describesRecorded(array $overrides): bool
            {
                return $overrides === [];
            }
        },
    ];

    $entry = ['title' => 'Acme Search'];

    foreach ($services as $service) {
        app()->instance("acme.search.{$service}", $bound[$service]);

        $entry[$service] = "acme.search.{$service}";
    }

    config(['search_engines.acme' => $entry]);

    return array_intersect_key($bound, array_flip($services));
}

/**
 * Make the given engine the one the store searches and indexes with, in every context.
 */
function searchWithEngine(string $code): void
{
    test()->setConfig([
        SearchEngineManager::ENABLED_KEY => '1',
        SearchEngineManager::ENGINE_KEY => $code,
        SearchEngineManager::ADMIN_MODE_KEY => '',
        SearchEngineManager::STOREFRONT_MODE_KEY => '',
    ]);

    CacheGeneration::bump(CoreConfigRepository::class);
}

beforeEach(function (): void {
    app()->forgetScopedInstances();
});

// ============================================================================
// Choosing A Package Engine
// ============================================================================

it('should list a package engine among the engines the admin can choose', function (): void {
    registerAcmeSearchEngine();

    expect(app(SearchEngineOptions::class)->getEngineOptions())->toContain(
        ['title' => 'admin::app.configuration.index.search-engines.engines.database', 'value' => 'database'],
        ['title' => 'admin::app.configuration.index.search-engines.engines.elastic', 'value' => 'elastic'],
        ['title' => 'Acme Search', 'value' => 'acme'],
    );
});

it('should search with a package engine chosen as the store default', function (): void {
    ['engine' => $engine] = registerAcmeSearchEngine();

    searchWithEngine('acme');

    $manager = app(SearchEngineManager::class);

    expect($manager->masterEngineCode())->toBe('acme')
        ->and($manager->engineCode(SearchContextEnum::STOREFRONT))->toBe('acme')
        ->and($manager->engineCode(SearchContextEnum::ADMIN))->toBe('acme')
        ->and($manager->isExternalEngineEnabled())->toBeTrue()
        ->and($manager->engine())->toBe($engine);
});

it('should still offer and search with an engine that is only an enum case and its bindings', function (): void {
    config(['search_engines' => ['database' => config('search_engines.database')]]);

    searchWithEngine(SearchEngineEnum::ELASTIC->value);

    $manager = app(SearchEngineManager::class);

    expect(app(SearchEngineOptions::class)->getEngineOptions())->toContain([
        'title' => 'admin::app.configuration.index.search-engines.engines.elastic',
        'value' => 'elastic',
    ])
        ->and($manager->masterEngineCode())->toBe(SearchEngineEnum::ELASTIC->value)
        ->and($manager->engine())->toBeInstanceOf(ElasticSearchEngine::class)
        ->and(app(SearchEngineAvailability::class)->isConnectable(SearchEngineEnum::ELASTIC))->toBeTrue();
});

it('should fall back to the database for a stored engine no package registers anymore', function (): void {
    searchWithEngine('retired');

    $manager = app(SearchEngineManager::class);

    expect($manager->masterEngineCode())->toBe(SearchEngineEnum::DATABASE->value)
        ->and($manager->engine())->toBeInstanceOf(DatabaseEngine::class);
});

it('should answer the deprecated readers with the built-in case, or with a package engine code', function (): void {
    registerAcmeSearchEngine();

    $manager = app(SearchEngineManager::class);

    searchWithEngine(SearchEngineEnum::DATABASE->value);

    expect($manager->getMasterEngine())->toBe(SearchEngineEnum::DATABASE)
        ->and($manager->resolveDriver())->toBe(SearchEngineEnum::DATABASE);

    searchWithEngine('acme');

    expect($manager->getMasterEngine())->toBe('acme')
        ->and($manager->resolveDriver())->toBe('acme');
});

// ============================================================================
// Indexing
// ============================================================================

it('should index with the indexer a package engine registers', function (): void {
    ['indexer' => $indexer] = registerAcmeSearchEngine(['engine', 'indexer']);

    searchWithEngine('acme');

    expect(app(SearchEngineManager::class)->indexer())->toBe($indexer);
});

it('should index nothing for a package engine that registers no indexer', function (): void {
    registerAcmeSearchEngine();

    searchWithEngine('acme');

    expect(app(SearchEngineManager::class)->indexer())->toBeInstanceOf(NullIndexer::class);
});

// ============================================================================
// Connecting
// ============================================================================

it('should count a package engine as connectable only when it registers a connection', function (): void {
    registerAcmeSearchEngine();

    expect(app(SearchEngineAvailability::class)->isConnectable('acme'))->toBeFalse();

    registerAcmeSearchEngine(['engine', 'connection']);

    expect(app(SearchEngineAvailability::class)->isConnectable('acme'))->toBeTrue();
});

it('should apply a package engine recorded settings once, before it is first used', function (): void {
    ['connection' => $connection] = registerAcmeSearchEngine(['engine', 'connection']);

    searchWithEngine('acme');

    $manager = app(SearchEngineManager::class);

    $manager->engine();
    $manager->engine();

    app(SearchEngineAvailability::class)->connection('acme');

    expect($connection->configured)->toBe(1);
});

// ============================================================================
// Managers Overriding The Deprecated Readers
// ============================================================================

it('should keep choosing the engine a subclass returns from getMasterEngine', function (): void {
    app()->instance(SearchEngineManager::class, new class(app()) extends SearchEngineManager
    {
        public function getMasterEngine(): SearchEngineEnum|string
        {
            return SearchEngineEnum::ELASTIC;
        }
    });

    searchWithEngine(SearchEngineEnum::DATABASE->value);

    $manager = app(SearchEngineManager::class);

    expect($manager->masterEngineCode())->toBe(SearchEngineEnum::ELASTIC->value)
        ->and($manager->isExternalEngineEnabled())->toBeTrue()
        ->and($manager->engineCode(SearchContextEnum::STOREFRONT))->toBe(SearchEngineEnum::ELASTIC->value)
        ->and($manager->engine())->toBeInstanceOf(ElasticSearchEngine::class);
});

it('should keep searching each context with the engine a subclass returns from resolveDriver', function (): void {
    registerAcmeSearchEngine();

    app()->instance(SearchEngineManager::class, new class(app()) extends SearchEngineManager
    {
        public function resolveDriver(SearchContextEnum $context = SearchContextEnum::STOREFRONT): SearchEngineEnum|string
        {
            return $context === SearchContextEnum::ADMIN ? SearchEngineEnum::DATABASE : 'acme';
        }
    });

    searchWithEngine('acme');

    $manager = app(SearchEngineManager::class);

    expect($manager->engineCode(SearchContextEnum::ADMIN))->toBe(SearchEngineEnum::DATABASE->value)
        ->and($manager->engineCode(SearchContextEnum::STOREFRONT))->toBe('acme');
});
