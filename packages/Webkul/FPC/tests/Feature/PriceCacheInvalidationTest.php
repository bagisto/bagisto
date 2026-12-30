<?php

use Illuminate\Support\Facades\Event;
use Webkul\CatalogRule\Helpers\CatalogRuleIndex;
use Webkul\CatalogRule\Jobs\DeleteCatalogRuleIndex;
use Webkul\CatalogRule\Jobs\UpdateCreateCatalogRuleIndex;
use Webkul\CatalogRule\Models\CatalogRule;
use Webkul\Customer\Repositories\CustomerGroupRepository;
use Webkul\FPC\Listeners\Price as PriceListener;
use Webkul\Product\Helpers\Indexers\Price as PriceIndexer;
use Webkul\Product\Repositories\ProductPriceIndexRepository;
use Webkul\Product\Repositories\ProductRepository;

/**
 * Cache a price-bearing path for a guest in the current scope, a second locale and currency, and a channel on its own host.
 *
 * @return array<int, mixed>
 */
function cachePriceBearingPage(string $path): array
{
    return [
        test()->cachePage($path),
        test()->cachePage($path, test()->secondScope),
        test()->cachePage($path, test()->otherHostScope, 'shop-two.test'),
    ];
}

/**
 * Record each announcement of a reindex, with what it carried, into the given sequence.
 */
function recordReindexAnnouncements(string $event, array &$sequence): void
{
    foreach (['before', 'after'] as $moment) {
        Event::listen($event.'.'.$moment, function (...$payload) use ($moment, &$sequence): void {
            $sequence[] = [$moment, $payload];
        });
    }
}

/**
 * A real price indexer whose batches are only recorded, so its full and selective runs can be observed.
 */
function priceIndexerRecordingBatches(array &$sequence): PriceIndexer
{
    $indexer = Mockery::mock(PriceIndexer::class.'[reindexBatch]', [
        app(CustomerGroupRepository::class),
        app(ProductRepository::class),
        app(ProductPriceIndexRepository::class),
    ]);

    $indexer->shouldReceive('reindexBatch')->andReturnUsing(function () use (&$sequence): void {
        $sequence[] = ['reindex'];
    });

    return $indexer;
}

beforeEach(function (): void {
    $this->useIsolatedPageCache();

    $this->otherHostScope = $this->addChannelOnHost('shop-two.test');

    $this->secondScope = $this->addSecondScope();

    $this->product = $this->createSimpleProduct();

    $this->otherProduct = $this->createSimpleProduct();
});

// ============================================================================
// Page Invalidation
// ============================================================================

it('should drop the pages of the products whose prices were reindexed everywhere, and leave other products alone', function (string $event): void {
    $copies = [
        ...cachePriceBearingPage('/'.$this->product->url_key),
        ...cachePriceBearingPage('/'),
    ];

    $otherProductPage = $this->cachePage('/'.$this->otherProduct->url_key);

    Event::dispatch($event, [[$this->product->id]]);

    foreach ($copies as $copy) {
        $this->assertPageNotCached($copy, 'A copy of '.$copy->getPathInfo().' on '.$copy->getHost().' kept the old price.');
    }

    $this->assertPageCached($otherProductPage, 'A product whose price was not reindexed lost its cached page.');
})->with([
    'a catalog rule reindex' => ['promotions.catalog_rule.reindex.after'],
    'a selective price reindex' => ['catalog.product.price.reindex.after'],
]);

it('should clear every page when every product price was reindexed', function (): void {
    $otherProductPage = $this->cachePage('/'.$this->otherProduct->url_key);

    Event::dispatch('catalog.product.price.reindex.after');

    $this->assertPageNotCached($otherProductPage, 'A full price reindex left a page with a price that may have changed.');
});

it('should clear every page when more products than the per-product limit were reindexed', function (): void {
    $otherProductPage = $this->cachePage('/'.$this->otherProduct->url_key);

    $unrelatedIds = range($this->otherProduct->id + 1, $this->otherProduct->id + PriceListener::PER_PRODUCT_FORGET_LIMIT + 1);

    Event::dispatch('promotions.catalog_rule.reindex.after', [$unrelatedIds]);

    $this->assertPageNotCached($otherProductPage, 'A reindex too wide to walk product by product left a page with a price that may have changed.');
});

// ============================================================================
// Reindex Announcements
// ============================================================================

it('should announce a saved catalog rule only after the prices of its products are reindexed', function (): void {
    $sequence = [];

    $catalogRule = CatalogRule::factory()->make(['status' => 0]);

    $catalogRule->setRelation('catalog_rule_products', collect([(object) ['product_id' => $this->product->id]]));

    $this->mock(CatalogRuleIndex::class)->shouldReceive('cleanProductIndices')->once();

    $this->mock(PriceIndexer::class)
        ->shouldReceive('reindexProducts')
        ->andReturnUsing(function ($productIds) use (&$sequence): void {
            $sequence[] = ['reindex', $productIds];
        });

    recordReindexAnnouncements('promotions.catalog_rule.reindex', $sequence);

    (new UpdateCreateCatalogRuleIndex($catalogRule))->handle();

    expect($sequence)->toBe([
        ['before', [[$this->product->id]]],
        ['reindex', [$this->product->id]],
        ['after', [[$this->product->id]]],
    ]);
});

it('should announce a removed catalog rule only after the prices of its products are reindexed', function (): void {
    $sequence = [];

    $this->mock(PriceIndexer::class)
        ->shouldReceive('reindexProducts')
        ->andReturnUsing(function ($productIds) use (&$sequence): void {
            $sequence[] = ['reindex', $productIds];
        });

    recordReindexAnnouncements('promotions.catalog_rule.reindex', $sequence);

    (new DeleteCatalogRuleIndex([$this->product->id]))->handle();

    expect($sequence)->toBe([
        ['before', [[$this->product->id]]],
        ['reindex', [$this->product->id]],
        ['after', [[$this->product->id]]],
    ]);
});

it('should announce a full price reindex after it runs, without product ids', function (): void {
    $sequence = [];

    $indexer = priceIndexerRecordingBatches($sequence);

    recordReindexAnnouncements('catalog.product.price.reindex', $sequence);

    $indexer->reindexFull();

    expect($sequence[0])->toBe(['before', []])
        ->and(end($sequence))->toBe(['after', []])
        ->and($sequence)->toContain(['reindex']);
});

it('should announce a selective price reindex after it runs, with the ids it reindexed', function (): void {
    $sequence = [];

    $indexer = priceIndexerRecordingBatches($sequence);

    recordReindexAnnouncements('catalog.product.price.reindex', $sequence);

    $indexer->reindexSelective();

    $after = end($sequence);

    expect($sequence[0])->toBe(['before', []])
        ->and($after[0])->toBe('after')
        ->and($after[1])->toHaveCount(1)
        ->and($after[1][0])->toBeArray();
});
