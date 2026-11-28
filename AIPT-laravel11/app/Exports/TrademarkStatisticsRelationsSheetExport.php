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
 * One client (or associate) x month table of a statistics sheet.
 */
class TrademarkStatisticsRelationsSheetExport implements FromArray, WithTitle, WithEvents, WithStrictNullComparison
{
    private const HEADER_ROW = 2;

    /**
     * @param array $context sheet_label, date_label, procedure_label, year, elapsed_months, generated_at
     * @param array<int, array> $rows TrademarkStatisticsService::relations() rows
     */
    public function __construct(
        private string $title,
        private string $partyLabel,
        private array $context,
        private array $rows,
        private int $total
    ) {
    }

    public function title(): string
    {
        return $this->title;
    }

    public function array(): array
    {
        $width = 17;
        $out = [array_pad([
            $this->context['sheet_label'] . ' ' . $this->context['year']
            . '   |   Dates: ' . $this->context['date_label']
            . '   |   Procedures: ' . $this->context['procedure_label']
            . '   |   Generated: ' . $this->context['generated_at']->format('d M Y H:i'),
        ], $width, null)];

        $out[] = array_merge(['#', $this->partyLabel], array_map(fn ($m) => substr($m, 0, 3), array_values(Layout::MONTHS)), ['Total', 'Trademarks', 'Share %']);

        $monthTotals = array_fill_keys(array_keys(Layout::MONTHS), 0);
        foreach ($this->rows as $i => $row) {
            $line = [$i + 1, $row['name']];
            foreach ($row['months'] as $m => $n) {
                $line[] = ($m > $this->context['elapsed_months'] && $n === 0) ? null : $n;
                $monthTotals[$m] += $n;
            }
            $out[] = array_merge($line, [$row['total'], $row['trademarks'], $row['share']]);
        }

        $totalLine = [null, 'Total'];
        foreach ($monthTotals as $m => $n) {
            $totalLine[] = ($m > $this->context['elapsed_months'] && $n === 0) ? null : $n;
        }
        $out[] = array_merge($totalLine, [$this->total, null, $this->total > 0 ? 100.0 : 0.0]);

        return $out;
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
        $last = Coordinate::stringFromColumnIndex(17);
        $first = self::HEADER_ROW + 1;
        $totalRow = $first + count($this->rows);

        $sheet->getParent()->getDefaultStyle()->getFont()->setName('Calibri')->setSize(10);
        $sheet->mergeCells("A1:{$last}1");
        $sheet->getStyle('A1')->applyFromArray($style::subtitle());
        $sheet->getRowDimension(1)->setRowHeight(22);

        $sheet->getStyle('A' . self::HEADER_ROW . ":{$last}" . self::HEADER_ROW)->applyFromArray($style::header());
        $sheet->getRowDimension(self::HEADER_ROW)->setRowHeight(24);

        for ($r = $first; $r < $totalRow; $r++) {
            $sheet->getStyle("A{$r}:{$last}{$r}")->applyFromArray($style::body(($r - $first) % 2 === 1));
        }
        if ($totalRow > $first) {
            $sheet->getStyle("A{$first}:A" . ($totalRow - 1))->getFont()->getColor()->setRGB($style::MUTED);
            $sheet->getStyle("B{$first}:B" . ($totalRow - 1))->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => $style::NAVY]],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'indent' => 1],
            ]);
            $sheet->getStyle("O{$first}:O" . ($totalRow - 1))->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => $style::NAVY]],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $style::SKY]],
            ]);
        }

        $sheet->getStyle("A{$totalRow}:{$last}{$totalRow}")->applyFromArray($style::total());
        $sheet->getStyle("O{$totalRow}")->applyFromArray($style::grand());
        $sheet->getStyle('A' . self::HEADER_ROW . ":{$last}{$totalRow}")->applyFromArray([
            'borders' => ['outline' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => $style::NAVY]]],
        ]);
        $sheet->getStyle("C{$first}:P{$totalRow}")->getNumberFormat()->setFormatCode($style::COUNT);
        $sheet->getStyle("Q{$first}:Q{$totalRow}")->getNumberFormat()->setFormatCode($style::PERCENT);

        $sheet->getColumnDimension('A')->setWidth(6);
        $sheet->getColumnDimension('B')->setWidth(44);
        foreach (range(3, 14) as $i) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($i))->setWidth(7.5);
        }
        foreach (['O', 'P', 'Q'] as $col) {
            $sheet->getColumnDimension($col)->setWidth(11);
        }

        $sheet->setShowGridlines(false);
        $sheet->getTabColor()->setRGB($style::NAVY);
        $sheet->freezePane('C' . $first);
        $sheet->setAutoFilter('A' . self::HEADER_ROW . ':' . $last . ($totalRow - 1));
        $sheet->getPageSetup()
            ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
            ->setPaperSize(PageSetup::PAPERSIZE_A4)
            ->setFitToWidth(1)
            ->setFitToHeight(0)
            ->setRowsToRepeatAtTopByStartAndEnd(self::HEADER_ROW, self::HEADER_ROW);
        $sheet->getHeaderFooter()->setOddFooter('&L&8' . $this->title . '&R&8Page &P of &N');
    }
}
