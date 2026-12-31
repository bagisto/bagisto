<?php

namespace Webkul\CatalogRule\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Event;
use Webkul\CatalogRule\Helpers\CatalogRuleIndex;
use Webkul\DataTransfer\Jobs\Concerns\RetriesOnDeadlock;
use Webkul\Product\Helpers\Indexers\Price as PriceIndexer;
use Webkul\Product\Repositories\ProductRepository;

class DeleteCatalogRuleIndex implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, RetriesOnDeadlock, SerializesModels;

    /**
     * Create a new job instance.
     *
     * @param  array  $productIds
     */
    public function __construct(protected $productIds) {}

    /**
     * Rebuild the prices of the remaining rules, then reindex the products a removed rule applied to and the
     * composite products built from them.
     *
     * @return void
     */
    public function handle()
    {
        $this->retryOnDeadlock(fn () => app(CatalogRuleIndex::class)->reIndexPrices());

        $productIds = array_values(array_unique([
            ...$this->productIds,
            ...app(ProductRepository::class)->getCompositeParentIds($this->productIds),
        ]));

        Event::dispatch('promotions.catalog_rule.reindex.before', [$productIds]);

        $this->retryOnDeadlock(fn () => app(PriceIndexer::class)->reindexProducts($productIds));

        Event::dispatch('promotions.catalog_rule.reindex.after', [$productIds]);
    }
}
