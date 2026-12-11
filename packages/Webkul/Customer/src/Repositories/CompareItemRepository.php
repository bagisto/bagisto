<?php

namespace Webkul\Customer\Repositories;

use Webkul\Core\Eloquent\Repository;
use Webkul\Customer\Contracts\CompareItem;

class CompareItemRepository extends Repository
{
    /**
     * Specify the model class name.
     */
    public function model(): string
    {
        return CompareItem::class;
    }

    /**
     * Add the product to the customer's compare list, or return null where it is already there, even
     * when a request running at the same moment added it.
     */
    public function addIfMissing(int $customerId, int $productId): ?CompareItem
    {
        $added = $this->getModel()->newQuery()->insertOrIgnore([
            'customer_id' => $customerId,
            'product_id' => $productId,
            'created_at' => $now = now(),
            'updated_at' => $now,
        ]);

        if (! $added) {
            return null;
        }

        return $this->getModel()->newQuery()
            ->where('customer_id', $customerId)
            ->where('product_id', $productId)
            ->useWritePdo()
            ->first();
    }
}
