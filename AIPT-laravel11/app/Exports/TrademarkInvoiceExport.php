<?php

namespace App\Exports;

use DB;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithDrawings;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\Exportable;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use App\Models\TradeMarkTicket;

class TrademarkInvoiceExport implements FromCollection, WithStyles, WithDrawings, WithTitle
{
    use Exportable;

    protected $filters;
    protected $selectedColumns = [];
    protected $rowMapping = [];

    // Fixed dimensions for all logos - ensures consistent cell sizes
    const LOGO_WIDTH = 180;   // pixels - image width
    const LOGO_HEIGHT = 135;  // pixels - image height
    const LOGO_PADDING = 10;  // padding inside cell

    // Excel units (1 column width unit ≈ 7 pixels, 1 row height unit ≈ 1 point)
    const EXCEL_COL_WIDTH = 28;   // Excel column width units (≈196px)
    const EXCEL_ROW_HEIGHT = 155; // Excel row height points (≈155px)

    const HEADER_ROWS = 3;

    public function __construct(array $filters = [], array $selectedColumns = [])
    {
        $this->filters = $filters;
        $this->selectedColumns = $selectedColumns;
    }

    public function collection()
    {
        // $query = DB::table('acc_transactions')
        //     ->where('related_table', 'trade_mark_tickets');
        $query = DB::table('acc_transactions')
            ->where('related_table', 'trade_mark_tickets')
            ->where('status', 'LIKE', '%approve%')
            ->whereNotNull('approval_date')
            ->whereNotNull('role_ranks')
            ->whereRaw("JSON_LENGTH(role_ranks) > 0")
            ->whereRaw("JSON_SEARCH(role_ranks, 'one', 'F', NULL, '$[*].status') IS NULL");

        // Apply all filters from the request (same as report generation)
        // Date range filters
        if (!empty($this->filters['date_from'])) {
            $query->whereDate('created_at', '>=', $this->filters['date_from']);
        }

        if (!empty($this->filters['date_to'])) {
            $query->whereDate('created_at', '<=', $this->filters['date_to']);
        }

        // Deadline filters
        if (!empty($this->filters['deadline_from'])) {
            $query->whereDate('deadline', '>=', $this->filters['deadline_from']);
        }

        if (!empty($this->filters['deadline_to'])) {
            $query->whereDate('deadline', '<=', $this->filters['deadline_to']);
        }

        // Bill deadline filters
        if (!empty($this->filters['bill_deadline_from'])) {
            $query->whereDate('bill_deadline', '>=', $this->filters['bill_deadline_from']);
        }

        if (!empty($this->filters['bill_deadline_to'])) {
            $query->whereDate('bill_deadline', '<=', $this->filters['bill_deadline_to']);
        }

        // Transaction date filters
        if (!empty($this->filters['transaction_date_from'])) {
            $query->whereDate('transaction_date', '>=', $this->filters['transaction_date_from']);
        }

        if (!empty($this->filters['transaction_date_to'])) {
            $query->whereDate('transaction_date', '<=', $this->filters['transaction_date_to']);
        }

        // Approval date filters
        if (!empty($this->filters['approval_date_from'])) {
            $query->whereDate('approval_date', '>=', $this->filters['approval_date_from']);
        }

        if (!empty($this->filters['approval_date_to'])) {
            $query->whereDate('approval_date', '<=', $this->filters['approval_date_to']);
        }

        // Multi-select filters
        if (!empty($this->filters['statuses'])) {
            $statuses = is_array($this->filters['statuses']) ? $this->filters['statuses'] : [$this->filters['statuses']];
            $query->whereIn('status', $statuses);
        }

        if (!empty($this->filters['countries'])) {
            $countries = is_array($this->filters['countries']) ? $this->filters['countries'] : [$this->filters['countries']];
            $query->whereIn('country', $countries);
        }

        if (!empty($this->filters['types'])) {
            $types = is_array($this->filters['types']) ? $this->filters['types'] : [$this->filters['types']];
            $query->whereIn('type', $types);
        }

        if (!empty($this->filters['id_types'])) {
            $idTypes = is_array($this->filters['id_types']) ? $this->filters['id_types'] : [$this->filters['id_types']];
            $query->whereIn('id_type', $idTypes);
        }

        if (!empty($this->filters['procedures'])) {
            $procedures = is_array($this->filters['procedures']) ? $this->filters['procedures'] : [$this->filters['procedures']];
            $query->whereIn('procedure', $procedures);
        }

        if (!empty($this->filters['departments'])) {
            $departments = is_array($this->filters['departments']) ? $this->filters['departments'] : [$this->filters['departments']];
            $query->whereIn('department_id', $departments);
        }

        if (!empty($this->filters['transaction_types'])) {
            $transactionTypes = is_array($this->filters['transaction_types']) ? $this->filters['transaction_types'] : [$this->filters['transaction_types']];
            $query->whereIn('type_transactions_id', $transactionTypes);
        }

        // Text search filters
        if (!empty($this->filters['aiptref'])) {
            $query->where('aiptref', 'LIKE', '%' . $this->filters['aiptref'] . '%');
        }

        if (!empty($this->filters['clientref'])) {
            $query->where('clientref', 'LIKE', '%' . $this->filters['clientref'] . '%');
        }

        if (!empty($this->filters['invoice_no'])) {
            $query->where('InvoiceNo', 'LIKE', '%' . $this->filters['invoice_no'] . '%');
        }

        if (!empty($this->filters['description'])) {
            $query->where('description', 'LIKE', '%' . $this->filters['description'] . '%');
        }

        // Value range filters
        if (!empty($this->filters['value_min'])) {
            $query->where('value', '>=', $this->filters['value_min']);
        }

        if (!empty($this->filters['value_max'])) {
            $query->where('value', '<=', $this->filters['value_max']);
        }

        if (!empty($this->filters['value_usd_min'])) {
            $query->where('value_usd', '>=', $this->filters['value_usd_min']);
        }

        if (!empty($this->filters['value_usd_max'])) {
            $query->where('value_usd', '<=', $this->filters['value_usd_max']);
        }

        // Boolean filters
        if (isset($this->filters['has_bills']) && $this->filters['has_bills'] !== '') {
            $query->where('has_bills', $this->filters['has_bills']);
        }

        // For accounting team (department_id == 9), only show fully approved transactions
        if (auth()->check() && auth()->user()->department_id == 9) {
            $query->whereNotNull('role_ranks')
                ->whereRaw("JSON_LENGTH(role_ranks) > 0")
                ->whereRaw("JSON_SEARCH(role_ranks, 'one', 'F', NULL, '$[*].status') IS NULL")
                ->whereRaw("JSON_SEARCH(role_ranks, 'one', NULL, NULL, '$[*].status') IS NULL");
        }

        // Log filters being applied
        \Log::info('TrademarkInvoiceExport: Applying filters', [
            'filters' => $this->filters,
            'is_accounting' => auth()->check() && auth()->user()->department_id == 9,
            'user_id' => auth()->id(),
            'department_id' => auth()->check() ? auth()->user()->department_id : null
        ]);

        $transactions = $query->get();

        // Log initial count for debugging
        \Log::info('TrademarkInvoiceExport: Transactions found after SQL filtering', [
            'total' => $transactions->count(),
            'filters_applied' => $this->filters
        ]);
        $rowIndex = 0;

        return $transactions->map(function ($t) use (&$rowIndex) {
            $tm = null;
            $client = null;
            $applicant = null;

            // Get client from transaction's type and id_type fields
            if ($t->type && $t->id_type) {
                $client = DB::table($t->type)->where('id', $t->id_type)->first();
            }

            // Get transaction type name from actions_type_transactions using type_transactions_id
            $transactionTypeName = '';
            if ($t->type_transactions_id) {
                $actionType = DB::table('actions_type_transactions')->where('id', $t->type_transactions_id)->first();
                $transactionTypeName = $actionType->name ?? '';
            }

            // Get trademark procedure name
            $trademarkProcedureName = '';
            if ($t->related_id) {
                $tm = DB::table('trade_mark_tickets')->where('id', $t->related_id)->first();
$methodname = DB::table('methodes')->where('id', $tm->methode_id)->first();

                // Get applicant from trade_mark_tickets.applicant_id
                if ($tm && $tm->applicant_id) {
                    $applicant = DB::table('applicants')->where('id', $tm->applicant_id)->first();
                }

                // Get trademark procedure from trade_mark_tickets.procedure_id
                if ($tm && $tm->procedure_id) {
                    $procedure = DB::table('procedures')->where('id', $tm->procedure_id)->first();
                    $trademarkProcedureName = $procedure->procedure_name ?? '';
                }
            }

            $rowIndex++;

            if ($tm && $tm->img_paths) {
                $this->rowMapping[] = [
                    'related_id' => $t->related_id,
                    'row' => $rowIndex,
                    'img_paths' => $tm->img_paths
                ];
            }

            $hasLogo = $tm && $tm->img_paths && !empty($tm->img_paths);

            // Get client name based on type
            $clientName = '';
            if ($client) {
                // Different tables have different column names for the name
                if ($t->type === 'clients') {
                    $clientName = $client->client_name ?? '';
                } elseif ($t->type === 'associates') {
                    $clientName = $client->associate_name ?? '';
                } elseif ($t->type === 'li_clients') {
                    $clientName = $client->client_name ?? '';
                } elseif ($t->type === 'li_associates') {
                    $clientName = $client->associate_name ?? '';
                } else {
                    // Fallback: try common column names
                    $clientName = $client->client_name ?? $client->associate_name ?? $client->name ?? '';
                }
            }
            $allData = [
                0 => $t->aiptref,
                1 => $t->clientref,
                2 => $transactionTypeName, // Type Transaction (from actions_type_transactions)
                3 => $trademarkProcedureName, // Procedure (from trademark's procedure)
                4 => $hasLogo ? '' : 'NO LOGO',
                5 => $tm->trademark_name ?? '',
                6 => $tm->class ?? '',
                7 => $tm->filing_no ?? '',
                8 => $tm->register_no ?? '',
                9 => $methodname->_methode_name ?? '',
                10 => $applicant->name ?? '',
                11 => $clientName,
                12 => $t->country,
                13 => $t->value_usd . ' ' . $t->currency,
                14 => $t->attorney_fees ?? 0,
                15 => $t->InvoiceNo,
                16 => $t->transaction_date ? date('d/m/Y', strtotime($t->transaction_date)) : '',
                17 => $t->approval_date ? date('d/m/Y', strtotime($t->approval_date)) : '',
                18 => $t->created_at ? date('d/m/Y H:i', strtotime($t->created_at)) : '',
            ];

            if (!empty($this->selectedColumns)) {
                $filteredData = [];
                foreach ($this->selectedColumns as $colIndex) {
                    $filteredData[] = $allData[$colIndex] ?? '';
                }
                return $filteredData;
            }

            return array_values($allData);
        });
    }

