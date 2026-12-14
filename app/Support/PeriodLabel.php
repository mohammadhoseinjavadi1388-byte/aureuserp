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
}
