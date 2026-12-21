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

it('should neither offer nor choose an engine that no entry under search_engines registers', function (): void {
    config(['search_engines' => ['database' => config('search_engines.database')]]);

    searchWithEngine(SearchEngineEnum::ELASTIC->value);

    expect(array_column(app(SearchEngineOptions::class)->getEngineOptions(), 'value'))->toBe([SearchEngineEnum::DATABASE->value])
        ->and(app(SearchEngineManager::class)->masterEngineCode())->toBe(SearchEngineEnum::DATABASE->value);
});

it('should fall back to the database for a stored engine no package registers anymore', function (): void {
    searchWithEngine('retired');

    $manager = app(SearchEngineManager::class);

    expect($manager->masterEngineCode())->toBe(SearchEngineEnum::DATABASE->value)
        ->and($manager->engine())->toBeInstanceOf(DatabaseEngine::class);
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
