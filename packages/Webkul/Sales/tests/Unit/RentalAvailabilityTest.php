<?php

use Webkul\BookingProduct\Helpers\RentalSlot;
use Webkul\BookingProduct\Models\BookingProduct;
use Webkul\BookingProduct\Models\BookingProductRentalSlot;
use Webkul\BookingProduct\Repositories\BookingRepository;

/**
 * A rental with a single unit to hire out.
 */
function singleUnitRental(string $rentingType): BookingProduct
{
    $bookingProduct = BookingProduct::query()->create([
        'product_id' => test()->createSimpleProduct()->id,
        'type' => 'rental',
        'qty' => 1,
        'available_every_week' => 1,
    ]);

    BookingProductRentalSlot::query()->create([
        'booking_product_id' => $bookingProduct->id,
        'renting_type' => $rentingType,
        'daily_price' => 10,
        'hourly_price' => 5,
        'same_slot_all_days' => 1,
        'slots' => [['from' => '09:00', 'to' => '18:00']],
    ]);

    return $bookingProduct;
}

/**
 * Book the rental's only unit through an order, for the given booking options.
 */
function bookRental(BookingProduct $rental, array $booking): void
{
    $order = test()->createOrder(items: [[
        'product_id' => $rental->product_id,
        'type' => 'booking',
        'qty_ordered' => 1,
        'additional' => ['product_id' => $rental->product_id, 'quantity' => 1, 'booking' => $booking],
    ]]);

    app(BookingRepository::class)->create(['order' => $order]);
}

/**
 * Whether the rental still has its unit free for the given booking options.
 */
function rentalIsFree(BookingProduct $rental, array $booking): bool
{
    return app(RentalSlot::class)->isItemHaveQuantity([
        'product_id' => $rental->product_id,
        'quantity' => 1,
        'additional' => ['booking' => $booking],
    ]);
}

/**
 * Daily booking options, counted in days from today.
 *
 * @return array<string, string>
 */
function rentalDays(int $from, int $to): array
{
    return [
        'renting_type' => 'daily',
        'date_from' => now()->addDays($from)->format('Y-m-d'),
        'date_to' => now()->addDays($to)->format('Y-m-d'),
    ];
}

/**
 * Hourly booking options for tomorrow.
 *
 * @return array<string, array<string, int>|string>
 */
function rentalHours(int $from, int $to): array
{
    return [
        'renting_type' => 'hourly',
        'date' => now()->addDay()->format('Y-m-d'),
        'slot' => [
            'from' => now()->addDay()->setTime($from, 0)->getTimestamp(),
            'to' => now()->addDay()->setTime($to, 0)->getTimestamp(),
        ],
    ];
}

// ============================================================================
// Daily Rentals
// ============================================================================

it('should tell whether a daily rental is free next to an existing booking', function (int $from, int $to, bool $isFree): void {
    $rental = singleUnitRental('daily');

    bookRental($rental, rentalDays(5, 10));

    expect(rentalIsFree($rental, rentalDays($from, $to)))->toBe($isFree);
})->with([
    'inside the booking' => [7, 8, false],
    'around the booking' => [4, 11, false],
    'the same days' => [5, 10, false],
    'overlapping its start' => [4, 5, false],
    'overlapping its end' => [10, 11, false],
    'ending the day before' => [3, 4, true],
    'starting the day after' => [11, 12, true],
]);

// ============================================================================
// Hourly Rentals
// ============================================================================

it('should tell whether an hourly rental is free next to an existing booking', function (int $from, int $to, bool $isFree): void {
    $rental = singleUnitRental('hourly');

    bookRental($rental, rentalHours(11, 15));

    expect(rentalIsFree($rental, rentalHours($from, $to)))->toBe($isFree);
})->with([
    'inside the booking' => [12, 13, false],
    'around the booking' => [10, 16, false],
    'the same hours' => [11, 15, false],
    'ending when it starts' => [10, 11, true],
    'starting when it ends' => [15, 16, true],
]);
