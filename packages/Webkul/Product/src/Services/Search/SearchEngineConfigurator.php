<?php

namespace Webkul\Product\Services\Search;

use Webkul\Product\Enums\SearchEngineEnum;

class SearchEngineConfigurator
{
    /**
     * The engines already pointed at their recorded settings, keyed by engine.
     */
    protected array $configured = [];

    /**
     * Create a new instance.
     */
    public function __construct(
        protected SearchEngineAvailability $availability,
    ) {}

    /**
     * Point every registered engine that has a connection at the settings the admin recorded.
     */
    public function configure(): void
    {
        foreach (app(SearchEngineRegistry::class)->codes() as $code) {
            $this->configureEngine($code);
        }
    }

    /**
     * Point the engine at its recorded settings unless this instance already has.
     */
    public function configureOnce(SearchEngineEnum|string $engine): void
    {
        $code = SearchEngineRegistry::code($engine);

        if (isset($this->configured[$code])) {
            return;
        }

        $this->configureEngine($code);
    }

    /**
     * Point one engine at its recorded settings, marking it first, because resolving its
     * connection asks for it to be configured again.
     */
    protected function configureEngine(string $code): void
    {
        $this->configured[$code] = true;

        if (! $this->availability->isConnectable($code)) {
            return;
        }

        $this->availability->connection($code)->configure();
    }
}
