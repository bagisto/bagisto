<?php

namespace Webkul\Product\Services\Search;

use Webkul\Product\Enums\SearchEngineEnum;

class SearchEngineRegistry
{
    /**
     * Every registered search engine, keyed by code, and any SearchEngineEnum case nothing registers,
     * which is labelled in the admin's own translations and resolved through its bindings alone.
     *
     * @return array<string, array<string, mixed>>
     */
    public function all(): array
    {
        $engines = config('search_engines', []);

        foreach (SearchEngineEnum::cases() as $case) {
            $engines[$case->value] ??= [
                'title' => "admin::app.configuration.index.search-engines.engines.{$case->value}",
            ];
        }

        return $engines;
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
    public function has(SearchEngineEnum|string $engine): bool
    {
        return isset($this->all()[self::code($engine)]);
    }

    /**
     * The translation key naming an engine, or the code of one that is not registered.
     */
    public function title(SearchEngineEnum|string $engine): string
    {
        $code = self::code($engine);

        return $this->all()[$code]['title'] ?? $code;
    }

    /**
     * What an engine resolves its engine, indexer or connection from, if it registers one.
     */
    public function service(SearchEngineEnum|string $engine, string $service): ?string
    {
        return $this->all()[self::code($engine)][$service] ?? null;
    }

    /**
     * The settings the admin's connection test may try an engine through before they are saved.
     *
     * @return list<string>
     */
    public function testableSettings(SearchEngineEnum|string $engine): array
    {
        return $this->all()[self::code($engine)]['testable_settings'] ?? [];
    }

    /**
     * The code of an engine given as a built-in case or as the code a package registers.
     */
    public static function code(SearchEngineEnum|string $engine): string
    {
        return $engine instanceof SearchEngineEnum ? $engine->value : $engine;
    }
}
