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

    /**
     * The name of an exported file, the same shape for every report and for both the Excel
     * and the PDF file: the report, its date or its period, and the extension, such as
     * balance-sheet-1405-09-30.xlsx or general-ledger-1405-09-01-to-1405-09-30.pdf.
     */
    protected function exportFileName(string $report, CarbonInterface $date, ?CarbonInterface $until = null, string $extension = 'xlsx'): string
    {
        $period = $this->exportFileDate($date);

        if ($until) {
            $period .= '-to-'.$this->exportFileDate($until);
        }

        return $report.'-'.$period.'.'.$extension;
    }
}
