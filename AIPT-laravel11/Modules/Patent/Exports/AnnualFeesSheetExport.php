<?php

namespace Modules\Patent\Exports;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Modules\Patent\Services\AnnualFeeManagementService as PatentAnnualFeeService;

/**
 * Builds a workbook that looks like the manual "Annuity Due / Paid" sheet:
 *
 *   Sheet 1  "All Deadlines"            -> every deadline
 *   Sheet 2+ one per confirmation stage -> only the deadlines in that stage
 *            (expects ->workflow_stage on each row, see attachWorkflowStages())
 *
 * Tabs, title bands and rows use the stage colour; text is black or white for contrast.
 * Stage names/colours come from AnnualFeeManagementService::paymentWorkflowStages().
 *
 * Each sheet = [title band] + grey header + payment-table blocks
 * ("Table No | Date of payment | SUM | Notes" in green, then its rows)
 * + rows without a payment table + purple grand-total row.
 *
 * Compatible with PHP 7.4+ and any PhpSpreadsheet version
 * (it is already installed if you use maatwebsite/excel).
 */
class AnnualFeesSheetExport
{
    private const FONT = 'Times New Roman';
    /**
     * Sheet columns B.. in order: key (as returned by map()) => [header, width].
     * Column A is the row number. Add a column here and in map() — letters follow automatically.
     */
    private const COLUMNS = [
        'procedure'             => ['Procedure', 24],
        'application'           => ['Application No.', 20],
        'fee'                   => ['Fees', 14], // header gets the currency appended
        'client'                => ['Client', 24],
        'paid_label'            => ['Paid / Unpaid', 18],
        'transaction_reference' => ['Transaction Reference', 22],
        'aipt_invoice'          => ['AIP&T Invoice number', 22],
        'pto_invoice'           => ['PTO Invoice number', 22],
        'pct'                   => ['PCT/Priority', 24],
        'confirmation'          => ['Reference & Date of confirmation', 46],
        'followup'              => ['أحدث تاريخ لمتابعة العميل بوجود خلل تقني', 36],
        'notified'              => ['تاريخ ابلاغ العميل بإستحقاق الرسوم', 34],
        'invoice_date'          => ['تاريخ إصدار الفاتورة', 26],
        'stage'                 => ['Confirmation Stage', 30],
    ];


    private ?int $year;
    private ?array $stages = null;
    private string $currency = 'SAR';

    /** @param int|null $year the "due year" filter (null = all years) */
    public function __construct(?int $year = null)
    {
        $this->year = $year;
    }

