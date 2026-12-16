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
class BalanceSheetExport implements FromCollection, WithColumnWidths, WithStrictNullComparison, WithStyles
{
    use FormatsExportCells;

    protected array $balanceSheetData;

    protected Carbon $date;

    protected array $rowMetadata = [];

    public function __construct(array $balanceSheetData, Carbon $date)
    {
        $this->balanceSheetData = $balanceSheetData;
        $this->date = $date;
    }

    public function collection()
    {
        $rows = collect([
            [__('accounting::filament/clusters/reporting.common.as-of', [
                'report' => __('accounting::filament/clusters/reporting.pages.balance-sheet.navigation.title'),
                'date'   => $this->exportDate($this->date),
            ]), null],
            [null, null],
            [null, __('accounting::filament/clusters/reporting.common.balance')],
            [null, null],
        ]);

        $rowIndex = 5;

        foreach ($this->balanceSheetData['sections'] as $section) {
            $rows->push([$section['title'], '']);
            $this->rowMetadata[$rowIndex++] = 'section_header';

            foreach ($section['subsections'] as $subsection) {
                $hasAccounts = ! empty($subsection['accounts']);
                $showSubsection = $hasAccounts || ! isset($subsection['show_if_empty']) || $subsection['show_if_empty'];

                if ($showSubsection) {
                    $rows->push([$subsection['title'], '']);
                    $this->rowMetadata[$rowIndex++] = 'subsection_header';

                    if ($hasAccounts) {
                        collect($subsection['accounts'])->each(function ($account) use (&$rows, &$rowIndex) {
                            $accountName = ($account['code'] ? $account['code'].' - ' : '').$account['name'];
                            $rows->push([
                                $accountName,
                                $this->exportAmount($account['balance']),
                            ]);
                            $this->rowMetadata[$rowIndex++] = 'account_line';
                        });

                        $rows->push([
                            $subsection['total_label'],
                            $this->exportAmount($subsection['total']),
                        ]);
                        $this->rowMetadata[$rowIndex++] = 'subsection_total';
                    }
                }
            }

            $rows->push([
                $section['total_label'],
                $this->exportAmount($section['total']),
            ]);
            $this->rowMetadata[$rowIndex++] = 'section_total';

            $rows->push(['', '']);
            $rowIndex++;
        }

        $rows->push([
            $this->balanceSheetData['grand_total_label'],
            $this->exportAmount($this->balanceSheetData['grand_total']),
        ]);
        $this->rowMetadata[$rowIndex] = 'grand_total';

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
            'subsection_header' => [
                'font'      => ['size' => 12, 'color' => ['rgb' => '666666']],
                'alignment' => ['horizontal' => $this->exportStartAlignment()],
            ],
            'account_line' => [
                'font'      => ['size' => 12, 'color' => ['rgb' => '666666']],
                'alignment' => ['horizontal' => $this->exportStartAlignment()],
            ],
            'subsection_total' => [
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
        ];

        foreach ($this->rowMetadata as $rowNum => $type) {
            if ($type === 'grand_total') {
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

        $this->applyExportIndents($sheet, $this->rowMetadata, ['subsection_header' => 1, 'account_line' => 2, 'subsection_total' => 1]);

        return [];
    }
}
