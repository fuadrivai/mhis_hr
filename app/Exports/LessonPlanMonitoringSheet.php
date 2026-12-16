<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

class LessonPlanMonitoringSheet implements FromArray, WithTitle, WithColumnFormatting, WithEvents, WithStrictNullComparison
{
    private string $sheetTitle;
    private string $bannerTitle;
    private array $meta;
    private array $headings;
    private array $dataRows;
    private array $totalRow;
    private array $styleConfig;

    public function __construct(
        string $sheetTitle,
        string $bannerTitle,
        array $meta,
        array $headings,
        array $dataRows,
        array $totalRow = [],
        array $styleConfig = []
    ) {
        $this->sheetTitle = mb_substr($sheetTitle, 0, 31);
        $this->bannerTitle = $bannerTitle;
        $this->meta = $meta;
        $this->headings = $headings;
        $this->dataRows = $dataRows;
        $this->totalRow = $totalRow;
        $this->styleConfig = $styleConfig;
    }

    public function title(): string
    {
        return $this->sheetTitle;
    }

    public function array(): array
    {
        $rows = [
            [$this->bannerTitle],
            ['Target', $this->meta['target_title'], '', '', '', '', '', '', 'Deadline', $this->meta['deadline']],
            ['Categories', $this->meta['categories'], '', '', '', '', '', '', 'Months', $this->meta['months']],
            ['Exported At', $this->meta['exported_at'], '', '', '', '', '', '', 'Exported By', $this->meta['exported_by']],
            [''],
            $this->headings,
        ];

        foreach ($this->dataRows as $row) {
            $rows[] = $row;
        }

        if (!empty($this->totalRow)) {
            $rows[] = [''];
            $rows[] = $this->totalRow;
        }

        return $rows;
    }

