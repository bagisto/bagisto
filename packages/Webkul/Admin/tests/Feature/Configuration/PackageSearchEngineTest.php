<?php

use Illuminate\Support\Facades\Blade;
use Webkul\Core\Facades\ElasticSearch;
use Webkul\Core\Helpers\CacheGeneration;
use Webkul\Core\Repositories\CoreConfigRepository;
use Webkul\Product\Contracts\SearchEngine;
use Webkul\Product\Contracts\SearchEngineConnection;
use Webkul\Product\Enums\SearchEngineStatusEnum;
use Webkul\Product\Services\Search\SearchEngineManager;

use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;

/**
 * Register a search engine the way a package would, under the code "acme", with a connection a
 * test may try through the given settings, and return that connection.
 */
function registerAcmeEngineWithConnection(array $testableSettings = []): SearchEngineConnection
{
    $connection = new class implements SearchEngineConnection
    {
        public ?array $probedWith = null;

        public function configure(array $overrides = []): void {}

        public function probe(array $overrides = []): array
        {
            $this->probedWith = $overrides;

            return ['status' => SearchEngineStatusEnum::AVAILABLE->value];
        }

        public function describesRecorded(array $overrides): bool
        {
            return $overrides === [];
        }
    };

    app()->instance('acme.search.engine', new class implements SearchEngine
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
    });

    app()->instance('acme.search.connection', $connection);

    config(['search_engines.acme' => [
        'title' => 'Acme Search',
        'engine' => 'acme.search.engine',
        'connection' => 'acme.search.connection',
        'testable_settings' => $testableSettings,
    ]]);

    return $connection;
}

// ============================================================================
// Testing A Connection
// ============================================================================

it('should test a package engine connection through only the settings its entry lets a test try', function (): void {
    $connection = registerAcmeEngineWithConnection(['app_id']);

    $this->loginAsAdmin();

    postJson(route('admin.configuration.search_engines.test_connection', 'acme'), [
        'settings' => [
            'app_id' => 'ACME1',
            'hosts' => 'http://elsewhere:9200',
        ],
    ])
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('message', trans('admin::app.configuration.index.search-engines.test-connection.statuses.available', [
            'engine' => 'Acme Search',
        ]));

    expect($connection->probedWith)->toBe(['app_id' => 'ACME1']);
});

it('should refuse to test an engine no package registers', function (): void {
    $this->loginAsAdmin();

    postJson(route('admin.configuration.search_engines.test_connection', 'unregistered'))
        ->assertNotFound();
});

it('should refuse to test an engine that has no connection, such as the database', function (): void {
    $this->loginAsAdmin();

    postJson(route('admin.configuration.search_engines.test_connection', 'database'))
        ->assertNotFound();
});

// ============================================================================
// Connection Panel
// ============================================================================

it('should point a package engine connection panel at its own connection test', function (): void {
    registerAcmeEngineWithConnection();

    $child = new class
    {
        public function getKey(): string
        {
            return 'search_engines.acme.settings';
        }
    };

    $html = Blade::render(
        "@include('admin::configuration.custom-views.search-engine-connection')\n@stack('scripts')",
        ['child' => $child]
    );

    expect($html)->toContain(route('admin.configuration.search_engines.test_connection', 'acme'))
        ->toContain('Acme Search');
});

// ============================================================================
// Product Grid
// ============================================================================

it('should list admin products from the database when the admin searches with a package engine', function (): void {
    registerAcmeEngineWithConnection();

    $this->setConfig([
        SearchEngineManager::ENABLED_KEY => '1',
        SearchEngineManager::ENGINE_KEY => 'acme',
        SearchEngineManager::ADMIN_MODE_KEY => 'acme',
    ]);

    CacheGeneration::bump(CoreConfigRepository::class);

    $product = $this->createSimpleProduct();

    ElasticSearch::shouldReceive('search')->never();

    $this->loginAsAdmin();

    getJson(route('admin.catalog.products.index', [
        'filters' => ['product_id' => [$product->id]],
    ]), [
        'X-Requested-With' => 'XMLHttpRequest',
    ])
        ->assertOk()
        ->assertJsonPath('records.0.product_id', $product->id);
});
