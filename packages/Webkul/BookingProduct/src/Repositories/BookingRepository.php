<?php

namespace Webkul\BookingProduct\Repositories;

use Carbon\Carbon;
use Closure;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Webkul\BookingProduct\Contracts\Booking;
use Webkul\BookingProduct\Helpers\Booking as BookingHelper;
use Webkul\Core\Eloquent\Repository;
use Webkul\Sales\Contracts\OrderItem;
use Webkul\Sales\Exceptions\InsufficientInventoryException;

class BookingRepository extends Repository
{
    /**
     * Specify the model class name.
     */
    public function model(): string
    {
        return Booking::class;
    }

    /**
     * Create the bookings of an order, refusing one whose slot or ticket another order filled meanwhile.
     */
    public function create(array $data): void
    {
        $order = $data['order'];

        foreach ($order->items()->get() as $item) {
            if ($item->type != 'booking') {
                continue;
            }

            $this->ensureCapacity($item);

            Event::dispatch('booking_product.booking.save.before', $item);

            $from = null;
            $to = null;

            $bookingItem = $item->additional['booking'];

            if (isset($bookingItem['slot'])) {
                if (isset($bookingItem['slot']['from'], $bookingItem['slot']['to'])) {
                    $from = $bookingItem['slot']['from'];

                    $to = $bookingItem['slot']['to'];
                } else {
                    $timestamps = explode('-', $bookingItem['slot']);

                    $from = $timestamps[0];

                    $to = $timestamps[1];
                }
            } elseif (isset($bookingItem['date_from'], $bookingItem['date_to'])) {
                $from = Carbon::createFromTimeString($bookingItem['date_from'].' 00:00:00')->getTimestamp();

                $to = Carbon::createFromTimeString($bookingItem['date_to'].' 23:59:59')->getTimestamp();
            }

            $bookingProduct = $item->product?->booking_products()->first();

            $allowCancellation = $bookingProduct
                ? (bool) ($bookingProduct->allow_cancellation ?? true)
                : true;

            $booking = parent::create([
                'qty' => $item->qty_ordered,
                'from' => $from,
                'to' => $to,
                'allow_cancellation' => $allowCancellation,
                'order_id' => $order->id,
                'order_item_id' => $item->id,
                'product_id' => $item->product_id,
                'booking_product_event_ticket_id' => $bookingItem['ticket_id'] ?? null,
            ]);

            Event::dispatch('booking_product.booking.save.after', $booking);
        }
    }

    /**
     * Get all bookings for the given date and time range.
     *
     * @param  array<int, mixed>  $dateRange
     */
    public function getBookings(array $dateRange): Collection
    {
        $tablePrefix = DB::getTablePrefix();

        return $this->select(
            'bookings.id',
            'bookings.order_id',
            'bookings.from as start',
            'bookings.to as end',
            'orders.status as status',
            'orders.customer_email as email',
            'orders.created_at as created_at',
            'products.sku as product_sku',
            'product_flat.name as product_name',
            'order_items.additional as item_additional',
            'addresses.address as address',
            'addresses.phone as contact',
            'addresses.city as city',
            'addresses.state as state',
            'addresses.country as country',
            'addresses.postcode as postcode',
        )
            ->addSelect(DB::raw(db_grammar()->concat($tablePrefix.'orders.customer_first_name', "' '", $tablePrefix.'orders.customer_last_name').' as full_name'))
            ->leftJoin('orders', 'bookings.order_id', '=', 'orders.id')
            ->leftJoin('order_items', 'bookings.order_item_id', '=', 'order_items.id')
            ->leftJoin('products', 'bookings.product_id', '=', 'products.id')
            ->leftJoin('product_flat', function ($join): void {
                $join->on('product_flat.product_id', '=', 'products.id')
                    ->where('product_flat.locale', core()->getCurrentLocale()->code)
                    ->where('product_flat.channel', core()->getCurrentChannelCode());
            })
            ->leftJoin('addresses', 'bookings.order_id', '=', 'addresses.order_id')
            ->where('bookings.from', '<=', $dateRange[1])
            ->where('bookings.to', '>=', $dateRange[0])
            ->distinct()
            ->get();
    }

    /**
     * The quantity still held by the bookings a scope selects. Inside a transaction, where an order is written,
     * the rows are locked and summed here, as PostgreSQL will not lock rows it aggregates.
     */
    public function bookedQuantity(Closure $scope): int
    {
        $query = $this->getModel()->newQuery()
            ->join('order_items', 'bookings.order_item_id', '=', 'order_items.id');

        $scope($query);

        if (! $query->getConnection()->transactionLevel()) {
            return (int) $query->sum(DB::raw('qty_ordered - qty_canceled - qty_refunded'));
        }

        return (int) $query->lockForUpdate()
            ->get(['order_items.qty_ordered', 'order_items.qty_canceled', 'order_items.qty_refunded'])
            ->sum(fn ($booking): int|float => $booking->qty_ordered - $booking->qty_canceled - $booking->qty_refunded);
    }

    /**
     * Refuse a booking item its slot or ticket has no room left for, checked while the booking product's row
     * is held so two orders cannot both take the last place.
     */
    protected function ensureCapacity(OrderItem $item): void
    {
        $bookingProduct = app(BookingProductRepository::class)->getModel()->newQuery()
            ->where('product_id', $item->product_id)
            ->lockForUpdate()
            ->first();

        if (! $bookingProduct) {
            return;
        }

        $typeHelper = app(app(BookingHelper::class)->getTypeHelper($bookingProduct->type));

        $hasRoom = $typeHelper->isItemHaveQuantity([
            'product_id' => $item->product_id,
            'quantity' => $item->qty_ordered,
            'additional' => $item->additional,
        ]);

        if (! $hasRoom) {
            throw new InsufficientInventoryException(trans('shop::app.checkout.cart.inventory-warning'));
        }
    }
}
