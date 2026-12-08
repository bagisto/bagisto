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
     * Point every connectable engine at the settings the admin recorded.
     */
    public function configure(): void
    {
        foreach (SearchEngineEnum::cases() as $engine) {
            $this->configureEngine($engine);
        }
    }

    /**
     * Point the engine at its recorded settings unless this instance already has.
     */
    public function configureOnce(SearchEngineEnum $engine): void
    {
        if (isset($this->configured[$engine->value])) {
            return;
        }

        $this->configureEngine($engine);
    }

    /**
     * Point one engine at its recorded settings, marking it first, because resolving its
     * connection asks for it to be configured again.
     */
    protected function configureEngine(SearchEngineEnum $engine): void
    {
        $this->configured[$engine->value] = true;

        if (! $this->availability->isConnectable($engine)) {
            return;
        }

        $this->availability->connection($engine)->configure();
    }
}