    public function build(Collection $deadlines): Spreadsheet
    {
        $this->currency = (string) ($deadlines->pluck('currency')->filter()->countBy()->sortDesc()->keys()->first() ?: 'SAR');
        $label = $this->year ? (string) $this->year : 'All Years';


        $spreadsheet = new Spreadsheet();
        $spreadsheet->getDefaultStyle()->getFont()->setName(self::FONT)->setSize(12);

        $this->buildSheet($spreadsheet->getActiveSheet(), 'All Deadlines', $deadlines->values(), '8497B0', "Annual Fees ($label)", 'All deadlines');

        foreach ($this->stages() as $stage => [, $tab, $color]) {
            $items = $deadlines->filter(function ($d) use ($stage) {
                return $this->stageKey($d) === $stage;
            })->values();

            $this->buildSheet($spreadsheet->createSheet(), $this->safeTitle($tab), $items, $this->rgb($color),
                $tab, "Annual Fees ($label)");
        }

        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    // ------------------------------------------------------------------
    //  EDIT HERE: mapping between your DB row and the sheet columns.
    //  data_get() returns null when a column does not exist, so missing
    //  columns simply export as empty cells.
    // ------------------------------------------------------------------
    private function map(mixed $d): array
    {
        $dueYear = $this->date(data_get($d, 'due_date'), 'Y');
        $feeYear = (int) data_get($d, 'fee_year');

        // Reference & date the user entered with the client's decision (show page → Client Confirmation)
        $confRef = trim((string) data_get($d, 'client_confirmation_notes'));
        $confAt = $this->date(data_get($d, 'client_confirmation_date'), 'l, F j, Y g:i A'); // only what the user entered
        $confirmation = trim($confRef . ($confRef !== '' && $confAt !== '' ? ' - ' : '') . $confAt);

        return [
            'procedure'    => $feeYear ? $this->ordinal($feeYear) . ' Annuity - ' . $dueYear : '',
            'application'  => (string) data_get($d, 'filing_no'),
            'fee'          => (float) data_get($d, 'total_amount_due', 0),
            'client'       => (string) data_get($d, 'client_names'),
            'paid_label'   => $this->statusLabel((string) data_get($d, 'status')),
            'transaction_reference' => (string) data_get($d, 'transaction_reference'),
            'aipt_invoice' => (string) data_get($d, 'invoice_no'),
            'pto_invoice'  => $this->blankIfZero(data_get($d, 'pto_invoice_no')),
            'pct'          => (string) (data_get($d, 'pct_no') ?: 'Our application'),
            'confirmation' => $confirmation,
            'followup'     => $this->date(data_get($d, 'last_followup_at'), 'd-n-Y'),
            'notified'     => $this->date(data_get($d, 'client_notified_at'), 'l, F j, Y g:i A'),
            'invoice_date' => $this->date(data_get($d, 'invoice_issued_at'), 'D n/j/Y g:i A'),
            'stage'        => $this->stages()[$this->stageKey($d)][1] ?? '',
        ];
    }

    private function statusLabel(string $status): string
    {
        switch ($status) {
            case 'paid':
                return 'Paid';
            case 'paid_by_third_party':
                return 'Paid by a third party';
            case 'overdue':
                return 'Unpaid (Overdue)';
            case 'waived':
                return 'Waived';
            default:
                return 'Unpaid';
        }
    }

    /** Workflow stage of a deadline row (set by attachWorkflowStages()). */
    private function stageKey(mixed $d): ?string
    {
        return data_get($d, 'workflow_stage');
    }

    /** Stage => [icon, tab name, colour], see AnnualFeeManagementService::paymentWorkflowStages(). */
    private function stages(): array
    {
        return $this->stages ??= PatentAnnualFeeService::paymentWorkflowStages();
    }

    /** Stage colour as RRGGBB. */
    private function stageColor(mixed $d): ?string
    {
        $color = $this->stages()[$this->stageKey($d)][2] ?? null;

        return $color ? $this->rgb($color) : null;
    }

    /** Empty cell for null / '' / 0 / '0.00' values. */
    private function blankIfZero(mixed $value): string
    {
        $value = trim((string) $value);

        return ($value === '' || (is_numeric($value) && (float) $value == 0)) ? '' : $value;
    }

    private function rgb(string $color): string
    {
        return strtoupper(ltrim($color, '#'));
    }

    /** Black text on light backgrounds, white on dark ones (perceived brightness, YIQ). */
    private function textOn(string $rgb): string
    {
        [$r, $g, $b] = array_map('hexdec', str_split($this->rgb($rgb), 2));

        return ($r * 299 + $g * 587 + $b * 114) / 1000 >= 150 ? '000000' : 'FFFFFF';
    }

    // ------------------------------------------------------------------
    //  Sheet building
    // ------------------------------------------------------------------
    private function buildSheet(Worksheet $ws, string $title, Collection $items, string $tabColor, string $bandTitle, string $bandSubtitle): void
    {
        $ws->setTitle($title);
        $ws->getTabColor()->setRGB($tabColor);
        $ws->getSheetView()->setZoomScale(85);
        $this->setWidths($ws);

        $row = 1;
        $this->writeTitleBand($ws, $row, $bandTitle, $bandSubtitle, $tabColor);
        $row = 3;

        $headerRow = $row;
        $this->writeHeader($ws, $row++);
        $ws->freezePane('A' . $row);

        [$batches, $loose] = $this->splitBatches($items);

        $seq = 0;
        foreach ($batches as $tableNo => $group) {
            $seq++;
            $blockRow = $row++;
            $first = $row;
            $this->writeRows($ws, $row, $group);
            $this->writeBlockRow(
                $ws,
                $blockRow,
                $seq,
                (string) $tableNo,
                data_get($group->first(), 'payment_date'),
                $first,
                $row - 1
            );
        }

        if ($loose->isNotEmpty()) {
            if ($batches->isNotEmpty()) {
                $this->writeHeader($ws, $row++); // repeat header like the manual sheet
            }
            $this->writeRows($ws, $row, $loose);
        }

        if ($items->isNotEmpty()) {
            $this->writeTotalRow($ws, $row, $headerRow + 1, $row - 1);
        }
    }

    /** @return array{0: Collection, 1: Collection} */
    private function splitBatches(Collection $items): array
    {
        $hasTable = function ($d) {
            return filled(data_get($d, 'payment_table_no'));
        };

        $batches = $items->filter($hasTable)
            ->groupBy(function ($d) {
                return (string) data_get($d, 'payment_table_no');
            })
            ->sortBy(function ($group, $key = null) {
                return (string) data_get($group->first(), 'payment_date') . '|' . $key;
            });

        $loose = $items->reject($hasTable)->sortBy('due_date')->values();

        return [$batches, $loose];
    }

    private function writeTitleBand(Worksheet $ws, int $row, string $title, string $subtitle, string $color): void
    {
        $bands = [
            [$title, $color, 22, $this->textOn($color)],
            [$subtitle, 'C6E0B4', 18, '000000'],
        ];

        foreach ($bands as $i => [$text, $fill, $size, $fontColor]) {
            $r = $row + $i;
            $range = "A{$r}:" . $this->lastCol() . $r;
            $ws->setCellValueExplicit("A{$r}", $text, DataType::TYPE_STRING);
            $ws->mergeCells($range);
            $ws->getStyle($range)->applyFromArray([
                'font'      => ['name' => self::FONT, 'bold' => true, 'size' => $size, 'color' => ['rgb' => $fontColor]],
                'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $fill]],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            ]);
            $ws->getRowDimension($r)->setRowHeight(32);
        }
    }

    private function writeHeader(Worksheet $ws, int $row): void
    {
        $headers = ['No.'];
        foreach (self::COLUMNS as $key => [$header]) {
            $headers[] = $key === 'fee' ? $header . ' (' . $this->currency . ')' : $header;
        }

        foreach ($headers as $i => $text) {
            $ws->setCellValueExplicit(Coordinate::stringFromColumnIndex($i + 1) . $row, $text, DataType::TYPE_STRING);
        }

        $ws->getStyle("A{$row}:" . $this->lastCol() . $row)->applyFromArray([
            'font'      => ['name' => self::FONT, 'bold' => true, 'size' => 12, 'color' => ['rgb' => '000000']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'BFBFBF']],
            'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => '000000']]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
        ]);
        $ws->getRowDimension($row)->setRowHeight(36);
    }

    /** Writes the rows and advances $row past the last written row. */
    private function writeRows(Worksheet $ws, int &$row, Collection $items): void
    {
        $n = 0;
        foreach ($items as $d) {
            $this->writeRow($ws, $row, ++$n, $d);
            $row++;
        }
    }

    private function writeRow(Worksheet $ws, int $row, int $n, mixed $d): void
    {
        $m = $this->map($d);
        $range = "A{$row}:" . $this->lastCol() . $row;

        $ws->setCellValue("A{$row}", $n);

        foreach (array_keys(self::COLUMNS) as $key) {
            $coord = $this->col($key) . $row;
            $value = $m[$key] ?? '';
            if ($key === 'fee') { // numeric
                $ws->setCellValue($coord, $value);
            } elseif ($value !== '') {
                $ws->setCellValueExplicit($coord, (string) $value, DataType::TYPE_STRING);
            }
        }
        $ws->getStyle($this->col('fee') . $row)->getNumberFormat()->setFormatCode('#,##0.00');

        // Whole row in the colour of its confirmation stage, text black/white for contrast
        $fill = $this->stageColor($d) ?? 'FFFFFF';
        $text = $this->textOn($fill);

        $ws->getStyle($range)->applyFromArray([
            'font'      => ['name' => self::FONT, 'bold' => true, 'size' => 12, 'color' => ['rgb' => $text]],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $fill]],
            'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '000000']]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
        ]);

        $this->paint($ws, "A{$row}", 'C0C0C0', '000000');

        if ($m['aipt_invoice'] === '') {
            $invoiceCell = $this->col('aipt_invoice') . $row;
            $ws->setCellValueExplicit($invoiceCell, 'No Invoice', DataType::TYPE_STRING);
            $this->paint($ws, $invoiceCell, 'C00000', 'FFFFFF');
        }
    }

