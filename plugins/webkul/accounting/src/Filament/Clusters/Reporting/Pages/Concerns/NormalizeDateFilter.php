<?php

namespace Webkul\Accounting\Filament\Clusters\Reporting\Pages\Concerns;

use Carbon\Carbon;
use Exception;
use Malzariey\FilamentDaterangepickerFilter\Fields\DateRangePicker;
use Webkul\Support\Filament\Forms\Components\DashboardDateRange;

trait NormalizeDateFilter
{
    /**
     * The date range field of a report. It opens on the current month, and its presets and
     * default follow the calendar the user reads: Jalali months, seasons and years in
     * Persian, Gregorian ones elsewhere.
     */
    protected function reportDateRangePicker(string $label): DateRangePicker
    {
        return DashboardDateRange::picker('date_range', 'month')
            ->label($label);
    }

    /**
     * The period a report shows when no range is picked, in the same calendar as the picker.
     *
     * @param  'month'|'quarter'|'year'  $unit
     * @return array{0: Carbon, 1: Carbon}
     */
    protected function defaultReportPeriod(string $unit = 'month'): array
    {
        return DashboardDateRange::period($unit);
    }

    protected function parseDateRange(): ?array
    {
        $dateFilter = $this->form->getState()['date_range'] ?? null;

        if (! $dateFilter) {
            return null;
        }

        if (is_array($dateFilter) && isset($dateFilter['startDate'], $dateFilter['endDate'])) {
            return [$dateFilter['startDate'], $dateFilter['endDate']];
        }

        if (is_array($dateFilter) && count($dateFilter) === 2) {
            return $this->convertDateFormat($dateFilter);
        }

        if (is_string($dateFilter)) {
            $dates = explode(' - ', $dateFilter);

            if (count($dates) === 2) {
                return $this->convertDateFormat([trim($dates[0]), trim($dates[1])]);
            }
        }

        return null;
    }

    private function convertDateFormat(array $dates): array
    {
        $convertedDates = [];

        foreach ($dates as $date) {
            if (preg_match('/^\d{2}\/\d{2}\/\d{4}$/', $date)) {
                $dateParts = explode('/', $date);
                $convertedDates[] = $dateParts[2].'-'.$dateParts[1].'-'.$dateParts[0];
            } elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                $convertedDates[] = $date;
            } else {
                try {
                    $convertedDates[] = Carbon::parse($date)->format('Y-m-d');
                } catch (Exception $e) {
                    $convertedDates[] = $date;
                }
            }
        }

        return $convertedDates;
    }
}
