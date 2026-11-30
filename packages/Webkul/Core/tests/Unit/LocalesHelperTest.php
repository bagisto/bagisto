<?php

use Illuminate\Support\Facades\DB;
use Webkul\Attribute\Models\Attribute;
use Webkul\Core\Helpers\Locales;

/**
 * The queries that read the locales table, from the log (any engine's quoting).
 */
function localeQueries(): int
{
    return collect(DB::getQueryLog())
        ->filter(fn ($query) => preg_match('/from\s+[`"]?locales[`"]?(\s|$)/i', $query['query']))
        ->count();
}

// ============================================================================
// Locales Helper
// ============================================================================

it('should load the locales once however many translated values are read', function () {
    $attributes = Attribute::query()->limit(10)->get();

    DB::flushQueryLog();

    DB::enableQueryLog();

    $attributes->each(fn ($attribute) => $attribute->name);

    expect($attributes->count())->toBeGreaterThan(1)
        ->and(localeQueries())->toBeLessThanOrEqual(1);
});

it('should resolve the same locales helper within a request', function () {
    expect(app(Locales::class))->toBe(app(Locales::class));
});
