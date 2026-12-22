<?php

namespace Webkul\Admin\Helpers\Reporting;

use Carbon\CarbonInterface;
use Carbon\CarbonPeriod;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

abstract class AbstractReporting
{
    /**
     * The channel ids.
     */
    protected array $channelIds;

    /**
     * The starting date for a given period.
     */
    protected Carbon $startDate;

    /**
     * The ending date for a given period.
     */
    protected Carbon $endDate;

    /**
     * The starting date for the previous period.
     */
    protected Carbon $lastStartDate;

    /**
     * The ending date for the previous period.
     */
    protected Carbon $lastEndDate;

    /**
     * Create a helper instance.
     */
    public function __construct()
    {
        $this->setChannel(request()->query('channel'));

        $this->setStartDate(request()->date('start'));

        $this->setEndDate(request()->date('end'));
    }

    /**
     * Sets the channel IDs and codes.
     */
    public function setChannel(?string $code = null): self
    {
        $this->channelIds = core()->getAllChannels()
            ->filter(function ($channel) use ($code): bool {
                return $code ? $channel->code == $code : true;
            })
            ->pluck('id')
            ->toArray();

        return $this;
    }

    /**
     * Set the start date or default to 30 days ago if not provided.
     */
    public function setStartDate(?Carbon $startDate = null): self
    {
        $this->startDate = $startDate ? $startDate->startOfDay() : now()->subDays(30)->startOfDay();

        $this->setLastStartDate();

        return $this;
    }

    /**
     * Sets the end date to the provided date's end of day, or to the current
     * date if not provided or if the provided date is in the future.
     */
    public function setEndDate(?Carbon $endDate = null): self
    {
        $this->endDate = ($endDate && $endDate->endOfDay() <= now()) ? $endDate->endOfDay() : now();

        $this->setLastEndDate();

        return $this;
    }

    /**
     * Get the start date.
     *
     * @return \Carbon\Carbon
     */
    public function getStartDate(): Carbon
    {
        return $this->startDate;
    }

    /**
     * Get the end date.
     *
     * @return \Carbon\Carbon
     */
    public function getEndDate(): Carbon
    {
        return $this->endDate;
    }

    /**
     * Get the last start date.
     *
     * @return \Carbon\Carbon
     */
    public function getLastStartDate(): Carbon
    {
        return $this->lastStartDate;
    }

    /**
     * Get the last end date.
     *
     * @return \Carbon\Carbon
     */
    public function getLastEndDate(): Carbon
    {
        return $this->lastEndDate;
    }

    /**
     * Calculate the percentage change between previous and current values.
     *
     * @param  float|int  $previous
     * @param  float|int  $current
     */
    public function getPercentageChange($previous, $current): float|int
    {
        if (! $previous) {
            return $current ? 100 : 0;
        }

        return ($current - $previous) / $previous * 100;
    }

    /**
     * Returns time intervals; an auto period groups by month beyond five months, by week beyond six
     * weeks and by day otherwise.
     *
     * @param  \Carbon\Carbon  $startDate
     * @param  \Carbon\Carbon  $endDate
     * @param  string  $period
     * @return array
     */
    public function getTimeInterval($startDate, $endDate, $period)
    {
        if ($period == 'auto') {
            $intervals = $this->getMonthsInterval($startDate, $endDate)
                ?: $this->getWeeksInterval($startDate, $endDate)
                ?: $this->getDaysInterval($startDate, $endDate);

            return [
                'group_column' => $this->getIntervalGroupColumn($intervals),
                'intervals' => $intervals,
            ];
        } else {
            $datePeriod = CarbonPeriod::create($startDate->clone()->startOf($period), "1 $period", $endDate);

            if ($period == 'year') {
                $formatter = '?';
            } elseif ($period == 'month') {
                $formatter = '?-?';
            } else {
                $formatter = '?-?-?';
            }

            $groupColumn = db_grammar()->dateFormat('created_at', Str::replaceArray('?', ['%Y', '%m', '%d'], $formatter));

            $intervals = [];

            foreach ($datePeriod as $date) {
                $formattedDate = $date->format(Str::replaceArray('?', ['Y', 'm', 'd'], $formatter));

                $intervals[] = [
                    'filter' => $formattedDate,
                    'start' => $formattedDate,
                ];
            }

            return [
                'group_column' => $groupColumn,
                'intervals' => $intervals,
            ];
        }
    }

