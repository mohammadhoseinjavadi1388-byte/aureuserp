<?php

namespace Webkul\Accounting\Filament\Clusters\Reporting\Pages\Concerns;

use App\Support\JalaliDate;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Webkul\Accounting\Support\CompanyRateMap;

/**
 * Dates and amounts in the Excel exports of the reports, written the way the report pages
 * and their PDFs write them: Jalali dates in Persian, and amounts with the decimal places
 * of the report currency (none for the rial).
 */
trait FormatsExportCells
{
    protected ?int $exportDecimalPlaces = null;

    /**
     * A date in the calendar the user reads. A format that names the month gives «22 آذر 1405»
     * in Persian, a numeric one «1405/09/22»; other locales use the format as it is.
     */
    protected function exportDate(CarbonInterface|string|null $date, string $format = 'M d, Y'): string
    {
        if (blank($date)) {
            return '';
        }

        $date = $date instanceof CarbonInterface ? $date : Carbon::parse($date);

        return JalaliDate::isActive()
            ? JalaliDate::format($date, $format)
            : $date->format($format);
    }

    /**
     * The decimal places of the currency the report amounts are shown in.
     */
    protected function exportDecimalPlaces(): int
    {
        return $this->exportDecimalPlaces ??= (int) (CompanyRateMap::make()->presentationCurrency()?->decimal_places ?? 2);
    }

    /**
     * The Excel number format of an amount cell: «#,##0» for the rial, «#,##0.00» for a
     * currency with two decimal places.
     */
    protected function exportAmountFormat(): string
    {
        $decimalPlaces = $this->exportDecimalPlaces();

        return $decimalPlaces > 0
            ? '#,##0.'.str_repeat('0', $decimalPlaces)
            : '#,##0';
    }

    /**
     * An amount written as text, for the sheets that hold their amounts as text.
     */
    protected function exportAmount(float|int|string|null $amount): string
    {
        return number_format((float) $amount, $this->exportDecimalPlaces());
    }
}
