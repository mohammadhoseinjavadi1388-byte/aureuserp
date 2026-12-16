<?php

namespace App\Support;

use Carbon\Carbon;
use DateTimeInterface;

class PeriodLabel
{
    /**
     * The label of one day on a chart axis, a legend or a report column: Jalali in Persian
     * («11 دی»), the given PHP date() format in every other locale.
     *
     * @param  bool  $translated  whether the other locales get translated month names
     */
    public static function day(DateTimeInterface $date, string $format, bool $translated = false): string
    {
        $date = Carbon::instance($date);

        if (JalaliDate::isActive()) {
            return JalaliDate::format($date, $format);
        }

        return $translated ? $date->translatedFormat($format) : $date->format($format);
    }

    /**
     * The label of a whole Gregorian month, for totals that the database sums per Gregorian
     * month. Such a month always covers parts of two Jalali months, so in Persian the label
     * names both («دی–بهمن 1404») instead of claiming one of them. Other locales keep the
     * given PHP date() format.
     *
     * @param  bool  $translated  whether the other locales get translated month names
     */
    public static function month(DateTimeInterface $month, string $format, bool $translated = false): string
    {
        if (! JalaliDate::isActive()) {
            return static::day($month, $format, $translated);
        }

        $firstDay = Carbon::instance($month)->startOfMonth();
        $lastDay = $firstDay->copy()->endOfMonth();

        [$startYear, $startMonth] = JalaliDate::fromGregorian($firstDay->year, $firstDay->month, $firstDay->day);
        [$endYear, $endMonth] = JalaliDate::fromGregorian($lastDay->year, $lastDay->month, $lastDay->day);

        if ($startYear !== $endYear) {
            return JalaliDate::MONTHS[$startMonth].' '.$startYear.'–'.JalaliDate::MONTHS[$endMonth].' '.$endYear;
        }

        if ($startMonth !== $endMonth) {
            return JalaliDate::MONTHS[$startMonth].'–'.JalaliDate::MONTHS[$endMonth].' '.$endYear;
        }

        return JalaliDate::MONTHS[$startMonth].' '.$endYear;
    }

    /**
     * The months of a chart axis from $start to $end. In Persian each bucket is one Jalali
     * month, from its first day up to the first day of the next, labelled «آذر 1405». In every
     * other locale each bucket is a Gregorian month, labelled with the given PHP date() format.
     * Use sumByMonth() to add amounts dated by day into these buckets.
     *
     * @param  bool  $translated  whether the other locales get translated month names
     * @return list<array{start: Carbon, end: Carbon, label: string}> the end is exclusive
     */
    public static function months(DateTimeInterface $start, DateTimeInterface $end, string $format, bool $translated = false): array
    {
        $start = Carbon::instance($start)->startOfDay();
        $end = Carbon::instance($end);
        $buckets = [];

        if (! JalaliDate::isActive()) {
            for ($cursor = $start->copy()->startOfMonth(); $cursor <= $end; $cursor->addMonthNoOverflow()) {
                $buckets[] = [
                    'start' => $cursor->copy(),
                    'end'   => $cursor->copy()->addMonthNoOverflow(),
                    'label' => static::day($cursor, $format, $translated),
                ];
            }

            return $buckets;
        }

        [$year, $month] = JalaliDate::fromGregorian($start->year, $start->month, $start->day);

        $first = static::jalaliMonthStart($year, $month);

        while ($first <= $end) {
            [$nextYear, $nextMonth] = $month === 12 ? [$year + 1, 1] : [$year, $month + 1];

            $next = static::jalaliMonthStart($nextYear, $nextMonth);

            $buckets[] = [
                'start' => $first,
                'end'   => $next,
                'label' => JalaliDate::MONTHS[$month].' '.$year,
            ];

            [$year, $month, $first] = [$nextYear, $nextMonth, $next];
        }

        return $buckets;
    }

    /**
     * Adds amounts summed per day (keyed by «Y-m-d») into the buckets of months(), in order.
     *
     * @param  iterable<string, float|int|string|null>  $amountsByDay
     * @param  list<array{start: Carbon, end: Carbon, label: string}>  $buckets
     * @return list<float>
     */
    public static function sumByMonth(iterable $amountsByDay, array $buckets): array
    {
        $totals = array_fill(0, count($buckets), 0.0);

        foreach ($amountsByDay as $day => $amount) {
            if (blank($day)) {
                continue;
            }

            $date = Carbon::parse(substr((string) $day, 0, 10))->startOfDay();

            foreach ($buckets as $index => $bucket) {
                if ($date >= $bucket['start'] && $date < $bucket['end']) {
                    $totals[$index] += (float) $amount;

                    break;
                }
            }
        }

        return $totals;
    }

    protected static function jalaliMonthStart(int $year, int $month): Carbon
    {
        [$gregorianYear, $gregorianMonth, $gregorianDay] = JalaliDate::toGregorian($year, $month, 1);

        return Carbon::create($gregorianYear, $gregorianMonth, $gregorianDay)->startOfDay();
    }
}
