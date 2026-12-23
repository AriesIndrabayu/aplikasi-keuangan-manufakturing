<?php

declare(strict_types=1);

namespace App\Exports\FinancialReports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class FinancialReportExcelExport implements
    FromArray,
    WithHeadings,
    WithStyles,
    WithColumnFormatting,
    ShouldAutoSize
{
    public function __construct(
        private readonly array $headings,
        private readonly array $rows,
        private readonly array $numericColumns = [],
    ) {
    }

    public function headings(): array
    {
        return $this->headings;
    }

    public function array(): array
    {
        return $this->rows;
    }

    public function columnFormats(): array
    {
        $formats = [];

        foreach ($this->numericColumns as $column) {
            $formats[$column] = '#,##0.00;[Red]-#,##0.00';
        }

        return $formats;
    }

    public function styles(Worksheet $sheet): array
    {
        $sheet->getStyle('1:1')->applyFromArray([
            'font' => [
                'bold' => true,
                'color' => ['rgb' => 'FFFFFF'],
            ],
            'fill' => [
                'fillType' => 'solid',
                'startColor' => ['rgb' => '1F4E78'],
            ],
            'alignment' => [
                'horizontal' => 'center',
                'vertical' => 'center',
            ],
        ]);

        $sheet->freezePane('A2');
        $sheet->setAutoFilter(
            $sheet->calculateWorksheetDimension()
        );

        return [];
    }
}
