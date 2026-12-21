<?php

namespace Webkul\Admin\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Webkul\Product\Enums\SearchEngineStatusEnum;
use Webkul\Product\Services\Search\SearchEngineAvailability;
use Webkul\Product\Services\Search\SearchEngineRegistry;

class SearchEngineController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct(
        protected SearchEngineAvailability $availability,
    ) {}

    /**
     * Ask a search engine whether it is reachable, through the settings as they stand on
     * screen rather than as they were last saved.
     */
    public function testConnection(string $engine): JsonResponse
    {
        $registry = app(SearchEngineRegistry::class);

        if (
            ! $registry->has($engine)
            || ! $this->availability->isConnectable($engine)
        ) {
            abort(404);
        }

        $verdict = $this->availability->probe($engine, $this->submittedFor($engine));

        $status = SearchEngineStatusEnum::tryFrom($verdict['status']) ?? SearchEngineStatusEnum::UNREACHABLE;

        return new JsonResponse(array_merge($verdict, [
            'success' => $status->isUsable(),
            'message' => trans("admin::app.configuration.index.search-engines.test-connection.statuses.{$status->value}", [
                'engine' => trans($registry->title($engine)),
            ]),
        ]), $status->isUsable() ? 200 : 422);
    }

    /**
     * The engine's settings as the form currently holds them, limited to those its registry entry
     * lets a test try, so nothing else reaches its configuration. A field left out keeps its saved value.
     */
    protected function submittedFor(string $engine): array
    {
        return $this->onlySettings(app(SearchEngineRegistry::class)->testableSettings($engine));
    }

    /**
     * The named settings the form currently holds, as strings.
     */
    protected function onlySettings(array $names): array
    {
        $settings = request()->input('settings', []);

        if (! is_array($settings)) {
            return [];
        }

        return array_map(
            'strval',
            array_filter(
                array_intersect_key($settings, array_flip($names)),
                fn ($value): bool => is_scalar($value)
            )
        );
    }
}
