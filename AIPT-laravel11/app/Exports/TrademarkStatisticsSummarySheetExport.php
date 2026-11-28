<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithCharts;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Chart\Chart;
use PhpOffice\PhpSpreadsheet\Chart\DataSeries;
use PhpOffice\PhpSpreadsheet\Chart\DataSeriesValues;
use PhpOffice\PhpSpreadsheet\Chart\Legend;
use PhpOffice\PhpSpreadsheet\Chart\PlotArea;
use PhpOffice\PhpSpreadsheet\Chart\Title;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * The "Stats" sheet that follows a statistics table sheet: key figures, monthly and quarterly
 * comparison with the previous year, regions, top countries, procedures, top clients and
 * top associates, with native Excel charts beside the tables.
 */
class TrademarkStatisticsSummarySheetExport implements FromArray, WithTitle, WithEvents, WithCharts, WithStrictNullComparison
{
    private const WIDTH = 6;
    private const CHART_ROWS = 18;
    private const CHART_FROM = 'H';
    private const CHART_TO = 'Q';

    private array $rows = [];

    /** @var array<int, array{title: int, header: ?int, from: int, to: int, columns: int, kind: string}> row numbers are 1-based */
    private array $sections = [];

    /** @var array<int, array{name: string, title: string, section: int, series: array<int, string>, direction: string}> */
    private array $chartSpecs = [];

    public function __construct(private array $report, private array $summary)
    {
        $this->layout();
    }

    public function title(): string
    {
        return self::titleFor($this->report);
    }

    public static function titleFor(array $report): string
    {
        return mb_substr($report['sheet_label'] . ' Stats', 0, 31);
    }

    public function array(): array
    {
        return $this->rows;
    }

    private function layout(): void
    {
        $s = $this->summary;
        $year = (string) $s['year'];
        $previous = (string) $s['previous_year'];

        $this->add([
            'Dates: ' . $this->report['date_label']
            . '   |   Procedures: ' . ($this->report['procedure_label'] ?? $this->report['group_label'])
            . '   |   Generated: ' . $this->report['generated_at']->format('d M Y H:i'),
        ]);
        $this->add([]);

        $this->section('Key figures', ['Figure', 'Value', 'Details'], array_map(
            fn ($f) => [$f['label'], $f['value'], $f['note']],
            $s['figures']
        ), 'figures');

        $change = fn (?int $a, ?int $b) => $a === null || $b === null ? null : $a - $b;
        $monthly = $this->section(
            'By month',
            ['Month', $year, $previous, 'Change'],
            array_map(fn ($m) => [$m['label'], $m['current'], $m['previous'], $change($m['current'], $m['previous'])], $s['monthly'])
        );
        $this->chart('monthly', "By month: {$year} vs {$previous}", $monthly, ['B', 'C'], DataSeries::DIRECTION_COL);

        $this->section(
            'By quarter',
            ['Quarter', $year, $previous, 'Change'],
            array_map(fn ($q) => [$q['label'], $q['current'], $q['previous'], $change($q['current'], $q['previous'])], $s['quarters'])
        );

        if ($s['regions'] !== []) {
            $this->section('By region', ['Region', 'Total', 'Share %'], array_map(fn ($r) => [$r['label'], $r['total'], $r['share']], $s['regions']), 'share');
        }

        if ($s['countries'] !== []) {
            $countries = $this->section(
                'Top countries',
                ['Country', $year, $previous, 'Share %'],
                array_map(fn ($c) => [$c['label'], $c['total'], $c['previous'], $c['share']], $s['countries'])
            );
            $this->chart('countries', 'Top countries', $countries, ['B'], DataSeries::DIRECTION_BAR);
        }

        if ($s['procedures'] !== []) {
            $this->section('By procedure', ['Procedure', 'Total', 'Share %'], array_map(fn ($p) => [$p['label'], $p['total'], $p['share']], $s['procedures']), 'share');
        }

        foreach (['clients' => ['Top clients', 'Client', 'client_count'], 'associates' => ['Top associates', 'Associate', 'associate_count']] as $key => [$title, $label, $countKey]) {
            if ($s[$key] === []) {
                continue;
            }
            $section = $this->section(
                $title . ' (' . count($s[$key]) . ' of ' . number_format($s[$countKey]) . ')',
                [$label, 'Records', 'Trademarks', 'Countries', 'Share %'],
                array_map(fn ($r) => [$r['label'], $r['total'], $r['trademarks'], $r['countries'], $r['share']], $s[$key]),
                'party'
            );
            $this->chart($key, $title, $section, ['B'], DataSeries::DIRECTION_BAR);
        }

        if ($s['insights'] !== []) {
            $this->add(['Insights']);
            $titleRow = count($this->rows);
            foreach ($s['insights'] as $text) {
                $this->add(['• ' . $text]);
            }
            $this->sections[] = ['title' => $titleRow, 'header' => null, 'from' => $titleRow + 1, 'to' => count($this->rows), 'columns' => self::WIDTH, 'kind' => 'text'];
        }
    }

