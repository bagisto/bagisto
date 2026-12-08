<?php

namespace Webkul\Product\Services\Search;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Facades\Cache;
use Webkul\Product\Contracts\SearchEngineConnection;
use Webkul\Product\Enums\SearchEngineEnum;
use Webkul\Product\Enums\SearchEngineStatusEnum;

class SearchEngineAvailability
{
    /**
     * Container alias each engine's connection is bound at.
     */
    const CONNECTION_BINDING = 'product.search.connection.%s';

    /**
     * Cache key each engine's recorded verdict is held under.
     */
    const CACHE_KEY = 'search_engines.%s.availability';

    /**
     * How long a recorded verdict is trusted for, in seconds.
     */
    const CACHE_TTL = 300;

    /**
     * Verdicts already read during this request, keyed by engine.
     */
    protected array $memoized = [];

    /**
     * Create a new instance.
     */
    public function __construct(
        protected Application $app,
    ) {}

    /**
     * Whether the engine answers to a connection at all, bound for it or named by its registry entry.
     * An engine that needs nothing to reach, such as the database, has none.
     */
    public function isConnectable(SearchEngineEnum|string $engine): bool
    {
        return $this->app->bound($this->binding($engine))
            || $this->registry()->service($engine, 'connection') !== null;
    }

    /**
     * Read the engine's last recorded verdict without touching the network.
     */
    public function cached(SearchEngineEnum|string $engine): ?array
    {
        $code = SearchEngineRegistry::code($engine);

        if (array_key_exists($code, $this->memoized)) {
            return $this->memoized[$code];
        }

        return $this->memoized[$code] = Cache::get($this->cacheKey($code));
    }

    /**
     * Whether the engine's last recorded verdict says it is usable.
     */
    public function isAvailable(SearchEngineEnum|string $engine): bool
    {
        $status = $this->cached($engine)['status'] ?? null;

        return SearchEngineStatusEnum::tryFrom((string) $status)?->isUsable() ?? false;
    }

    /**
     * Ask the engine where it stands. The verdict is recorded only when it describes
     * the saved settings.
     */
    public function probe(SearchEngineEnum|string $engine, array $overrides = []): array
    {
        if (! $this->isConnectable($engine)) {
            return $this->record($engine, ['status' => SearchEngineStatusEnum::AVAILABLE->value]);
        }

        $connection = $this->connection($engine);

        $verdict = $connection->probe($overrides);

        return $connection->describesRecorded($overrides)
            ? $this->record($engine, $verdict)
            : $verdict;
    }

    /**
     * Resolve the engine's connection once its recorded settings are applied, from its binding when
     * it has one, or else from what its registry entry names.
     */
    public function connection(SearchEngineEnum|string $engine): SearchEngineConnection
    {
        $this->app->make(SearchEngineConfigurator::class)->configureOnce($engine);

        return $this->app->bound($this->binding($engine))
            ? $this->app->make($this->binding($engine))
            : $this->app->make($this->registry()->service($engine, 'connection'));
    }

    /**
     * The cache key an engine's verdict is held under.
     */
    public function cacheKey(SearchEngineEnum|string $engine): string
    {
        return sprintf(self::CACHE_KEY, SearchEngineRegistry::code($engine));
    }

    /**
     * Record a verdict for later reads.
     */
    protected function record(SearchEngineEnum|string $engine, array $verdict): array
    {
        Cache::put($this->cacheKey($engine), $verdict, self::CACHE_TTL);

        return $this->memoized[SearchEngineRegistry::code($engine)] = $verdict;
    }

    /**
     * The container alias an engine's connection is bound at.
     */
    protected function binding(SearchEngineEnum|string $engine): string
    {
        return sprintf(self::CONNECTION_BINDING, SearchEngineRegistry::code($engine));
    }

    /**
     * The search engines the store and its packages register.
     */
    protected function registry(): SearchEngineRegistry
    {
        return $this->app->make(SearchEngineRegistry::class);
    }
}
