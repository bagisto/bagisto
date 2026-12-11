<?php

namespace Webkul\Customer\Repositories;

use Closure;
use Illuminate\Support\Facades\DB;
use Webkul\Core\Eloquent\Repository;
use Webkul\Customer\Contracts\Wishlist;

class WishlistRepository extends Repository
{
    /**
     * Specify model class name.
     */
    public function model(): string
    {
        return Wishlist::class;
    }

    /**
     * Run a change to a customer's wishlist while holding their customer row, so two requests from the
     * same customer cannot both find an item missing and both add it.
     */
    public function withCustomerLock(int $customerId, Closure $callback): mixed
    {
        return DB::transaction(function () use ($customerId, $callback) {
            app(CustomerRepository::class)->getModel()->newQuery()->whereKey($customerId)->lockForUpdate()->first();

            return $callback();
        });
    }
}
