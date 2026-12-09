<?php

namespace Webkul\Product\Observers;

use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;
use Illuminate\Support\Facades\Storage;
use Webkul\Product\Contracts\Product;

class ProductObserver implements ShouldHandleEventsAfterCommit
{
    /**
     * Remove a deleted product's media, once the deletion is committed, so a rolled back save keeps it.
     *
     * @param  Product  $product
     * @return void
     */
    public function deleted($product)
    {
        Storage::deleteDirectory('products/'.$product->id);
    }
}
