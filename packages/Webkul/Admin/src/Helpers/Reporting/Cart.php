<?php

namespace Webkul\Admin\Helpers\Reporting;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Webkul\Checkout\Repositories\CartItemRepository;
use Webkul\Checkout\Repositories\CartRepository;

class Cart extends AbstractReporting
{
    /**
     * Create a helper instance.
     */
    public function __construct(
        protected CartRepository $cartRepository,
        protected CartItemRepository $cartItemRepository
    ) {
        parent::__construct();
    }

    /**
     * Retrieves total carts and their progress.
     *
     * @return array<string, float|int>
     */
    public function getTotalCartsProgress()
    {
        return [
            'previous' => $previous = $this->getTotalCarts($this->lastStartDate, $this->lastEndDate),
            'current' => $current = $this->getTotalCarts($this->startDate, $this->endDate),
            'progress' => $this->getPercentageChange($previous, $current),
        ];
    }

    /**
     * Retrieves today carts and their progress.
     *
     * @return array<string, float|int>
     */
    public function getTodayCartsProgress(): array
    {
        return [
            'previous' => $previous = $this->getTotalCarts(now()->subDay()->startOfDay(), now()->subDay()->endOfDay()),
            'current' => $current = $this->getTotalCarts(now()->today(), now()->endOfDay()),
            'progress' => $this->getPercentageChange($previous, $current),
        ];
    }

    /**
     * Retrieves total abandoned sales and their progress.
     *
     * @return array<string, float|int|string>
     */
    public function getTotalAbandonedSalesProgress()
    {
        return [
            'previous' => $previous = $this->getTotalAbandonedSales($this->lastStartDate, $this->lastEndDate),
            'current' => $current = $this->getTotalAbandonedSales($this->startDate, $this->endDate),
            'formatted_total' => core()->formatBasePrice($current),
            'progress' => $this->getPercentageChange($previous, $current),
        ];
    }

    /**
     * Retrieves total abandoned carts and their progress.
     *
     * @return array<string, float|int>
     */
    public function getTotalAbandonedCartsProgress()
    {
        return [
            'previous' => $previous = $this->getTotalAbandonedCarts($this->lastStartDate, $this->lastEndDate),
            'current' => $current = $this->getTotalAbandonedCarts($this->startDate, $this->endDate),
            'progress' => $this->getPercentageChange($previous, $current),
        ];
    }

    /**
     * Retrieves total abandoned carts rate and their progress.
     *
     * @return array<string, float|int>
     */
    public function getTotalAbandonedCartRateProgress()
    {
        return [
            'previous' => $previous = $this->getTotalAbandonedCartRate($this->lastStartDate, $this->lastEndDate),
            'current' => $current = $this->getTotalAbandonedCartRate($this->startDate, $this->endDate),
            'progress' => $this->getPercentageChange($previous, $current),
        ];
    }

    /**
     * Retrieves total carts.
     *
     * @param  Carbon  $startDate
     * @param  Carbon  $endDate
     */
    public function getTotalCarts($startDate, $endDate): int
    {
        return $this->cartRepository
            ->resetModel()
            ->whereIn('channel_id', $this->channelIds)
            ->whereBetween('created_at', [$startDate, $endDate])
            ->count();
    }

    /**
     * Retrieves total abandoned carts.
     *
     * @param  Carbon  $startDate
     * @param  Carbon  $endDate
     */
    public function getTotalAbandonedCarts($startDate, $endDate): int
    {
        return $this->cartRepository
            ->resetModel()
            ->where('is_active', 1)
            ->whereIn('channel_id', $this->channelIds)
            ->whereBetween('created_at', [$startDate, $this->getAbandonedUntil($endDate)])
            ->count();
    }

    /**
     * Retrieves total abandoned cart rate.
     *
     * @param  Carbon  $startDate
     * @param  Carbon  $endDate
     */
    public function getTotalAbandonedCartRate($startDate, $endDate): float
    {
        $totalCarts = $this->getTotalCarts($startDate, $endDate);

        if (! $totalCarts) {
            return 0;
        }

        return ($this->getTotalAbandonedCarts($startDate, $endDate) * 100) / $totalCarts;
    }

    /**
     * Retrieves total abandoned sales.
     *
     * @param  Carbon  $startDate
     * @param  Carbon  $endDate
     */
    public function getTotalAbandonedSales($startDate, $endDate): int
    {
        return $this->cartRepository
            ->resetModel()
            ->where('is_active', 1)
            ->whereIn('channel_id', $this->channelIds)
            ->whereBetween('created_at', [$startDate, $this->getAbandonedUntil($endDate)])
            ->sum('base_grand_total');
    }

    /**
     * Retrieves abandoned cart products.
     *
     * @param  int  $limit
     */
    public function getAbandonedCartProducts($limit = null): Collection
    {
        return $this->cartItemRepository
            ->resetModel()
            ->leftJoin('cart', 'cart_items.cart_id', '=', 'cart.id')
            ->select('product_id as id', 'name')
            ->addSelect(DB::raw('COUNT(*) as count'))
            ->where('is_active', 1)
            ->whereIn('cart.channel_id', $this->channelIds)
            ->whereBetween('cart.created_at', [$this->startDate, $this->getAbandonedUntil($this->endDate)])
            ->groupBy('product_id', 'name')
            ->limit($limit)
            ->orderByDesc('count')
            ->get();
    }

    /**
     * Retrieves total abandoned cart products.
     */
    public function getTotalAbandonedCartProducts(): int
    {
        return $this->cartItemRepository
            ->resetModel()
            ->distinct('product_id')
            ->leftJoin('cart', 'cart_items.cart_id', '=', 'cart.id')
            ->where('is_active', 1)
            ->whereIn('cart.channel_id', $this->channelIds)
            ->whereBetween('cart.created_at', [$this->startDate, $this->getAbandonedUntil($this->endDate)])
            ->count();
    }

    /**
     * Retrieves total unique cart users, counting each guest cart that has no email yet as its own user.
     * The known users are counted in the database, so a large store never loads one row per user.
     *
     * @param  Carbon  $startDate
     * @param  Carbon  $endDate
     */
    public function getTotalUniqueCartsUsers($startDate, $endDate): int
    {
        $carts = $this->cartRepository
            ->resetModel()
            ->whereIn('cart.channel_id', $this->channelIds)
            ->whereBetween('created_at', [$startDate, $endDate]);

        $anonymousUsers = $carts->clone()
            ->whereNull('customer_email')
            ->whereNull('customer_id')
            ->count();

        $identifiedUsers = $carts->clone()
            ->select('customer_email', 'customer_id')
            ->where(function (Builder $query): void {
                $query->whereNotNull('customer_email')
                    ->orWhereNotNull('customer_id');
            })
            ->groupBy('customer_email', 'customer_id');

        return $anonymousUsers + DB::query()->fromSub($identifiedUsers, 'identified_users')->count();
    }

    /**
     * Returns the latest creation date of an abandoned cart in a period. A cart younger than two days
     * may still be ordered, so a report that reaches into them ends two days ago, and the period it is
     * compared with ends earlier by the same time.
     */
    protected function getAbandonedUntil(CarbonInterface $endDate): CarbonInterface
    {
        $tooYoung = (int) now()->subDays(2)->diffInSeconds($this->endDate, false);

        return $endDate->copy()->subSeconds(max(0, $tooYoung));
    }
}
