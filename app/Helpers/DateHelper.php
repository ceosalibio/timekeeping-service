<?php
namespace App\Helpers;

use Carbon\Carbon;
use Carbon\CarbonPeriod;
use InvalidArgumentException;

class DateHelper
{
    /**
     * Normalize a value to an array. If null/empty returns empty array.
     *
     * @param mixed $value
     * @return array
     */
    public static function normalizeToArray($value): array
    {
        if (is_null($value)) {
            return [];
        }
        return is_array($value) ? array_values($value) : [$value];
    }

    /**
     * Parse and format date strings to Y-m-d. Throws InvalidArgumentException on invalid date.
     *
     * @param array $rawDates
     * @return array
     */
    public static function parseAndFormatDates(array $rawDates): array
    {
        $out = [];
        foreach ($rawDates as $d) {
            try {
                $out[] = Carbon::parse($d)->format('Y-m-d');
            } catch (\Exception $e) {
                throw new InvalidArgumentException("Invalid date: {$d}");
            }
        }
        return $out;
    }

    /**
     * Expand dates for overtime according to brokenDate flag.
     * If brokenDate is false, treat provided dates as a start/end range and return all dates in range.
     * If brokenDate is true, return unique sorted provided dates.
     *
     * @param array $dates Y-m-d formatted dates
     * @param bool $brokenDate
     * @return array
     */
    public static function expandedDates(array $dates, bool $brokenDate): array
    {
        if (empty($dates)) {
            return [];
        }

        $dates = array_values(array_unique($dates));
        sort($dates);

        if ($brokenDate === false) {
            $start = Carbon::parse($dates[0]);
            $end = Carbon::parse($dates[count($dates) - 1]);
            if ($end->lt($start)) {
                [$start, $end] = [$end, $start];
            }
            $period = new CarbonPeriod($start, $end);
            $out = [];
            foreach ($period as $dt) {
                $out[] = $dt->format('Y-m-d');
            }
            return $out;
        }

        // brokenDate true -> only the specified dates
        return $dates;
    }

}