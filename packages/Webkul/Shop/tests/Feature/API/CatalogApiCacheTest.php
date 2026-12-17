<?php

use Webkul\Category\Models\Category;
use Webkul\Category\Models\CategoryTranslation;
use Webkul\ImageCache\TemplateRegistry;
use Webkul\Shop\Helpers\CatalogApiCache;
use Webkul\Shop\Listeners\CatalogCache;
use Webkul\Shop\Providers\EventServiceProvider;

use function Pest\Laravel\getJson;

// ============================================================================
// Versioning
// ============================================================================

it('should increment the catalog version when flushed', function (): void {
    $cache = app(CatalogApiCache::class);

    $version = $cache->version();

    $cache->flush();

    expect($cache->version())->toBe($version + 1);
});

it('should count every flush so invalidations are not collapsed', function (): void {
    $cache = app(CatalogApiCache::class);

    $version = $cache->version();

    $cache->flush();
    $cache->flush();
    $cache->flush();

    expect($cache->version())->toBe($version + 3);
});

it('should cache a value until the catalog version is bumped', function (): void {
    $cache = app(CatalogApiCache::class);

    $first = $cache->remember('products', ['limit' => 10], fn (): string => 'first');
    $second = $cache->remember('products', ['limit' => 10], fn (): string => 'second');

    expect($first)->toBe('first')
        ->and($second)->toBe('first');

    $cache->flush();

    $third = $cache->remember('products', ['limit' => 10], fn (): string => 'third');

    expect($third)->toBe('third');
});

it('should not cache catalog responses for logged-in customers', function (): void {
    $cache = app(CatalogApiCache::class);

    expect($cache->shouldCache())->toBeTrue();

    $this->loginAsCustomer();

    expect($cache->shouldCache())->toBeFalse();

    $resolved = $cache->remember('products', [], fn (): string => 'fresh-each-time');

    expect($resolved)->toBe('fresh-each-time');
});

it('should not cache a catalog response whose images are pinned to a theme', function (): void {
    request()->attributes->set(TemplateRegistry::PINNED_THEME, core()->getDefaultChannel()->theme);

    $cache = app(CatalogApiCache::class);

    expect($cache->shouldCache())->toBeFalse()
        ->and($cache->remember('products', ['limit' => 10], fn (): string => 'first'))->toBe('first')
        ->and($cache->remember('products', ['limit' => 10], fn (): string => 'second'))->toBe('second');
});

// ============================================================================
// Invalidation
// ============================================================================

it('should invalidate the catalog cache when a product is updated', function (): void {
    $product = $this->createSimpleProduct();

    $cache = app(CatalogApiCache::class);

    $version = $cache->version();

    event('catalog.product.update.after', $product);

    expect($cache->version())->toBe($version + 1);
});

it('should invalidate the catalog cache when a category is updated', function (): void {
    $category = Category::factory()->has(CategoryTranslation::factory(), 'translations')->create();

    $cache = app(CatalogApiCache::class);

    $version = $cache->version();

    event('catalog.category.update.after', $category);

    expect($cache->version())->toBe($version + 1);
});

it('should wire catalog cache invalidation for every event that can change a cached listing', function (string $event): void {
    $listens = (new EventServiceProvider(app()))->listens();

    expect($listens)->toHaveKey($event)
        ->and($listens[$event])->toContain([CatalogCache::class, 'flush']);
})->with([
    'catalog.product.create.after',
    'catalog.product.update.after',
    'catalog.product.delete.before',
    'catalog.category.create.after',
    'catalog.category.update.after',
    'catalog.category.delete.before',
    'catalog.product.price.reindex.after',
    'promotions.catalog_rule.reindex.after',
    'customer.review.update.after',
    'customer.review.delete.before',
    'checkout.order.save.after',
    'sales.order.cancel.after',
    'sales.refund.save.after',
]);

// ============================================================================
// Cache Headers
// ============================================================================

it('should send a public, cookie-varying cache-control header on the products listing for guests', function (): void {
    getJson(route('shop.api.products.index'))
        ->assertOk()
        ->assertHeader('Cache-Control', 'max-age=60, public')
        ->assertHeader('Vary', 'Cookie');
});

it('should send a public, cookie-varying cache-control header on the categories listing for guests', function (): void {
    getJson(route('shop.api.categories.index'))
        ->assertOk()
        ->assertHeader('Cache-Control', 'max-age=60, public')
        ->assertHeader('Vary', 'Cookie');
});

it('should send a private cache-control header on the products listing for customers', function (): void {
    $this->loginAsCustomer();

    getJson(route('shop.api.products.index'))
        ->assertOk()
        ->assertHeader('Cache-Control', 'no-cache, private');
});
