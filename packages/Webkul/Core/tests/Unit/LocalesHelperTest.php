<?php

use Illuminate\Container\Container;
use Illuminate\Support\Facades\DB;
use Webkul\Attribute\Models\Attribute;
use Webkul\Core\Helpers\Locales;
use Webkul\Core\Models\Locale;
use Webkul\Core\Repositories\LocaleRepository;

/**
 * The queries that read the locales table, from the log (any engine's quoting).
 */
function localeQueries(): int
{
    return collect(DB::getQueryLog())
        ->filter(fn ($query): int|false => preg_match('/from\s+[`"]?locales[`"]?(\s|$)/i', $query['query']))
        ->count();
}

// ============================================================================
// Locales Helper
// ============================================================================

it('should load the locales once however many translated values are read', function (): void {
    $attributes = Attribute::query()->limit(10)->get();

    DB::flushQueryLog();

    DB::enableQueryLog();

    $attributes->each(fn ($attribute) => $attribute->name);

    expect($attributes->count())->toBeGreaterThan(1)
        ->and(localeQueries())->toBeLessThanOrEqual(1);
});

it('should resolve the same locales helper within a request', function (): void {
    expect(app(Locales::class))->toBe(app(Locales::class));
});

it('should see a locale created later in the same request', function (): void {
    app(Locales::class)->all();

    $locale = app(LocaleRepository::class)->create(Locale::factory()->make()->only(['code', 'name', 'direction']));

    expect(app(Locales::class)->has($locale->code))->toBeTrue();
});

it('should drop a locale deleted later in the same request', function (): void {
    $locale = app(LocaleRepository::class)->create(Locale::factory()->make()->only(['code', 'name', 'direction']));

    expect(app(Locales::class)->has($locale->code))->toBeTrue();

    app(LocaleRepository::class)->delete($locale->id);

    expect(app(Locales::class)->has($locale->code))->toBeFalse();
});

it('should refresh the helper of the application copy an Octane request runs in', function (): void {
    $application = app();

    $sandbox = clone $application;

    $sandbox->instance('app', $sandbox);

    Container::setInstance($sandbox);

    try {
        $sandbox->make(Locales::class)->all();

        $locale = $sandbox->make(LocaleRepository::class)->create(Locale::factory()->make()->only(['code', 'name', 'direction']));

        expect($sandbox->make(Locales::class)->has($locale->code))->toBeTrue();
    } finally {
        Container::setInstance($application);
    }
});