    /**
     * Returns monthly intervals, or none for a range of five months or less.
     *
     * @param  \Carbon\Carbon  $startDate
     * @param  \Carbon\Carbon  $endDate
     * @return array
     */
    public function getMonthsInterval($startDate, $endDate)
    {
        if ((int) abs($startDate->diffInMonths($endDate)) + 1 <= 5) {
            return [];
        }

        $starts = [];

        for ($i = 0; ($start = $startDate->clone()->startOfDay()->addMonthsNoOverflow($i)) <= $endDate; $i++) {
            $starts[] = $start;
        }

        return $this->buildIntervals($starts, $endDate);
    }

    /**
     * Returns weekly intervals, or none for a range that touches seven weeks or less.
     *
     * @param  \Carbon\Carbon  $startDate
     * @param  \Carbon\Carbon  $endDate
     * @return array
     */
    public function getWeeksInterval($startDate, $endDate)
    {
        $starts = [$startDate->clone()->startOfDay()];

        $nextWeek = Carbon::parse(core()->xWeekRange($startDate, 0))->addWeek();

        while ($nextWeek <= $endDate) {
            $starts[] = $nextWeek->clone();

            $nextWeek->addWeek();
        }

        if (count($starts) <= 7) {
            return [];
        }

        return $this->buildIntervals($starts, $endDate);
    }

    /**
     * Returns daily intervals.
     *
     * @param  \Carbon\Carbon  $startDate
     * @param  \Carbon\Carbon  $endDate
     * @return array
     */
    public function getDaysInterval($startDate, $endDate)
    {
        $starts = [];

        for ($i = 0; ($start = $startDate->clone()->startOfDay()->addDays($i)) <= $endDate; $i++) {
            $starts[] = $start;
        }

        return $this->buildIntervals($starts, $endDate);
    }

    /**
     * Returns an interval for each start date, which lasts until the next one or the end date.
     *
     * @param  array<int, CarbonInterface>  $starts
     */
    protected function buildIntervals(array $starts, CarbonInterface $endDate): array
    {
        $intervals = [];

        foreach ($starts as $index => $start) {
            $end = isset($starts[$index + 1]) ? $starts[$index + 1]->clone()->subSecond() : $endDate;

            $intervals[] = [
                'filter' => $index,
                'from' => $start->format('Y-m-d H:i:s'),
                'start' => $start->translatedFormat('d M'),
                'end' => $end->translatedFormat('d M'),
            ];
        }

        return $intervals;
    }

    /**
     * Returns the expression that gives the index of the interval a row was created in, or a constant
     * when a range that ends before it starts leaves no intervals.
     */
    protected function getIntervalGroupColumn(array $intervals): string
    {
        if (! $intervals) {
            return '0';
        }

        $cases = array_map(
            fn (array $interval): string => "WHEN created_at >= '{$interval['from']}' THEN {$interval['filter']}",
            array_reverse($intervals)
        );

        return 'CASE '.implode(' ', $cases).' ELSE 0 END';
    }

    /**
     * Sets the previous period to start the same number of calendar days earlier.
     */
    private function setLastStartDate(): void
    {
        if (! isset($this->startDate)) {
            $this->setStartDate(request()->date('start'));
        }

        if (! isset($this->endDate)) {
            $this->setEndDate(request()->date('end'));
        }

        $days = (int) abs($this->startDate->clone()->startOfDay()->diffInDays($this->endDate->clone()->startOfDay())) + 1;

        $this->lastStartDate = $this->startDate->clone()->subDays($days);
    }

    /**
     * Sets the previous period to end the day before the current one starts.
     */
    private function setLastEndDate(): void
    {
        $this->lastEndDate = $this->startDate->clone()->subDay()->endOfDay();
    }
}
