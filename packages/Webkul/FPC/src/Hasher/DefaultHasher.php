<?php

namespace Webkul\FPC\Hasher;

use Illuminate\Http\Request;
use Spatie\ResponseCache\Hasher\DefaultHasher as BaseDefaultHasher;
use Webkul\Product\Helpers\Toolbar;

class DefaultHasher extends BaseDefaultHasher
{
    /**
     * Get the hash for the given request.
     */
    protected function getNormalizedRequestUri(Request $request): string
    {
        if (
            $request->routeIs('shop.search.index')
            && is_string($request->query('query'))
        ) {
            $queryString = '?query='.$request->query('query');

            return $request->getBaseUrl().$request->getPathInfo().$queryString;
        }

        if ($request->routeIs('shop.product_or_category.index')) {
            return $request->getBaseUrl().$request->getPathInfo().$this->getToolbarQueryString($request);
        }

        return $request->getBaseUrl().$request->getPathInfo();
    }

    /**
     * Get the cache name suffix for the given request.
     */
    protected function getCacheNameSuffix(Request $request): string
    {
        if ($request->attributes->has('responsecache.cacheNameSuffix')) {
            return $request->attributes->get('responsecache.cacheNameSuffix');
        }

        $cacheNameSuffix = core()->getCurrentChannel()->code
            .'-'.core()->getCurrentLocale()->code
            .'-'.core()->getCurrentCurrency()->code
            .'-'.$this->cacheProfile->useCacheNameSuffix($request);

        return $cacheNameSuffix;
    }

    /**
     * The sort, page size and view a listing renders from its query string, keeping only choices that differ
     * from the defaults, so each choice gets its own entry and an unknown value shares the default's.
     */
    protected function getToolbarQueryString(Request $request): string
    {
        $toolbar = app(Toolbar::class);

        $params = $request->query();

        $choices = collect([
            'limit' => [$toolbar->getLimit($params), $toolbar->getLimit([])],
            'mode' => [$toolbar->getMode($params), $toolbar->getMode([])],
            'sort' => [$toolbar->getOrder($params)['value'], $toolbar->getOrder([])['value']],
        ])
            ->reject(fn (array $values): bool => $values[0] == $values[1])
            ->map(fn (array $values) => $values[0]);

        return $choices->isEmpty() ? '' : '?'.http_build_query($choices->all());
    }
}
