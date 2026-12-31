<?php

namespace Webkul\Product\Helpers\Indexers;

use Illuminate\Database\Eloquent\Collection;
use Webkul\Core\Contracts\Channel;
use Webkul\Core\Repositories\ChannelRepository;
use Webkul\Product\Contracts\Product;
use Webkul\Product\Repositories\ProductInventoryIndexRepository;
use Webkul\Product\Repositories\ProductRepository;

class Inventory extends AbstractIndexer
{
    /**
     * The number of products indexed per batch.
     *
     * @var int
     */
    private $batchSize;

    /**
     * Product instance.
     *
     * @var Product
     */
    protected $product;

    /**
     * Channel instance.
     *
     * @var Channel
     */
    protected $channel;

    /**
     * The channels to index.
     *
     * @var array
     */
    protected $channels;

    /**
     * Create a new indexer instance.
     */
    public function __construct(
        protected ChannelRepository $channelRepository,
        protected ProductRepository $productRepository,
        protected ProductInventoryIndexRepository $productInventoryIndexRepository
    ) {
        $this->batchSize = self::BATCH_SIZE;
    }

    /**
     * Set current product.
     *
     * @param  Product  $product
     * @return self
     */
    public function setProduct($product)
    {
        $this->product = $product;

        return $this;
    }

    /**
     * Set channel.
     *
     * @param  Channel  $channel
     * @return self
     */
    public function setChannel($channel)
    {
        $this->channel = $channel;

        return $this;
    }

    /**
     * Reindex all products.
     *
     * @return void
     */
    public function reindexFull()
    {
        $this->productRepository
            ->with([
                'inventories',
                'ordered_inventories',
                'inventory_indices',
            ])
            ->whereIn('type', ['simple', 'virtual'])
            ->chunkById($this->batchSize, function ($products): void {
                $this->reindexBatch($products->all());
            });
    }

    /**
     * Reindex products by batch size.
     *
     * @return void
     */
    public function reindexBatch($products)
    {
        $newIndices = [];

        foreach ($products as $product) {
            $this->setProduct($product);

            foreach ($this->getChannels() as $channel) {
                $this->setChannel($channel);

                $channelIndex = $product->inventory_indices
                    ->where('channel_id', $channel->id)
                    ->where('product_id', $product->id)
                    ->first();

                $newIndex = $this->getIndices();

                if ($channelIndex) {
                    $oldIndex = collect($channelIndex->toArray())
                        ->except('id', 'created_at', 'updated_at')
                        ->toArray();

                    $isIndexChanged = $this->isIndexChanged(
                        $oldIndex,
                        $newIndex
                    );

                    if ($isIndexChanged) {
                        $this->productInventoryIndexRepository->update($newIndex, $channelIndex->id);
                    }
                } else {
                    $newIndices[] = $newIndex;
                }
            }
        }

        $this->productInventoryIndexRepository->insert($newIndices);
    }

    /**
     * Check if index value changed.
     *
     * @return bool
     */
    public function isIndexChanged($oldIndex, $newIndex)
    {
        return (bool) count(array_diff_assoc($oldIndex, $newIndex));
    }

    /**
     * Returns product specific indices.
     *
     * @return array<string, mixed>
     */
    public function getIndices()
    {
        return [
            'qty' => $this->getQuantity(),
            'product_id' => $this->product->id,
            'channel_id' => $this->channel->id,
        ];
    }

    /**
     * Returns product remaining quantity.
     *
     * @return int
     */
    public function getQuantity()
    {
        $channelInventorySourceIds = $this->channel->inventory_sources->where('status', 1)->pluck('id');

        $qty = 0;

        foreach ($this->product->inventories as $inventory) {
            if (is_numeric($channelInventorySourceIds->search($inventory->inventory_source_id))) {
                $qty += $inventory->qty;
            }
        }

        $orderedInventory = $this->product->ordered_inventories
            ->where('channel_id', $this->channel->id)->first();

        if ($orderedInventory) {
            $qty -= $orderedInventory->qty;
        }

        return $qty;
    }

    /**
     * Returns all channels.
     *
     * @return Collection|array
     */
    public function getChannels()
    {
        if ($this->channels) {
            return $this->channels;
        }

        return $this->channels = $this->channelRepository->all();
    }
}
