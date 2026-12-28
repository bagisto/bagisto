<?php

use Illuminate\Cache\Events\RetrievingKey;
use Illuminate\Container\Container;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Webkul\Core\Models\CoreConfig;
use Webkul\Core\Repositories\CoreConfigRepository;
use Webkul\Core\SystemConfig;

/**
 * Count the settings lookups made while the callback runs: each read of the core_config table, and each
 * read of the cache the settings repository keeps in front of it.
 */
function settingLookups(callable $callback): int
{
    $lookups = 0;

    Event::listen(RetrievingKey::class, function (RetrievingKey $event) use (&$lookups): void {
        if (str_starts_with($event->key, CoreConfigRepository::class.'@')) {
            $lookups++;
        }
    });

    DB::listen(function ($query) use (&$lookups): void {
        if (preg_match('/from\s+[`"]?core_config[`"]?(\s|$)/i', $query->sql)) {
            $lookups++;
        }
    });

    $callback();

    return $lookups;
}

/**
 * Save the shipping origin city (a channel and locale based setting) for the channel and locale the
 * test runs in, the way the admin settings page does.
 */
function saveShippingOriginCity(string $city): void
{
    app(CoreConfigRepository::class)->create([
        'locale' => core()->getCurrentLocale()->code,
        'channel' => core()->getCurrentChannelCode(),
        'sales' => ['shipping' => ['origin' => ['city' => $city]]],
    ]);
}

/**
 * The saved shipping origin city row.
 */
function shippingOriginCityRow(): ?CoreConfig
{
    return CoreConfig::query()->where('code', 'sales.shipping.origin.city')->first();
}

// ============================================================================
// System Config
// ============================================================================

it('should look a saved setting up once however many times it is read', function (): void {
    saveShippingOriginCity('Brisbane');

    $lookups = settingLookups(function (): void {
        foreach (range(1, 10) as $read) {
            expect(core()->getConfigData('sales.shipping.origin.city'))->toBe('Brisbane');
        }
    });

    expect($lookups)->toBeLessThanOrEqual(2);
});

it('should look a setting with no saved value up once and keep its default', function (): void {
    CoreConfig::query()->where('code', 'general.content.header_offer.title')->delete();

    $lookups = settingLookups(function (): void {
        foreach (range(1, 10) as $read) {
            expect(core()->getConfigData('general.content.header_offer.title'))->toBe('Get UPTO 40% OFF on your 1st order');
        }
    });

    expect($lookups)->toBeLessThanOrEqual(2);
});

it('should keep a value saved for another channel or locale apart', function (): void {
    saveShippingOriginCity('Brisbane');

    app(CoreConfigRepository::class)->create([
        'locale' => 'fr',
        'channel' => core()->getCurrentChannelCode(),
        'sales' => ['shipping' => ['origin' => ['city' => 'Sydney']]],
    ]);

    expect(core()->getConfigData('sales.shipping.origin.city'))->toBe('Brisbane')
        ->and(core()->getConfigData('sales.shipping.origin.city', null, 'fr'))->toBe('Sydney')
        ->and(core()->getConfigData('sales.shipping.origin.city'))->toBe('Brisbane');
});

it('should see a setting saved from the admin later in the same request', function (): void {
    expect(core()->getConfigData('sales.shipping.origin.city'))->toBeNull();

    saveShippingOriginCity('Brisbane');

    expect(core()->getConfigData('sales.shipping.origin.city'))->toBe('Brisbane');

    saveShippingOriginCity('Sydney');

    expect(core()->getConfigData('sales.shipping.origin.city'))->toBe('Sydney');
});

it('should see a setting deleted later in the same request', function (): void {
    saveShippingOriginCity('Brisbane');

    expect(core()->getConfigData('sales.shipping.origin.city'))->toBe('Brisbane');

    app(CoreConfigRepository::class)->delete(shippingOriginCityRow()->id);

    expect(core()->getConfigData('sales.shipping.origin.city'))->toBeNull();
});

it('should see a setting saved on the model later in the same request', function (): void {
    saveShippingOriginCity('Brisbane');

    expect(core()->getConfigData('sales.shipping.origin.city'))->toBe('Brisbane');

    shippingOriginCityRow()->update(['value' => 'Sydney']);

    Cache::flush();

    expect(core()->getConfigData('sales.shipping.origin.city'))->toBe('Sydney');
});

it('should start each request and queued job with nothing remembered', function (): void {
    $systemConfig = system_config();

    expect(system_config())->toBe($systemConfig);

    app()->forgetScopedInstances();

    expect(system_config())->not->toBe($systemConfig);
});

it('should refresh the system config of the application copy an Octane request runs in', function (): void {
    $application = app();

    $sandbox = clone $application;

    $sandbox->instance('app', $sandbox);

    Container::setInstance($sandbox);

    try {
        expect($sandbox->make(SystemConfig::class)->getConfigData('sales.shipping.origin.city'))->toBeNull();

        saveShippingOriginCity('Brisbane');

        expect($sandbox->make(SystemConfig::class)->getConfigData('sales.shipping.origin.city'))->toBe('Brisbane');
    } finally {
        Container::setInstance($application);
    }
});
