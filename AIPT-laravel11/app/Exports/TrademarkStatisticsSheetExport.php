<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use Modules\TradeMarks\Support\TrademarkStatisticsLayout as Layout;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * One month x country sheet. Totals are written as values so every viewer shows the same figures.
 */
class TrademarkStatisticsSheetExport implements FromArray, WithTitle, WithEvents, WithStrictNullComparison
{
    private array $report;

    private int $columnCount;

    private bool $hasGroupRow;

    private int $headerRow;

    private ?array $columns = null;

    public function __construct(array $report)
    {
        $this->report = $report;
        $this->columnCount = 0;
        foreach ($report['groups'] as $group) {
            $this->columnCount += count($group['columns']);
        }
        $this->hasGroupRow = count($report['groups']) > 1;
        $this->headerRow = $this->hasGroupRow ? 3 : 2;
    }

    public function title(): string
    {
        return mb_substr($this->report['sheet_label'], 0, 31);
    }

    public function array(): array
    {
        $report = $this->report;
        $width = $this->columnCount + 2;
        $rows = [];

        $rows[] = $this->pad([$this->subtitle()], $width);

        if ($this->hasGroupRow) {
            $groupRow = ['Countries'];
            foreach ($report['groups'] as $group) {
                foreach ($group['columns'] as $i => $column) {
                    $groupRow[] = $i === 0 ? $group['label'] : null;
                }
            }
            $groupRow[] = 'Total';
            $rows[] = $groupRow;
        }

        $header = ['Month'];
        foreach ($this->columns() as $column) {
            $header[] = $column['label'];
        }
        $header[] = $this->hasGroupRow ? null : 'Total';
        $rows[] = $header;

        foreach (Layout::MONTHS as $m => $monthName) {
            $isFuture = $m > $report['elapsed_months'];
            $row = [$monthName];
            foreach ($this->columns() as $column) {
                $n = $column['months'][$m];
                $row[] = ($isFuture && $n === 0) ? null : $n;
            }
            $row[] = $report['row_totals'][$m];
            $rows[] = $row;
        }

        $totalRow = ['Total'];
        foreach ($this->columns() as $column) {
            $totalRow[] = $column['total'];
        }
        $totalRow[] = $report['grand_total'];
        $rows[] = $totalRow;

        $rows[] = $this->pad([], $width);
        $rows[] = $this->pad(['Definition: ' . $report['date_description']], $width);
        $rows[] = $this->pad(['Counting unit: one trademark per country per class. Included: approved and pending trademarks; deleted and rejected trademarks are excluded.'], $width);
        foreach ($report['notices'] as $notice) {
            $rows[] = $this->pad(['Note: ' . $notice['text']], $width);
        }

        return $rows;
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $this->style($event->sheet->getDelegate());
            },
        ];
    }

    private function style(Worksheet $sheet): void
    {
        $style = TrademarkStatisticsStyle::class;
        $lastCol = Coordinate::stringFromColumnIndex($this->columnCount + 2);
        $totalCol = $lastCol;
        $headerRow = $this->headerRow;
        $firstMonthRow = $headerRow + 1;
        $lastMonthRow = $headerRow + 12;
        $totalRow = $lastMonthRow + 1;
        $tableTop = $this->hasGroupRow ? 2 : $headerRow;

        $sheet->getParent()->getDefaultStyle()->getFont()->setName('Calibri')->setSize(10);
        $sheet->mergeCells("A1:{$lastCol}1");
        $sheet->getStyle('A1')->applyFromArray($style::subtitle());
        $sheet->getRowDimension(1)->setRowHeight(22);

        if ($this->hasGroupRow) {
            $col = 2;
            foreach ($this->report['groups'] as $i => $group) {
                $count = count($group['columns']);
                if ($count > 0) {
                    $from = Coordinate::stringFromColumnIndex($col);
                    $to = Coordinate::stringFromColumnIndex($col + $count - 1);
                    if ($count > 1) {
                        $sheet->mergeCells("{$from}2:{$to}2");
                    }
                    $sheet->getStyle("{$from}2:{$to}2")->applyFromArray([
                        'font' => ['bold' => true, 'size' => 11, 'color' => ['rgb' => 'FFFFFF']],
                        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $i % 2 === 0 ? $style::BLUE : '4A8BC9']],
                    ]);
                }
                $col += $count;
            }
            $sheet->mergeCells("{$totalCol}2:{$totalCol}3");
            $sheet->getStyle('A2')->applyFromArray($style::header());
        }

        $sheet->getStyle("A{$headerRow}:{$lastCol}{$headerRow}")->applyFromArray($style::header());
        $sheet->getStyle("{$totalCol}{$tableTop}:{$totalCol}{$headerRow}")->applyFromArray($style::header());

        for ($r = $firstMonthRow; $r <= $lastMonthRow; $r++) {
            $sheet->getStyle("A{$r}:{$lastCol}{$r}")->applyFromArray($style::body(($r - $firstMonthRow) % 2 === 1));
        }
        $sheet->getStyle("A{$firstMonthRow}:A{$lastMonthRow}")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => $style::NAVY]],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $style::SKY]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'indent' => 1],
        ]);
        $sheet->getStyle("{$totalCol}{$firstMonthRow}:{$totalCol}{$lastMonthRow}")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => $style::NAVY]],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $style::SKY]],
            'borders' => ['left' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => $style::NAVY]]],
        ]);

        $sheet->getStyle("A{$totalRow}:{$lastCol}{$totalRow}")->applyFromArray($style::total());
        $sheet->getStyle("A{$totalRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT)->setIndent(1);
        $sheet->getStyle("{$lastCol}{$totalRow}")->applyFromArray($style::grand());

        $sheet->getStyle("A{$tableTop}:{$lastCol}{$totalRow}")->applyFromArray([
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['outline' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => $style::NAVY]]],
        ]);
        $sheet->getStyle("B{$firstMonthRow}:{$lastCol}{$totalRow}")->getNumberFormat()->setFormatCode($style::COUNT);

        $sheet->getColumnDimension('A')->setWidth(15);
        for ($i = 2; $i <= $this->columnCount + 1; $i++) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($i))->setWidth(8.5);
        }
        $sheet->getColumnDimension($totalCol)->setWidth(11);
        for ($r = $tableTop; $r <= $totalRow; $r++) {
            $sheet->getRowDimension($r)->setRowHeight(21);
        }
        $sheet->getRowDimension($headerRow)->setRowHeight(30);

        $notesFrom = $totalRow + 2;
        $notesTo = $sheet->getHighestRow();
        for ($r = $notesFrom; $r <= $notesTo; $r++) {
            $sheet->getStyle("A{$r}")->applyFromArray([
                'font' => ['italic' => true, 'size' => 9, 'color' => ['rgb' => $style::MUTED]],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'wrapText' => false],
            ]);
        }

        $sheet->setShowGridlines(false);
        $sheet->getTabColor()->setRGB($style::NAVY);
        $sheet->freezePane('B' . $firstMonthRow);
        $sheet->getPageSetup()
            ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
            ->setPaperSize(PageSetup::PAPERSIZE_A3)
            ->setHorizontalCentered(true)
            ->setFitToWidth(1)
            ->setFitToHeight(0)
            ->setRowsToRepeatAtTopByStartAndEnd($tableTop, $headerRow);
        $sheet->getHeaderFooter()->setOddFooter('&L&8' . $this->title() . '&R&8Page &P of &N');
        $sheet->getSheetView()->setZoomScale($this->columnCount > 40 ? 75 : 95);
    }

    private function subtitle(): string
    {
        $parts = [
            'Dates: ' . $this->report['date_label'],
            'Procedures: ' . ($this->report['procedure_label'] ?? $this->report['group_label']),
            'Generated: ' . $this->report['generated_at']->format('d M Y H:i'),
        ];

        return implode('   |   ', $parts);
    }

    /**
     * @return array<int, array>
     */
    private function columns(): array
    {
        if ($this->columns !== null) {
            return $this->columns;
        }

        $this->columns = [];
        foreach ($this->report['groups'] as $group) {
            foreach ($group['columns'] as $column) {
                $this->columns[] = $column;
            }
        }

        return $this->columns;
    }

    private function pad(array $row, int $width): array
    {
        return array_pad($row, $width, null);
    }
}