    public function columnFormats(): array
    {
        $formats = [];
        foreach ($this->styleConfig['percent_cols'] ?? [] as $col) {
            $formats[$col] = NumberFormat::FORMAT_PERCENTAGE;
        }
        return $formats;
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $colCount = count($this->headings);
                $lastCol = Coordinate::stringFromColumnIndex($colCount);
                $headerRow = 6;
                $firstDataRow = 7;
                $dataCount = count($this->dataRows);
                $lastDataRow = $dataCount > 0 ? $headerRow + $dataCount : $headerRow;

                // Apply explicit readable column widths instead of unbounded AutoSize
                foreach ($this->styleConfig['col_widths'] ?? [] as $colLetter => $width) {
                    $sheet->getColumnDimension($colLetter)->setWidth($width);
                }

                // Banner row
                $sheet->mergeCells("A1:{$lastCol}1");
                $sheet->getRowDimension(1)->setRowHeight(28);
                $sheet->getStyle("A1:{$lastCol}1")->applyFromArray([
                    'font' => ['bold' => true, 'size' => 13, 'color' => ['rgb' => 'FFFFFF']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0F766E']],
                    'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'horizontal' => Alignment::HORIZONTAL_LEFT],
                ]);

                // Merge metadata value regions so long text (e.g. many categories) wraps cleanly without stretching Col B
                foreach ([2, 3, 4] as $metaRow) {
                    $sheet->mergeCells("B{$metaRow}:H{$metaRow}");
                    $sheet->mergeCells("J{$metaRow}:{$lastCol}{$metaRow}");
                }
                $sheet->getStyle("A2:{$lastCol}4")->applyFromArray([
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F8FAFC']],
                    'font' => ['size' => 10, 'color' => ['rgb' => '1E293B']],
                    'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'horizontal' => Alignment::HORIZONTAL_LEFT, 'wrapText' => true],
                    'borders' => [
                        'outline' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']],
                    ],
                ]);
                $sheet->getStyle('A2:A4')->getFont()->setBold(true);
                $sheet->getStyle('I2:I4')->getFont()->setBold(true);
                $sheet->getRowDimension(2)->setRowHeight(20);
                $catLines = max(1, (int) ceil(mb_strlen((string) ($this->meta['categories'] ?? '')) / 95));
                $sheet->getRowDimension(3)->setRowHeight(max(20, $catLines * 15 + 6));
                $sheet->getRowDimension(4)->setRowHeight(20);

                // Table header row (row 6) with wrap text for multi-word headers
                $sheet->getRowDimension($headerRow)->setRowHeight(30);
                $sheet->getStyle("A{$headerRow}:{$lastCol}{$headerRow}")->applyFromArray([
                    'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => 'FFFFFF']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '115E59']],
                    'alignment' => [
                        'vertical' => Alignment::VERTICAL_CENTER,
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                        'wrapText' => true,
                    ],
                    'borders' => [
                        'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '0F766E']],
                    ],
                ]);

                // Enable Excel AutoFilter across header + data rows (keeps total row outside sort range)
                $sheet->setAutoFilter("A{$headerRow}:{$lastCol}{$lastDataRow}");

                // Freeze header rows and No + Teacher Name columns
                $sheet->freezePane("C{$firstDataRow}");

                if ($dataCount > 0) {
                    $sheet->getStyle("A{$firstDataRow}:{$lastCol}{$lastDataRow}")->applyFromArray([
                        'font' => ['size' => 10, 'color' => ['rgb' => '1E293B']],
                        'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                        'borders' => [
                            'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'E2E8F0']],
                        ],
                    ]);

                    foreach ($this->styleConfig['center_cols'] ?? [] as $col) {
                        $sheet->getStyle("{$col}{$firstDataRow}:{$col}{$lastDataRow}")
                            ->getAlignment()
                            ->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    }

                    foreach ($this->styleConfig['wrap_cols'] ?? [] as $col) {
                        $sheet->getStyle("{$col}{$firstDataRow}:{$col}{$lastDataRow}")
                            ->getAlignment()
                            ->setWrapText(true);
                    }

                    // Zebra striping + semantic cell highlights + auto row height for wrapped cells
                    for ($idx = 0; $idx < $dataCount; $idx++) {
                        $rowNum = $firstDataRow + $idx;
                        $rowValues = $this->dataRows[$idx];
                        $sheet->getRowDimension($rowNum)->setRowHeight(-1);

                        if ($idx % 2 === 1) {
                            $sheet->getStyle("A{$rowNum}:{$lastCol}{$rowNum}")
                                ->getFill()
                                ->setFillType(Fill::FILL_SOLID)
                                ->getStartColor()
                                ->setRGB('F8FAFC');
                        }

                        foreach ($this->styleConfig['count_highlight_cols'] ?? [] as $colLetter => $tone) {
                            $colIdx = Coordinate::columnIndexFromString($colLetter) - 1;
                            $val = (int) ($rowValues[$colIdx] ?? 0);
                            if ($val > 0) {
                                $this->applyBadgeStyle($sheet, "{$colLetter}{$rowNum}", $tone);
                            }
                        }

                        $statusCol = $this->styleConfig['status_text_col'] ?? null;
                        if ($statusCol) {
                            $colIdx = Coordinate::columnIndexFromString($statusCol) - 1;
                            $statusVal = (string) ($rowValues[$colIdx] ?? '');
                            $tone = $this->resolveTextTone($statusVal);
                            if ($tone) {
                                $this->applyBadgeStyle($sheet, "{$statusCol}{$rowNum}", $tone);
                            }
                        }
                    }
                }

                // Style bottom TOTAL row if present (placed 1 blank row after AutoFilter data)
                if (!empty($this->totalRow)) {
                    $totalRowNum = $lastDataRow + 2;
                    $sheet->getRowDimension($totalRowNum)->setRowHeight(24);
                    $sheet->getStyle("A{$totalRowNum}:{$lastCol}{$totalRowNum}")->applyFromArray([
                        'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => '0F172A']],
                        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E2E8F0']],
                        'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                        'borders' => [
                            'top' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => '64748B']],
                            'bottom' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => '64748B']],
                            'left' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']],
                            'right' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']],
                        ],
                    ]);
                    foreach ($this->styleConfig['center_cols'] ?? [] as $col) {
                        $sheet->getStyle("{$col}{$totalRowNum}")
                            ->getAlignment()
                            ->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    }
                }
            },
        ];
    }

    private function applyBadgeStyle($sheet, string $cellCoordinate, string $tone): void
    {
        $palettes = [
            'green' => ['bg' => 'DCFCE7', 'fg' => '166534'],
            'red' => ['bg' => 'FEE2E2', 'fg' => '991B1B'],
            'amber' => ['bg' => 'FEF3C7', 'fg' => '92400E'],
            'blue' => ['bg' => 'DBEAFE', 'fg' => '1E40AF'],
            'muted' => ['bg' => 'F1F5F9', 'fg' => '475569'],
        ];
        if (!isset($palettes[$tone])) {
            return;
        }
        $sheet->getStyle($cellCoordinate)->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => $palettes[$tone]['fg']]],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $palettes[$tone]['bg']]],
        ]);
    }

    private function resolveTextTone(string $text): ?string
    {
        if (in_array($text, ['100% On Time', 'On Time'], true)) {
            return 'green';
        }
        if (in_array($text, ['Late', 'Incomplete (Has Late)'], true)) {
            return 'red';
        }
        if (in_array($text, ['Completed (With Late)', 'Incomplete (On Track)'], true)) {
            return 'amber';
        }
        if (in_array($text, ['Not Submitted', 'Not Started'], true)) {
            return 'muted';
        }
        return null;
    }
}
