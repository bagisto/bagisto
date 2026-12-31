<?php

namespace Webkul\Product\Services\Search;

use Webkul\Product\Enums\ElasticAuthEnum;
use Webkul\Product\Enums\SearchEngineEnum;

class SearchEngineOptions
{
    /**
     * Value standing for "inherit the default engine".
     */
    const INHERIT = '';

    /**
     * The engines a store may choose as its default, its packages' engines included.
     */
    public function getEngineOptions(): array
    {
        return array_map(
            fn (string $code): array => $this->option($code),
            app(SearchEngineRegistry::class)->codes(),
        );
    }

    /**
     * The engines a context may choose, plus the option to inherit the default.
     */
    public function getContextOptions(): array
    {
        return array_merge([[
            'title' => 'admin::app.configuration.index.search-engines.general.settings.inherit',
            'value' => self::INHERIT,
        ]], $this->getEngineOptions());
    }

    /**
     * The ways an Elasticsearch cluster may be reached and authenticated against.
     */
    public function getElasticAuthOptions(): array
    {
        return array_map(fn (ElasticAuthEnum $auth): array => [
            'title' => 'admin::app.configuration.index.search-engines.elastic.settings.auth-types.'.str_replace('_', '-', $auth->value),
            'value' => $auth->value,
        ], ElasticAuthEnum::cases());
    }

    /**
     * Build one option, titled with the translation key the engine's registry entry names.
     *
     * @return array<string, string>
     */
    protected function option(SearchEngineEnum|string $engine): array
    {
        return [
            'title' => app(SearchEngineRegistry::class)->title($engine),
            'value' => SearchEngineRegistry::code($engine),
        ];
    }
}
