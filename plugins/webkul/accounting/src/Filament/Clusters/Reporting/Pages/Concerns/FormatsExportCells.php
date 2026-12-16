<?php

namespace Webkul\Accounting\Filament\Clusters\Reporting\Pages\Concerns;

use App\Support\JalaliDate;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Webkul\Accounting\Support\CompanyRateMap;
use Webkul\Support\SupportServiceProvider;

/**
 * Dates, amounts and direction in the Excel exports of the reports, written the way the
 * report pages and their PDFs write them: one date shape for every report (Jalali in
 * Persian), amounts as numbers with the decimal places of the report currency (none for
 * the rial), and a right-to-left sheet for a right-to-left language.
 */
trait FormatsExportCells
{
    protected ?int $exportDecimalPlaces = null;

    /**
     * A date in the calendar the user reads, in the one shape every export uses: «22 آذر 1405»
     * in Persian, «Dec 22, 2026» in English, with the month named in the language of the user.
     */
    protected function exportDate(CarbonInterface|string|null $date): string
    {
        if (blank($date)) {
            return '';
        }

        $date = $date instanceof CarbonInterface ? $date : Carbon::parse($date);

        return JalaliDate::isActive()
            ? JalaliDate::format($date, 'M d, Y')
            : $date->translatedFormat('M d, Y');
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
     * An amount written as a number, rounded to the decimal places of the report currency, so
     * Excel can add it up. The cell shows it through exportAmountFormat().
     */
    protected function exportAmount(float|int|string|null $amount): float
    {
        return round((float) $amount, $this->exportDecimalPlaces());
    }

    /**
     * Whether the sheet reads from right to left, as it does in Persian and Arabic.
     */
    protected function isRightToLeftExport(): bool
    {
        return SupportServiceProvider::isRtl();
    }

    /**
     * Turn the sheet to the reading direction of the language, so the first column is on the
     * right in Persian and Arabic.
     */
    protected function applyExportDirection(Worksheet $sheet): void
    {
        $sheet->setRightToLeft($this->isRightToLeftExport());
    }

    /**
     * The alignment of the side a line starts on: left in a left-to-right sheet, right in a
     * right-to-left one. Excel keeps «left» on the left even in a right-to-left sheet.
     */
    protected function exportStartAlignment(): string
    {
        return $this->isRightToLeftExport() ? Alignment::HORIZONTAL_RIGHT : Alignment::HORIZONTAL_LEFT;
    }

    /**
     * The alignment of the side a line ends on, where amounts line up.
     */
    protected function exportEndAlignment(): string
    {
        return $this->isRightToLeftExport() ? Alignment::HORIZONTAL_LEFT : Alignment::HORIZONTAL_RIGHT;
    }

    /**
     * Indent the label cell of nested rows with Excel's own indent, so a label never carries
     * leading spaces into a copy, a filter or a lookup.
     *
     * @param  array<int, string>  $rowMetadata  row number => row type
     * @param  array<string, int>  $indentLevels  row type => indent level
     */
    protected function applyExportIndents(Worksheet $sheet, array $rowMetadata, array $indentLevels): void
    {
        foreach ($rowMetadata as $rowNumber => $rowType) {
            if (! isset($indentLevels[$rowType])) {
                continue;
            }

            $sheet->getStyle("A{$rowNumber}")
                ->getAlignment()
                ->setHorizontal($this->exportStartAlignment())
                ->setIndent($indentLevels[$rowType]);
        }
    }
}