    /**
     * @return int index of the section in $this->sections
     */
    private function section(string $title, array $header, array $rows, string $kind = 'numbers'): int
    {
        $this->add([$title]);
        $titleRow = count($this->rows);
        $this->add($header);
        foreach ($rows as $row) {
            $this->add($row);
        }
        $this->sections[] = [
            'title' => $titleRow,
            'header' => $titleRow + 1,
            'from' => $titleRow + 2,
            'to' => count($this->rows),
            'columns' => count($header),
            'kind' => $kind,
        ];
        $this->add([]);

        return array_key_last($this->sections);
    }

    /**
     * A chart beside a section; blank rows are added so the next section starts below it.
     *
     * @param array<int, string> $series value columns
     */
    private function chart(string $name, string $title, int $section, array $series, string $direction): void
    {
        $this->chartSpecs[] = ['name' => $name, 'title' => $title, 'section' => $section, 'series' => $series, 'direction' => $direction];
        while (count($this->rows) < $this->sections[$section]['title'] + self::CHART_ROWS) {
            $this->add([]);
        }
    }

    private function add(array $row): void
    {
        $this->rows[] = array_pad($row, self::WIDTH, null);
    }

    public function charts(): array
    {
        $sheet = "'" . str_replace("'", "''", $this->title()) . "'";
        $colors = ['2E75B6', 'A5A5A5'];
        $charts = [];

        foreach ($this->chartSpecs as $spec) {
            $section = $this->sections[$spec['section']];
            $count = $section['to'] - $section['from'] + 1;
            $from = $section['from'];
            $to = $section['to'];
            $categories = [new DataSeriesValues(DataSeriesValues::DATASERIES_TYPE_STRING, "{$sheet}!\$A\${$from}:\$A\${$to}", null, $count)];

            $labels = [];
            $values = [];
            foreach ($spec['series'] as $i => $column) {
                $labels[] = new DataSeriesValues(DataSeriesValues::DATASERIES_TYPE_STRING, "{$sheet}!\${$column}\${$section['header']}", null, 1);
                $values[] = new DataSeriesValues(DataSeriesValues::DATASERIES_TYPE_NUMBER, "{$sheet}!\${$column}\${$from}:\${$column}\${$to}", null, $count, [], null, $colors[$i] ?? null);
            }

            $series = new DataSeries(
                DataSeries::TYPE_BARCHART,
                DataSeries::GROUPING_CLUSTERED,
                range(0, count($values) - 1),
                $labels,
                $categories,
                $values
            );
            $series->setPlotDirection($spec['direction']);

            $chart = new Chart(
                'tm_' . $spec['name'],
                new Title($spec['title']),
                count($values) > 1 ? new Legend(Legend::POSITION_BOTTOM, null, false) : null,
                new PlotArea(null, [$series]),
                true,
                DataSeries::EMPTY_AS_GAP
            );
            $chart->setTopLeftPosition(self::CHART_FROM . $section['title']);
            $chart->setBottomRightPosition(self::CHART_TO . ($section['title'] + self::CHART_ROWS - 1));
            $charts[] = $chart;
        }

        return $charts;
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
        $last = chr(ord('A') + self::WIDTH - 1);

        $sheet->getParent()->getDefaultStyle()->getFont()->setName('Calibri')->setSize(10);
        $sheet->mergeCells("A1:{$last}1");
        $sheet->getStyle('A1')->applyFromArray($style::subtitle());
        $sheet->getRowDimension(1)->setRowHeight(20);

        foreach ($this->sections as $section) {
            $lastCol = chr(ord('A') + $section['columns'] - 1);
            $sheet->mergeCells("A{$section['title']}:{$last}{$section['title']}");
            $sheet->getStyle("A{$section['title']}:{$last}{$section['title']}")->applyFromArray($style::sectionTitle());
            $sheet->getRowDimension($section['title'])->setRowHeight(22);

            if ($section['kind'] === 'text') {
                for ($r = $section['from']; $r <= $section['to']; $r++) {
                    $sheet->mergeCells("A{$r}:{$last}{$r}");
                    $sheet->getStyle("A{$r}")->applyFromArray([
                        'font' => ['color' => ['rgb' => $style::TEXT]],
                        'alignment' => ['wrapText' => true, 'vertical' => Alignment::VERTICAL_TOP],
                    ]);
                    $sheet->getRowDimension($r)->setRowHeight(30);
                }
                continue;
            }

            $sheet->getStyle("A{$section['header']}:{$lastCol}{$section['header']}")->applyFromArray($style::header());
            $sheet->getStyle("A{$section['header']}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
            $sheet->getRowDimension($section['header'])->setRowHeight(20);

            for ($r = $section['from']; $r <= $section['to']; $r++) {
                $sheet->getStyle("A{$r}:{$lastCol}{$r}")->applyFromArray($style::body(($r - $section['from']) % 2 === 1));
                $sheet->getRowDimension($r)->setRowHeight(18);
            }
            $sheet->getStyle("A{$section['from']}:A{$section['to']}")->applyFromArray([
                'font' => ['bold' => true],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'indent' => 1],
            ]);
            $sheet->getStyle("A{$section['header']}:{$lastCol}{$section['to']}")->applyFromArray([
                'borders' => ['outline' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => $style::NAVY]]],
            ]);

