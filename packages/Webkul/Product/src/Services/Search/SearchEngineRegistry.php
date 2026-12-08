<?php

namespace Webkul\Product\Services\Search;

class SearchEngineRegistry
{
    /**
     * Every registered search engine, keyed by code.
     *
     * @return array<string, array<string, mixed>>
     */
    public function all(): array
    {
        return config('search_engines', []);
    }

    /**
     * The code of every registered search engine, in the order they were registered.
     *
     * @return list<string>
     */
    public function codes(): array
    {
        return array_keys($this->all());
    }

    /**
     * Whether a search engine is registered under the code.
     */
    public function has(string $engine): bool
    {
        return isset($this->all()[$engine]);
    }

    /**
     * The translation key naming an engine, or the code of one that is not registered.
     */
    public function title(string $engine): string
    {
        return $this->all()[$engine]['title'] ?? $engine;
    }

    /**
     * What an engine resolves its engine, indexer or connection from, if it registers one.
     */
    public function service(string $engine, string $service): ?string
    {
        return $this->all()[$engine][$service] ?? null;
    }

    /**
     * The settings the admin's connection test may try an engine through before they are saved.
     *
     * @return list<string>
     */
    public function testableSettings(string $engine): array
    {
        return $this->all()[$engine]['testable_settings'] ?? [];
    }
}
