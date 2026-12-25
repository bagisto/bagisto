<?php

use Webkul\Admin\Enums\Components\DateRangeOptionEnum;

// ============================================================================
// Date Range Presets
// ============================================================================

it('should offer the calendar months before the current one', function (string $now, string $name, string $from, string $to): void {
    $this->travelTo($now);

    expect(collect(DateRangeOptionEnum::options('Y-m-d'))->firstWhere('name', $name))
        ->toMatchArray(['from' => $from, 'to' => $to]);
})->with([
    'last month in the middle of a month' => ['2026-12-15 10:00:00', 'last_month', '2026-11-01', '2026-11-30'],
    'last month on the 31st' => ['2026-12-31 10:00:00', 'last_month', '2026-11-01', '2026-11-30'],
    'last month at the end of March' => ['2026-03-30 10:00:00', 'last_month', '2026-02-01', '2026-02-28'],
    'last three months on the 31st' => ['2026-12-31 10:00:00', 'last_three_months', '2026-09-01', '2026-11-30'],
    'last six months on the 31st' => ['2026-12-31 10:00:00', 'last_six_months', '2026-06-01', '2026-11-30'],
]);
