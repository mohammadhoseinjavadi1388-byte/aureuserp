<?php

namespace Webkul\Accounting\Filament\Clusters\Reporting\Pages\Concerns;

use App\Support\JalaliDate;
use Carbon\CarbonInterface;

trait NamesExportFiles
{
    /**
     * A date as it is written in the name of an exported file: the Jalali date in Persian
     * (1405-09-30), the Gregorian one in every other locale (2026-12-21). File names use
     * hyphens, because a slash cannot be part of one.
     */
    protected function exportFileDate(CarbonInterface $date): string
    {
        if (! JalaliDate::isActive()) {
            return $date->format('Y-m-d');
        }

        [$year, $month, $day] = JalaliDate::fromGregorian($date->year, $date->month, $date->day);

        return sprintf('%04d-%02d-%02d', $year, $month, $day);
    }
}
