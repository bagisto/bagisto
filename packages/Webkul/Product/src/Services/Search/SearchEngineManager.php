<?php

namespace Webkul\Product\Services\Search;

use Illuminate\Contracts\Foundation\Application;
use Webkul\Product\Contracts\SearchEngine;
use Webkul\Product\Contracts\SearchIndexer;
use Webkul\Product\Enums\SearchContextEnum;
use Webkul\Product\Enums\SearchEngineEnum;
use Webkul\Product\Services\Search\Indexers\NullIndexer;

class SearchEngineManager
{
    /**
     * Whether an external search engine may be used at all.
     */
    const ENABLED_KEY = 'search_engines.general.settings.enabled';

    /**
     * The engine a context falls back to.
     */
    const ENGINE_KEY = 'search_engines.general.settings.engine';

    /**
     * The engine the admin panel searches with.
     */
    const ADMIN_MODE_KEY = 'search_engines.general.products.admin_mode';

    /**
     * The engine the storefront searches with.
     */
    const STOREFRONT_MODE_KEY = 'search_engines.general.products.storefront_mode';

    /**
     * Create a new instance.
     */
    public function __construct(
        protected Application $app,
    ) {}

    /**
     * Resolve the search engine for a given context.
     */
    public function engine(SearchContextEnum $context = SearchContextEnum::STOREFRONT): SearchEngine
    {
        return $this->resolveService($this->engineCode($context), 'engine');
    }

    /**
     * Resolve the search indexer for the configured engine, or one that indexes nothing when the
     * engine keeps no index of its own.
     */
    public function indexer(): SearchIndexer
    {
        $code = $this->masterEngineCode();

        if (
            ! $this->isExternalEngineEnabled()
            || ! $this->provides($code, 'indexer')
        ) {
            return $this->app->make(NullIndexer::class);
        }

        return $this->resolveService($code, 'indexer');
    }

    /**
     * Whether an external search engine (non-database) is enabled.
     */
    public function isExternalEngineEnabled(): bool
    {
        return $this->masterEngineCode() !== SearchEngineEnum::DATABASE->value;
    }

    /**
     * The code of the engine a context searches with, read through resolveDriver() so a subclass
     * overriding it still decides.
     */
    public function engineCode(SearchContextEnum $context = SearchContextEnum::STOREFRONT): string
    {
        return SearchEngineRegistry::code($this->resolveDriver($context));
    }

    /**
     * The code of the engine the store searches and indexes with by default, read through
     * getMasterEngine() so a subclass overriding it still decides.
     */
    public function masterEngineCode(): string
    {
        return SearchEngineRegistry::code($this->getMasterEngine());
    }

    /**
     * Resolve which driver to use for a given context, as its case or a package engine's code.
     *
     * @deprecated Use engineCode().
     */
    public function resolveDriver(SearchContextEnum $context = SearchContextEnum::STOREFRONT): SearchEngineEnum|string
    {
        $master = SearchEngineRegistry::code($this->getMasterEngine());

        if ($master === SearchEngineEnum::DATABASE->value) {
            return SearchEngineEnum::DATABASE;
        }

        $modeKey = $context === SearchContextEnum::ADMIN
            ? self::ADMIN_MODE_KEY
            : self::STOREFRONT_MODE_KEY;

        $code = $this->toCode(core()->getConfigData($modeKey), $master);

        return SearchEngineEnum::tryFrom($code) ?? $code;
    }

    /**
     * Get the master engine setting, as its case or a package engine's code.
     *
     * @deprecated Use masterEngineCode().
     */
    public function getMasterEngine(): SearchEngineEnum|string
    {
        if (! core()->getConfigData(self::ENABLED_KEY)) {
            return SearchEngineEnum::DATABASE;
        }

        $code = $this->toCode(core()->getConfigData(self::ENGINE_KEY));

        return SearchEngineEnum::tryFrom($code) ?? $code;
    }

    /**
     * Read a stored setting as an engine, falling back when it is unset or unknown.
     *
     * @deprecated Use toCode().
     */
    protected function toEngine(mixed $value, SearchEngineEnum $fallback = SearchEngineEnum::DATABASE): SearchEngineEnum
    {
        if (
            ! is_string($value)
            || $value === ''
        ) {
            return $fallback;
        }

        return SearchEngineEnum::tryFrom($value) ?? $fallback;
    }

    /**
     * Read a stored setting as the code of a registered engine, falling back when it is unset or
     * names an engine nothing registers.
     */
    protected function toCode(mixed $value, string $fallback = SearchEngineEnum::DATABASE->value): string
    {
        if (
            ! is_string($value)
            || ! $this->registry()->has($value)
        ) {
            return $fallback;
        }

        return $value;
    }

    /**
     * Resolve an engine's search engine or indexer once its recorded settings are applied, from its
     * own binding when it has one, or else from what its registry entry names.
     */
    protected function resolveService(string $code, string $service): mixed
    {
        $this->app->make(SearchEngineConfigurator::class)->configureOnce($code);

        $binding = "product.search.{$service}.{$code}";

        return $this->app->bound($binding)
            ? $this->app->make($binding)
            : $this->app->make($this->registry()->service($code, $service));
    }

    /**
     * Whether an engine provides a service, through its own binding or its registry entry.
     */
    protected function provides(string $code, string $service): bool
    {
        return $this->app->bound("product.search.{$service}.{$code}")
            || $this->registry()->service($code, $service) !== null;
    }

    /**
     * The search engines the store and its packages register.
     */
    protected function registry(): SearchEngineRegistry
    {
        return $this->app->make(SearchEngineRegistry::class);
    }
}