            if ($section['kind'] === 'figures') {
                $sheet->getStyle("B{$section['from']}:B{$section['to']}")->applyFromArray([
                    'font' => ['bold' => true, 'size' => 12, 'color' => ['rgb' => $style::BLUE]],
                ]);
                for ($r = $section['header']; $r <= $section['to']; $r++) {
                    $sheet->mergeCells("C{$r}:{$last}{$r}");
                }
                $sheet->getStyle("C{$section['header']}:{$last}{$section['to']}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT)->setIndent(1);
                $sheet->getStyle("C{$section['from']}:C{$section['to']}")->getFont()->setItalic(true)->getColor()->setRGB($style::MUTED);
                $sheet->getStyle("A{$section['header']}:{$last}{$section['to']}")->applyFromArray([
                    'borders' => ['outline' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => $style::NAVY]]],
                ]);
                continue;
            }

            $sheet->getStyle("B{$section['from']}:{$lastCol}{$section['to']}")->getNumberFormat()->setFormatCode($style::NUMBER);
            $formats = ['Share %' => $style::PERCENT, 'Change' => $style::CHANGE];
            foreach ($this->rows[$section['header'] - 1] as $i => $heading) {
                if (isset($formats[$heading])) {
                    $col = chr(ord('A') + $i);
                    $sheet->getStyle("{$col}{$section['from']}:{$col}{$section['to']}")->getNumberFormat()->setFormatCode($formats[$heading]);
                }
            }
        }

        $sheet->getColumnDimension('A')->setWidth(34);
        foreach (['B', 'C', 'D', 'E', 'F'] as $col) {
            $sheet->getColumnDimension($col)->setWidth(13);
        }
        $sheet->getColumnDimension('G')->setWidth(3);
        $sheet->setShowGridlines(false);
        $sheet->getTabColor()->setRGB($style::GOLD);
        $sheet->getPageSetup()
            ->setOrientation(PageSetup::ORIENTATION_PORTRAIT)
            ->setPaperSize(PageSetup::PAPERSIZE_A4)
            ->setFitToWidth(1)
            ->setFitToHeight(0);
        $sheet->getHeaderFooter()->setOddFooter('&L&8' . $this->title() . '&R&8Page &P of &N');
    }
}
