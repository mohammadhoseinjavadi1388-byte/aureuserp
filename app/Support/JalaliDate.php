<?php

namespace App\Support;

use Carbon\CarbonInterface;

class JalaliDate
{
    /**
     * @var array<int, string>
     */
    public const MONTHS = [
        1 => 'فروردین',
        2 => 'اردیبهشت',
        3 => 'خرداد',
        4 => 'تیر',
        5 => 'مرداد',
        6 => 'شهریور',
        7 => 'مهر',
        8 => 'آبان',
        9 => 'آذر',
        10 => 'دی',
        11 => 'بهمن',
        12 => 'اسفند',
    ];

    /**
     * Keyed by Carbon's dayOfWeek, where 0 is Sunday.
     *
     * @var array<int, string>
     */
    public const WEEKDAYS = [
        0 => 'یکشنبه',
        1 => 'دوشنبه',
        2 => 'سه‌شنبه',
        3 => 'چهارشنبه',
        4 => 'پنج‌شنبه',
        5 => 'جمعه',
        6 => 'شنبه',
    ];

    /**
     * Dates are shown in the Solar Hijri (Jalali) calendar only for the Persian locale.
     * Stored values, queries and exports always stay Gregorian.
     */
    public static function isActive(): bool
    {
        return app()->getLocale() === 'fa';
    }

    /**
     * @return array{0: int, 1: int, 2: int} Jalali year, month and day
     */
    public static function fromGregorian(int $year, int $month, int $day): array
    {
        $daysBeforeMonth = [0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334];
        $leapYear = $month > 2 ? $year + 1 : $year;

        $days = 355666 + (365 * $year)
            + intdiv($leapYear + 3, 4)
            - intdiv($leapYear + 99, 100)
            + intdiv($leapYear + 399, 400)
            + $day + $daysBeforeMonth[$month - 1];

        $jalaliYear = -1595 + (33 * intdiv($days, 12053));
        $days %= 12053;

        $jalaliYear += 4 * intdiv($days, 1461);
        $days %= 1461;

        if ($days > 365) {
            $jalaliYear += intdiv($days - 1, 365);
            $days = ($days - 1) % 365;
        }

        if ($days < 186) {
            return [$jalaliYear, 1 + intdiv($days, 31), 1 + ($days % 31)];
        }

        return [$jalaliYear, 7 + intdiv($days - 186, 30), 1 + (($days - 186) % 30)];
    }

    /**
     * @return array{0: int, 1: int, 2: int} Gregorian year, month and day
     */
    public static function toGregorian(int $jalaliYear, int $jalaliMonth, int $jalaliDay): array
    {
        $jalaliYear += 1595;

        $days = -355668 + (365 * $jalaliYear)
            + (intdiv($jalaliYear, 33) * 8)
            + intdiv(($jalaliYear % 33) + 3, 4)
            + $jalaliDay
            + ($jalaliMonth < 7 ? ($jalaliMonth - 1) * 31 : (($jalaliMonth - 7) * 30) + 186);

        $year = 400 * intdiv($days, 146097);
        $days %= 146097;

        if ($days > 36524) {
            $days--;
            $year += 100 * intdiv($days, 36524);
            $days %= 36524;

            if ($days >= 365) {
                $days++;
            }
        }

        $year += 4 * intdiv($days, 1461);
        $days %= 1461;

        if ($days > 365) {
            $year += intdiv($days - 1, 365);
            $days = ($days - 1) % 365;
        }

        $day = $days + 1;
        $isLeap = ($year % 4 === 0 && $year % 100 !== 0) || $year % 400 === 0;
        $monthLengths = [31, $isLeap ? 29 : 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31];
        $month = 1;

        foreach ($monthLengths as $length) {
            if ($day <= $length) {
                break;
            }

            $day -= $length;
            $month++;
        }

        return [$year, $month, $day];
    }

    /**
     * Two shapes only, so every screen reads the same way: a format that names the month
     * gives «22 آذر 1405», a numeric one gives «1405/09/22». A time is added when the
     * format asks for one. Digits stay Latin here; the Persian font draws them as Persian.
     *
     * @param  string  $format  a PHP date() format, as passed to Filament's date() and dateTime()
     */
    public static function format(CarbonInterface $date, string $format): string
    {
        $letters = preg_replace('/\\\\./u', '', $format) ?? $format;

        $hasDate = (bool) preg_match('/[dDjlNSwzWFmMntLoYycrU]/', $letters);
        $hasTime = (bool) preg_match('/[aABgGhHisuvcrU]/', $letters);
        $namesMonth = (bool) preg_match('/[FMDl]/', $letters);
        $namesWeekday = (bool) preg_match('/[Dl]/', $letters);
        $hasSeconds = str_contains($letters, 's');
        $hasYear = (bool) preg_match('/[YyocrU]/', $letters);

        $time = $hasTime ? $date->format($hasSeconds ? 'H:i:s' : 'H:i') : '';

        if (! $hasDate) {
            return $time;
        }

        [$year, $month, $day] = static::fromGregorian($date->year, $date->month, $date->day);

        if ($namesMonth) {
            $text = $day.' '.static::MONTHS[$month].($hasYear ? ' '.$year : '');

            if ($namesWeekday) {
                $text = static::WEEKDAYS[$date->dayOfWeek].' '.$text;
            }

            return $hasTime ? $text.'، '.$time : $text;
        }

        $text = $hasYear ? sprintf('%04d/%02d/%02d', $year, $month, $day) : sprintf('%02d/%02d', $month, $day);

        return $hasTime ? $text.' '.$time : $text;
    }
}