    private function writeBlockRow(Worksheet $ws, int $row, int $seq, string $tableNo, $paymentDate, int $first, int $last): void
    {
        $ws->setCellValue("A{$row}", $seq);
        $ws->setCellValue("B{$row}", 'Table No');
        $ws->setCellValueExplicit("C{$row}", $tableNo, DataType::TYPE_STRING);
        $ws->setCellValue("E{$row}", 'Date of payment');

        $date = $this->date($paymentDate, 'd/m/Y');
        if ($date !== '') {
            $ws->setCellValueExplicit("G{$row}", $date, DataType::TYPE_STRING);
        }

        $ws->setCellValue("H{$row}", "=SUM(D{$first}:D{$last})");
        $ws->getStyle("H{$row}")->getNumberFormat()->setFormatCode($this->moneyFormat());
        $ws->setCellValue("J{$row}", 'Notes');

        $ws->getStyle("A{$row}:" . $this->lastCol() . $row)->applyFromArray([
            'font'      => ['name' => self::FONT, 'bold' => true, 'size' => 13, 'color' => ['rgb' => 'FFFFFF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '70AD47']],
            'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => '000000']]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $ws->getRowDimension($row)->setRowHeight(30);
    }

    private function writeTotalRow(Worksheet $ws, int $row, int $from, int $to): void
    {
        $ws->setCellValue("C{$row}", 'Total');
        $ws->setCellValue("D{$row}", "=SUM(D{$from}:D{$to})");
        $ws->getStyle("D{$row}")->getNumberFormat()->setFormatCode($this->moneyFormat());

        $ws->getStyle("C{$row}:D{$row}")->applyFromArray([
            'font'      => ['name' => self::FONT, 'bold' => true, 'size' => 13, 'color' => ['rgb' => 'FFFFFF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '7030A0']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $ws->getRowDimension($row)->setRowHeight(30);
    }

    // ------------------------------------------------------------------
    //  Helpers
    // ------------------------------------------------------------------
    private function paint(Worksheet $ws, string $cell, string $fill, string $fontColor): void
    {
        $style = $ws->getStyle($cell);
        $style->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($fill);
        $style->getFont()->getColor()->setRGB($fontColor);
    }

    private function setWidths(Worksheet $ws): void
    {
        $ws->getColumnDimension('A')->setWidth(7);
        foreach (self::COLUMNS as $key => [, $width]) {
            $ws->getColumnDimension($this->col($key))->setWidth($width);
        }
    }

    /** Sheet column letter for a COLUMNS key (B = first key). */
    private function col(string $key): string
    {
        return Coordinate::stringFromColumnIndex(array_search($key, array_keys(self::COLUMNS), true) + 2);
    }

    private function lastCol(): string
    {
        return Coordinate::stringFromColumnIndex(count(self::COLUMNS) + 1);
    }

    private function moneyFormat(): string
    {
        return '#,##0.00 "' . $this->currency . '"';
    }

    private function date($value, string $format): string
    {
        if (empty($value)) {
            return '';
        }
        try {
            return Carbon::parse($value)->format($format);
        } catch (\Throwable $e) {
            return (string) $value;
        }
    }

    private function ordinal(int $n): string
    {
        $suffix = ['th', 'st', 'nd', 'rd'];
        $mod100 = $n % 100;
        if ($mod100 >= 11 && $mod100 <= 13) {
            return $n . 'th';
        }
        return $n . ($suffix[$n % 10] ?? 'th');
    }

    private function safeTitle(string $title): string
    {
        return mb_substr(preg_replace('/[\\\\\/?*\[\]:]/', '', $title), 0, 31);
    }
}