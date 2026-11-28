<?php

namespace App\Exports;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;

class PatentInvoiceExport implements FromCollection, WithStyles, WithTitle
{
    protected array $filters;
    protected string $reportType;
    protected array $columns; // ← الأعمدة المختارة

    const ROW_HEIGHT = 28;
    const COL_WIDTH  = 22;

    public function __construct(array $filters = [], string $reportType = 'detailed', array $columns = [])
    {
        $this->filters    = $filters;
        $this->reportType = $reportType;
        $this->columns    = $columns; // حفظ الأعمدة
    }

    /**
     * =========================
     * DATA
     * =========================
     */
    public function collection()
    {
        $query = DB::table('pt_transactions');

        // ===== Accounting Department Filter (only approved transactions) =====
        if (Auth::check() && Auth::user()->department_id == 9) {
            $query->where('status', 'approved');
        }

        // ===== Client =====
        if (!empty($this->filters['client_id'])) {
            $query->where('target_type', 'clients')
                ->where('target_id', $this->filters['client_id']);
        }

        // ===== Created At =====
        if (!empty($this->filters['date_from'])) {
            $query->whereDate('created_at', '>=', $this->filters['date_from']);
        }

        if (!empty($this->filters['date_to'])) {
            $query->whereDate('created_at', '<=', $this->filters['date_to']);
        }

        // ===== Transaction Date =====
        if (!empty($this->filters['transaction_date_from'])) {
            $query->whereDate('transaction_date', '>=', $this->filters['transaction_date_from']);
        }

        if (!empty($this->filters['transaction_date_to'])) {
            $query->whereDate('transaction_date', '<=', $this->filters['transaction_date_to']);
        }

        // ===== Status (only apply if NOT accounting user) =====
        if (!empty($this->filters['status']) && !(Auth::check() && Auth::user()->department_id == 9)) {
            $query->where('status', $this->filters['status']);
        }

        // ===== Bill Status =====
        if (!empty($this->filters['bill_status'])) {
            $query->where('bill_status', $this->filters['bill_status']);
        }

        // ===== Country =====
        if (!empty($this->filters['country'])) {
            $query->where('country', $this->filters['country']);
        }

        // ===== Transaction Type =====
        if (!empty($this->filters['transaction_type_id'])) {
            $query->where('transaction_type_id', $this->filters['transaction_type_id']);
        }

        // ===== Patent =====
        if (!empty($this->filters['patent_id'])) {
            $query->where('patent_id', $this->filters['patent_id']);
        }

        // ===== Created By =====
        if (!empty($this->filters['created_by'])) {
            $query->where('created_by', $this->filters['created_by']);
        }

        // ===== Approval Date =====
        if (!empty($this->filters['approval_date_from'])) {
            $query->whereDate('approved_at', '>=', $this->filters['approval_date_from']);
        }

        if (!empty($this->filters['approval_date_to'])) {
            $query->whereDate('approved_at', '<=', $this->filters['approval_date_to']);
        }

        // ===== Search =====
        if (!empty($this->filters['search'])) {
            $search = $this->filters['search'];

            $query->where(function ($q) use ($search) {
                $q->where('reference_no', 'like', "%{$search}%")
                    ->orWhere('aipt_ref', 'like', "%{$search}%")
                    ->orWhereExists(function ($sub) use ($search) {
                        $sub->select(DB::raw(1))
                            ->from('pt_patent_tkts')
                            ->whereColumn('pt_patent_tkts.id', 'pt_transactions.patent_id')
                            ->where('application_title', 'like', "%{$search}%");
                    });
            });
        }

        // ===== Invoice No =====
        if (!empty($this->filters['invoice_no'])) {
            $query->where('invoice_no', 'like', '%' . $this->filters['invoice_no'] . '%');
        }

        // ===== Bill Number =====
        if (!empty($this->filters['bill_number'])) {
            $query->where('transaction_reference', 'like', '%' . $this->filters['bill_number'] . '%');
        }

        // ===== Sorting =====
        $sortBy = $this->filters['sort_by'] ?? 'created_at';
        $sortOrder = $this->filters['sort_order'] ?? 'desc';
        $allowedSorts = ['created_at', 'transaction_date', 'approved_at'];
        if (in_array($sortBy, $allowedSorts)) {
            $query->orderBy($sortBy, $sortOrder);
        } else {
            $query->orderBy('created_at', 'desc');
        }

        $transactions = $query->get();

        // ===== Mapping Columns Dynamically =====
        $map = [
            'transaction_date' => fn($t) => $t->transaction_date ? date('d/m/Y', strtotime($t->transaction_date)) : '',
            'approved_at'      => fn($t) => $t->approved_at ? date('d/m/Y', strtotime($t->approved_at)) : '',
            'created_at'       => fn($t) => $t->created_at ? date('d/m/Y H:i', strtotime($t->created_at)) : '',
            'aipt_ref'         => fn($t) => $t->aipt_ref ?? '',
            'client_ref'       => function($t) {
                $country_id = DB::table('pt_countries')
                    ->where('name', 'LIKE', '%' . $t->country . '%')
                    ->orderByRaw('LENGTH(name) DESC')
                    ->limit(1)
                    ->value('id');
                $country_details = DB::table('pt_country_details_tkts')
                    ->where('table_id', $t->patent_id)
                    ->where('table_type', 'pt_patent_tkts')
                    ->where('country_id', $country_id)
                    ->first();
                return $country_details->client_ref ?? '';
            },
            'procedure'        => fn($t) => DB::table('actions_type_transactions')->where('id', $t->transaction_type_id ?? null)->where('department_id', 1)->value('name') ?? '',
            'patent_title'     => fn($t) => DB::table('pt_patent_tkts')->where('id', $t->patent_id)->value('application_title') ?? '',
            'filing_no'        => function($t) {
                $country_id = DB::table('pt_countries')
                    ->where('name', 'LIKE', '%' . $t->country . '%')
                    ->orderByRaw('LENGTH(name) DESC')
                    ->limit(1)
                    ->value('id');
                $country_details = DB::table('pt_country_details_tkts')
                    ->where('table_id', $t->patent_id)
                    ->where('table_type', 'pt_patent_tkts')
                    ->where('country_id', $country_id)
                    ->first();
                return $country_details->filing_no ?? '';
            },
            'applicant_name'   => function($t) {
                $applicant_id = DB::table('pt_applicants_fks')->where('table_id', $t->patent_id)->where('table_type','pt_patent_tkts')->get();
                $applicant = [];
                foreach($applicant_id as $a){
                    $details = DB::table('pt_applicants')->where('id', $a->pt_applicant_id)->first();
                    if($details) $applicant[] = $details->name;
                }
                return implode('/ ', $applicant);
            },
            'client_name'      => fn($t) => DB::table('pt_clients')->where('id', $t->target_id)->value('client_name') ?? '',
            'country'          => fn($t) => $t->country ?? '',
            'official_fees'    => fn($t) => number_format($t->amount,2).' '.$t->currency,
            'deadline'         => fn($t) => $t->deadline ? date('d/m/Y', strtotime($t->deadline)) : '',
            'attorney_fees'    => fn($t) => number_format($t->attorney_fees ?? 0,2),
            'invoice_no'       => fn($t) => $t->invoice_no ?? '',
            'status'           => fn($t) => strtoupper($t->status),
        ];

        return $transactions->map(function ($t) use ($map) {
            $row = [];
            foreach($this->columns as $col){
                if(isset($map[$col])){
                    $row[] = $map[$col]($t);
                }
            }
            return $row;
        });
    }

