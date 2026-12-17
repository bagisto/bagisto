<?php

use Carbon\Carbon as BaseCarbon;
use Illuminate\Support\Carbon;
use Webkul\Admin\Helpers\Reporting\Sale;
use Webkul\Core\Models\Channel;

/**
 * Record one invoiced order of 10.00 on each of the dates and return the sales over time for the range,
 * as totals keyed by their position in the graph.
 */
function salesOverTime(array $dates, string $start, string $end, string $period): array
{
    $channel = Channel::factory()->create();

    foreach ($dates as $date) {
        test()->createOrder([
            'channel_id' => $channel->id,
            'base_grand_total_invoiced' => 10,
        ])->forceFill(['created_at' => Carbon::parse($date)])->saveQuietly();
    }

    $sale = app(Sale::class)->setChannel($channel->code);

    $stats = $sale->getTotalSalesOverTime(
        Carbon::parse($start)->startOfDay(),
        Carbon::parse($end)->endOfDay(),
        $period,
        true
    );

    return array_filter(array_map(fn (array $stat): float => (float) $stat['total'], $stats));
}

// ============================================================================
// Sales Over Time
// ============================================================================

it('should count every order of the range once in the graph', function (string $start, string $end, string $period, array $expected): void {
    $dates = [
        '2025-01-31 10:00:00',
        '2025-02-10 10:00:00',
        '2025-12-31 10:00:00',
        '2026-01-01 10:00:00',
        '2026-01-03 10:00:00',
        '2026-01-04 10:00:00',
        '2026-02-10 10:00:00',
        '2026-03-02 10:00:00',
    ];

    $totals = salesOverTime($dates, $start, $end, $period);

    expect(array_keys($totals))->toBe(array_keys($expected));

    foreach ($expected as $position => $total) {
        expect($totals[$position])->toBePrice($total);
    }
})->with([
    'days across a new year' => ['2025-12-30', '2026-01-10', 'auto', [1 => 10.0, 2 => 10.0, 4 => 10.0, 5 => 10.0]],
    'weeks across a new year' => ['2025-12-20', '2026-03-03', 'auto', [2 => 30.0, 3 => 10.0, 8 => 10.0, 11 => 10.0]],
    'months that start on the 31st' => ['2025-01-31', '2025-08-10', 'auto', [0 => 20.0]],
    'more than twelve months' => ['2025-01-31', '2026-03-03', 'auto', [0 => 20.0, 11 => 40.0, 12 => 10.0, 13 => 10.0]],
    'the month period with a later day in the first month' => ['2025-12-15', '2026-03-03', 'month', [0 => 10.0, 1 => 30.0, 2 => 10.0, 3 => 10.0]],
    'the year period with a later day in the first year' => ['2025-06-01', '2026-03-03', 'year', [0 => 10.0, 1 => 50.0]],
]);

it('should label the first interval of the graph with the start of the range', function (string $end, int $intervals): void {
    $stats = app(Sale::class)->getTotalSalesOverTime(
        Carbon::parse('2026-01-15')->startOfDay(),
        Carbon::parse($end)->endOfDay(),
        'auto',
        true
    );

    expect($stats)->toHaveCount($intervals)
        ->and($stats[0]['label'])->toBe('15 Jan');
})->with([
    'days' => ['2026-01-20', 6],
    'weeks' => ['2026-03-31', 12],
    'months' => ['2026-08-10', 7],
]);

it('should return an empty graph instead of failing for a range that ends before it starts', function (string $start): void {
    $stats = app(Sale::class)->getTotalSalesOverTime(
        Carbon::parse($start)->startOfDay(),
        Carbon::parse('2026-01-01')->endOfDay(),
        'auto',
        true
    );

    expect($stats)->toBe([]);
})->with([
    'days' => ['2026-01-10'],
    'weeks' => ['2026-03-31'],
    'months' => ['2026-12-31'],
]);

it('should accept base Carbon dates, as the public reporting methods document', function (string $end): void {
    $stats = app(Sale::class)->getTotalSalesOverTime(
        BaseCarbon::parse('2026-01-15')->startOfDay(),
        BaseCarbon::parse($end)->endOfDay(),
        'auto',
        true
    );

    expect($stats[0]['label'])->toBe('15 Jan');
})->with([
    'days' => ['2026-01-20'],
    'weeks' => ['2026-03-31'],
    'months' => ['2026-08-10'],
]);
