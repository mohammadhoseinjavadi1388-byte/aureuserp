<?php

namespace Webkul\Accounting\Filament\Clusters\Reporting\Pages\Exports;

use Carbon\Carbon;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Webkul\Accounting\Filament\Clusters\Reporting\Pages\Concerns\FormatsExportCells;

/**
 * Amounts are written as numbers with the number format of the report currency, so Excel
 * can add them up. The strict null comparison keeps a zero balance as the number 0 instead
 * of an empty cell.
 */
class ProfitAndLossExport implements FromCollection, WithColumnWidths, WithStrictNullComparison, WithStyles
{
    use FormatsExportCells;

    protected array $profitLossData;

    protected Carbon $dateFrom;

    protected Carbon $dateTo;

    protected array $rowMetadata = [];

    public function __construct(array $profitLossData, Carbon $dateFrom, Carbon $dateTo)
    {
        $this->profitLossData = $profitLossData;
        $this->dateFrom = $dateFrom;
        $this->dateTo = $dateTo;
    }

    public function collection()
    {
        $rows = collect();

        $rows->push([__('accounting::filament/clusters/reporting.common.from-to', [
            'report' => __('accounting::filament/clusters/reporting.pages.profit-loss.navigation.title'),
            'from'   => $this->exportDate($this->dateFrom),
            'to'     => $this->exportDate($this->dateTo),
        ]), null]);
        $rows->push([null, null]);
        $rows->push([null, __('accounting::filament/clusters/reporting.common.balance')]);
        $rows->push([null, null]);

        $rowIndex = 5;

        foreach ($this->profitLossData['sections'] as $section) {
            $rows->push([
                $section['title'],
                '',
            ]);
            $this->rowMetadata[$rowIndex] = 'section_header';
            $rowIndex++;

            if (! empty($section['accounts'])) {
                foreach ($section['accounts'] as $account) {
                    $accountName = ($account['code'] ? $account['code'].' - ' : '').$account['name'];
                    $rows->push([
                        $accountName,
                        $this->exportAmount($account['balance']),
                    ]);
                    $this->rowMetadata[$rowIndex] = 'account_line';
                    $rowIndex++;
                }

                $rows->push([
                    $section['total_label'],
                    $this->exportAmount($section['total']),
                ]);
                $this->rowMetadata[$rowIndex] = 'section_total';
                $rowIndex++;
            } else {
                $rows->push([
                    $section['empty_message'],
                    '',
                ]);
                $this->rowMetadata[$rowIndex] = 'empty_message';
                $rowIndex++;
            }

            $rows->push(['', '']);
            $rowIndex++;
        }

        $rows->push([
            $this->profitLossData['is_profit']
                ? __('accounting::filament/clusters/reporting.common.net-profit')
                : __('accounting::filament/clusters/reporting.common.net-loss'),
            $this->exportAmount(abs($this->profitLossData['net_income'])),
        ]);
        $this->rowMetadata[$rowIndex] = 'net_income';

        return $rows;
    }

    public function columnWidths(): array
    {
        return [
            'A' => 50,
            'B' => 20,
        ];
    }

    public function styles(Worksheet $sheet)
    {
        $this->applyExportDirection($sheet);

        $lastRow = $sheet->getHighestRow();

        $sheet->getStyle('A1:B1')->applyFromArray([
            'font'      => ['bold' => true, 'size' => 14, 'color' => ['rgb' => '000000']],
            'alignment' => ['horizontal' => $this->exportStartAlignment()],
        ]);
        $sheet->mergeCells('A1:B1');

        $sheet->getStyle('B3')->applyFromArray([
            'font'      => ['bold' => true, 'size' => 12, 'color' => ['rgb' => '000000']],
            'alignment' => ['horizontal' => $this->exportStartAlignment()],
            'borders'   => [
                'bottom' => [
                    'borderStyle' => Border::BORDER_THICK,
                    'color'       => ['rgb' => '000000'],
                ],
            ],
        ]);

        $styleMap = [
            'section_header' => [
                'font'      => ['bold' => true, 'size' => 13, 'color' => ['rgb' => '666666']],
                'alignment' => ['horizontal' => $this->exportStartAlignment()],
                'borders'   => [
                    'bottom' => [
                        'borderStyle' => Border::BORDER_DOUBLE,
                        'color'       => ['rgb' => '000000'],
                    ],
                ],
            ],
            'account_line' => [
                'font'      => ['size' => 12, 'color' => ['rgb' => '666666']],
                'alignment' => ['horizontal' => $this->exportStartAlignment()],
            ],
            'section_total' => [
                'font'      => ['bold' => true, 'size' => 12, 'color' => ['rgb' => '666666']],
                'alignment' => ['horizontal' => $this->exportStartAlignment()],
                'borders'   => [
                    'bottom' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color'       => ['rgb' => '000000'],
                    ],
                ],
            ],
            'empty_message' => [
                'font'      => ['italic' => true, 'size' => 12, 'color' => ['rgb' => '999999']],
                'alignment' => ['horizontal' => $this->exportStartAlignment()],
            ],
        ];

        foreach ($this->rowMetadata as $rowNum => $type) {
            if ($type === 'net_income') {
                $sheet->getStyle("A{$rowNum}")->applyFromArray([
                    'font'      => ['bold' => true, 'size' => 13, 'color' => ['rgb' => '666666']],
                    'alignment' => ['horizontal' => $this->exportStartAlignment()],
                ]);
                $sheet->getStyle("B{$rowNum}")->applyFromArray([
                    'font'      => ['bold' => true, 'size' => 13, 'color' => ['rgb' => '666666']],
                    'alignment' => ['horizontal' => $this->exportEndAlignment()],
                ]);
                $sheet->getStyle("A{$rowNum}:B{$rowNum}")->applyFromArray([
                    'borders' => [
                        'bottom' => [
                            'borderStyle' => Border::BORDER_DOUBLE,
                            'color'       => ['rgb' => '000000'],
                        ],
                    ],
                ]);
            } elseif (isset($styleMap[$type])) {
                $sheet->getStyle("A{$rowNum}:B{$rowNum}")->applyFromArray($styleMap[$type]);
            }
        }

        $sheet->getStyle("B5:B{$lastRow}")->getNumberFormat()->setFormatCode($this->exportAmountFormat());
        $sheet->getStyle("B5:B{$lastRow}")->getAlignment()->setHorizontal($this->exportEndAlignment());

        $this->applyExportIndents($sheet, $this->rowMetadata, ['account_line' => 1, 'empty_message' => 1]);

        return [];
    }
}