    /**
     * =========================
     * STYLES
     * =========================
     */
    public function styles(Worksheet $sheet)
    {
        $headers = $this->getHeaders();
        $lastCol = Coordinate::stringFromColumnIndex(count($headers));

        $sheet->insertNewRowBefore(1, 3);

        $sheet->mergeCells("C1:{$lastCol}1");
        $sheet->setCellValue('C1', '🧾 Patent Invoicing Tracker');
        $sheet->getStyle('C1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 15],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical'   => Alignment::VERTICAL_CENTER,
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'FFFF00'],
            ],
        ]);

        $sheet->mergeCells("C2:E2");
        $sheet->setCellValue('C2', 'DATE: ' . now()->format('d-m-Y'));
        $sheet->getStyle('C2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        foreach ($headers as $i => $text) {
            $col = Coordinate::stringFromColumnIndex($i + 1);
            $sheet->setCellValue($col . '4', $text);
            $sheet->getColumnDimension($col)->setWidth(self::COL_WIDTH);
        }

        $sheet->getStyle("A4:{$lastCol}4")->applyFromArray([
            'font' => ['bold' => true],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical'   => Alignment::VERTICAL_CENTER,
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'D9E1F2'],
            ],
        ]);

        $lastRow = $sheet->getHighestRow();

        for ($r = 5; $r <= $lastRow; $r++) {
            $sheet->getRowDimension($r)->setRowHeight(self::ROW_HEIGHT);
            $sheet->getStyle("A{$r}:{$lastCol}{$r}")
                ->getAlignment()
                ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                ->setVertical(Alignment::VERTICAL_CENTER)
                ->setWrapText(true);
        }

        $deadlineCol = array_search('deadline', $this->columns) + 1; // رقم العمود الأحمر
        if($deadlineCol){
            $colLetter = Coordinate::stringFromColumnIndex($deadlineCol);
            $sheet->getStyle("{$colLetter}5:{$colLetter}{$lastRow}")
                ->getFont()
                ->getColor()
                ->setRGB('FF0000');
        }

        return $sheet;
    }

    /**
     * =========================
     * HEADERS
     * =========================
     */
    private function getHeaders(): array
    {
        $allHeaders = [
            'transaction_date' => 'Transaction Date',
            'approved_at'      => 'Approval Date',
            'created_at'       => 'Created At',
            'aipt_ref'         => 'AIPT Reference',
            'client_ref'       => 'Client Reference',
            'procedure'        => 'Procedure',
            'patent_title'     => 'Patent Title',
            'filing_no'        => 'Filing no. / Registration No.',
            'applicant_name'   => 'Applicant Name',
            'client_name'      => 'Client Name',
            'country'          => 'Country',
            'official_fees'    => 'Official Fees',
            'deadline'         => 'Deadline',
            'attorney_fees'    => 'Attorney Fees',
            'invoice_no'       => 'Invoice Number',
            'status'           => 'Paid Status',
        ];

        return array_map(fn($col) => $allHeaders[$col] ?? $col, $this->columns);
    }

    public function title(): string
    {
        return 'Patent Invoice';
    }
}
