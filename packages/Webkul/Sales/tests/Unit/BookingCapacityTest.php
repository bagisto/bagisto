<?php

use Webkul\BookingProduct\Models\Booking;
use Webkul\BookingProduct\Models\BookingProduct;
use Webkul\BookingProduct\Models\BookingProductEventTicket;
use Webkul\BookingProduct\Repositories\BookingRepository;
use Webkul\Sales\Exceptions\InsufficientInventoryException;
use Webkul\Sales\Models\Order;

/**
 * An event with a single ticket on sale for the given number of places.
 */
function eventTicketWithPlaces(int $places): BookingProductEventTicket
{
    $bookingProduct = BookingProduct::query()->create([
        'product_id' => test()->createSimpleProduct()->id,
        'type' => 'event',
        'qty' => 0,
        'available_from' => now()->subDay(),
        'available_to' => now()->addMonth(),
    ]);

    return BookingProductEventTicket::query()->create([
        'booking_product_id' => $bookingProduct->id,
        'price' => 10,
        'qty' => $places,
    ]);
}

/**
 * An order for one place on an event ticket, as checkout leaves it before its bookings are written.
 */
function orderForEventTicket(BookingProductEventTicket $ticket): Order
{
    $productId = BookingProduct::query()->whereKey($ticket->booking_product_id)->value('product_id');

    return test()->createOrder(items: [[
        'product_id' => $productId,
        'type' => 'booking',
        'qty_ordered' => 1,
        'additional' => [
            'product_id' => $productId,
            'quantity' => 1,
            'booking' => ['ticket_id' => $ticket->id],
        ],
    ]]);
}

// ============================================================================
// Event Tickets
// ============================================================================

it('should book every order while the ticket still has places', function (): void {
    $ticket = eventTicketWithPlaces(2);

    app(BookingRepository::class)->create(['order' => orderForEventTicket($ticket)]);

    app(BookingRepository::class)->create(['order' => orderForEventTicket($ticket)]);

    expect(Booking::query()->where('booking_product_event_ticket_id', $ticket->id)->count())->toBe(2);
});

it('should refuse the second order for the last place even though checkout let both through', function (): void {
    $ticket = eventTicketWithPlaces(1);

    $first = orderForEventTicket($ticket);

    $second = orderForEventTicket($ticket);

    app(BookingRepository::class)->create(['order' => $first]);

    expect(fn () => app(BookingRepository::class)->create(['order' => $second]))
        ->toThrow(InsufficientInventoryException::class)
        ->and(Booking::query()->where('booking_product_event_ticket_id', $ticket->id)->count())->toBe(1);
});