    public function styles(Worksheet $sheet)
    {
        $sheet->insertNewRowBefore(1, self::HEADER_ROWS);

        $sheet->mergeCells('A1:P1');
        $sheet->setCellValue('A1', 'Trademark Invoicing Tracker');
        $sheet->getStyle('A1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 16],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FFFF00']],
        ]);

        $sheet->mergeCells('A2:P2');
        $sheet->setCellValue('A2', 'DATE: ' . now()->format('d/m/Y'));
        $sheet->getStyle('A2')->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER)
            ->setVertical(Alignment::VERTICAL_CENTER);

        $headers = [
            'AIPT Ref',
            'Client Ref',
            'Type Transaction',
            'Procedure',
            'Trademark Logo',
            'Trademark Name',
            'Class',
            'Filing No.',
            'Reg. No.',
            'Status',
            'Applicant',
            'Client',
            'Country',
            'Official Fees',
            'Attorney Fees',
            'Invoice No',
            'Transaction Date',
            'Approval Date',
            'Created At'
        ];

        if (!empty($this->selectedColumns)) {
            $headers = array_map(function ($i) use ($headers) {
                return $headers[$i] ?? '';
            }, $this->selectedColumns);
        }

        foreach ($headers as $i => $text) {
            $col = Coordinate::stringFromColumnIndex($i + 1);
            $sheet->setCellValue($col . self::HEADER_ROWS, $text);
        }

        $lastCol = Coordinate::stringFromColumnIndex(count($headers));
        $sheet->getStyle('A' . self::HEADER_ROWS . ':' . $lastCol . self::HEADER_ROWS)->applyFromArray([
            'font' => ['bold' => true],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'BFEFFF']],
        ]);

        $lastRow = $sheet->getHighestRow();
        $dataStartRow = self::HEADER_ROWS + 1;
        for ($r = $dataStartRow; $r <= $lastRow; $r++) {
            $sheet->getRowDimension($r)->setRowHeight(self::EXCEL_ROW_HEIGHT);
        }

        $totalColumns = !empty($this->selectedColumns) ? count($this->selectedColumns) : 18;
        for ($i = 1; $i <= $totalColumns; $i++) {
            $col = Coordinate::stringFromColumnIndex($i);
            $sheet->getColumnDimension($col)->setWidth(self::EXCEL_COL_WIDTH);
        }

        for ($i = 1; $i <= $totalColumns; $i++) {
            $col = Coordinate::stringFromColumnIndex($i);
            for ($r = $dataStartRow; $r <= $lastRow; $r++) {
                $sheet->getStyle($col . $r)->getAlignment()
                    ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                    ->setVertical(Alignment::VERTICAL_CENTER)
                    ->setWrapText(true);
            }
        }

        return $sheet;
    }

    public function drawings()
    {
        $drawings = [];

        // Logo column is now column E (index 4 in data = column 5 in Excel)
        // When selectedColumns is used, find where logo column appears
        $logoColPosition = 4; // Default: 5th column (E) - 0-indexed position in output

        if (!empty($this->selectedColumns)) {
            // Find position of logo column (index 4) in selectedColumns
            $logoColPosition = array_search(4, $this->selectedColumns);
            if ($logoColPosition === false) {
                // Logo column not selected, skip images
                return $drawings;
            }
        }

        // Process ALL images (remove limit, but keep file size check for safety)
        foreach ($this->rowMapping as $mapping) {
            $possiblePaths = [
                '/home/aipter5/public_html/public/TradeMarksLogo/' . $mapping['img_paths'],
                public_path('public/TradeMarksLogo/' . $mapping['img_paths']),
                public_path('TradeMarksLogo/' . $mapping['img_paths']),
                base_path('public/public/TradeMarksLogo/' . $mapping['img_paths']),
                base_path('public/TradeMarksLogo/' . $mapping['img_paths']),
            ];

            $imagePath = null;
            foreach ($possiblePaths as $path) {
                if (file_exists($path) && is_readable($path)) {
                    $imagePath = $path;
                    break;
                }
            }

            if (!$imagePath) {
                \Log::warning('TrademarkInvoiceExport: Image not found', [
                    'img_paths' => $mapping['img_paths'],
                    'related_id' => $mapping['related_id']
                ]);
                continue;
            }

            if (filesize($imagePath) > 5 * 1024 * 1024) {
                \Log::warning('TrademarkInvoiceExport: Image too large', [
                    'img_paths' => $mapping['img_paths'],
                    'file_size' => filesize($imagePath)
                ]);
                continue;
            }

            // Logo column position is 0-indexed, so add 1 for Excel 1-indexed columns
            $colLetter = Coordinate::stringFromColumnIndex($logoColPosition + 1);
            // Fix: Image appears 3 rows too far down (row 7 instead of row 4)
            // Subtract 3 to compensate for the offset
            $actualRow = self::HEADER_ROWS + $mapping['row'] - 3;

            $drawing = new Drawing();
            $drawing->setName('trademark_logo_' . $mapping['related_id']);
            $drawing->setDescription('Trademark Logo');
            $drawing->setPath($imagePath);
            $drawing->setCoordinates($colLetter . $actualRow);

            // CRITICAL: Disable proportional resizing to force exact dimensions
            $drawing->setResizeProportional(false);

            // Set fixed dimensions for all logos to fit within cell
            $drawing->setWidth(self::LOGO_WIDTH);
            $drawing->setHeight(self::LOGO_HEIGHT);
            $drawing->setWidthAndHeight(self::LOGO_WIDTH, self::LOGO_HEIGHT);

            // Center the image within the cell with padding
            $drawing->setOffsetX(self::LOGO_PADDING);
            $drawing->setOffsetY(self::LOGO_PADDING);

            $drawings[] = $drawing;
        }

        return $drawings;
    }

    public function title(): string
    {
        return 'Invoice Tracker';
    }
}
