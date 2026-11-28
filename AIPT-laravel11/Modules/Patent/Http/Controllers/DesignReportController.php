<?php

namespace Modules\Patent\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Patent\Services\DesignReportService;
use Yajra\DataTables\Facades\DataTables;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use Barryvdh\DomPDF\Facade\Pdf;

class DesignReportController extends Controller
{
    private const FILTERS = [
        'client_id', 'country_id', 'service_type_id', 'application_status',
        'activity_status', 'date_from', 'date_to', 'search',
    ];

    public function __construct(protected DesignReportService $reportService)
    {
        // Staff route permissions. Login, password reset, and /push-notification have none.
        $this->middleware('permission:patents-design-list', ['only' => ['index', 'getData']]);
        $this->middleware('permission:patents-design-export', ['only' => ['exportExcel', 'exportPdf']]);

    }

    /**
     * Display the main report page.
     */
    public function index(Request $request)
    {
        $stats = $this->reportService->statistics($this->filters($request));

        return view('patent::design.report', $this->reportService->filterOptions() + compact('stats'));
    }

    /**
     * Get report data via AJAX.
     */
    public function getData(Request $request)
    {
        $query = $this->reportService->query($this->filters($request));

        return DataTables::of($query)
            ->addColumn('service_type', function ($row) {
                return $this->reportService->serviceNames($row->id) ?: '-';
            })
            ->addColumn('activity', function ($row) {
                return $row->application_status ?? '-';
            })
            ->addColumn('route', function ($row) {
                return $this->reportService->route($row->id) ?? '-';
            })
            ->addColumn('agent', function ($row) {
                return $this->reportService->associateNames($row->id) ?: '-';
            })
            ->addColumn('client_ref', function ($row) {
                return $row->client_ref ?? '-';
            })
            ->addColumn('aipt_ref', function ($row) {
                return $row->aipt_ref ?? '-';
            })
            ->addColumn('application_title', function ($row) {
                return $row->design_title ?? '-';
            })
            ->addColumn('app_no', function ($row) {
                return $row->filing_no ?? '-';
            })
            ->addColumn('date_of_filing', function ($row) {
                return $row->filing_date ? date('Y-m-d', strtotime($row->filing_date)) : '-';
            })
            ->addColumn('priority_no', function ($row) {
                $countryDetail = $this->reportService->priorityDetail($row->id, 'priority_no');
                return $countryDetail ? ($countryDetail->priority_no ?? '-') : '-';
            })
            ->addColumn('priority_filing_date', function ($row) {
                $countryDetail = $this->reportService->priorityDetail($row->id, 'priority_date');
                return $countryDetail && $countryDetail->priority_date ? date('Y-m-d', strtotime($countryDetail->priority_date)) : '-';
            })
            ->addColumn('applicant_name', function ($row) {
                return $this->reportService->applicantNames($row->id) ?: '-';
            })
            ->addColumn('application_status', function ($row) {
                return $row->application_status ?? '-';
            })
            ->addColumn('granting_no', function ($row) {
                return $row->registration_no ?? '-';
            })
            ->addColumn('granting_date', function ($row) {
                return $row->registration_date ? date('Y-m-d', strtotime($row->registration_date)) : '-';
            })
            ->addColumn('transactions_count', function ($row) {
                return $this->reportService->transactionsCount($row->id);
            })
            ->addColumn('transactions_total', function ($row) {
                $total = $this->reportService->transactionsTotal($row->id);
                return $total ? number_format($total, 2) : '0.00';
            })
            ->addColumn('actions', function ($row) {
                return '
                    <a href="' . route('patent.design.edit', $row->id) . '" class="btn btn-sm btn-primary" title="Edit">
                        <i class="fas fa-edit"></i>
                    </a>
                    <a href="' . route('patent.design.show', $row->id) . '" class="btn btn-sm btn-info" title="View">
                        <i class="fas fa-eye"></i>
                    </a>
                    <a href="' . route('patent.design.transactions', $row->id) . '" class="btn btn-sm btn-success" title="Transactions">
                        <i class="fas fa-dollar-sign"></i>
                    </a>
                ';
            })
            ->rawColumns(['actions'])
            ->make(true);
    }

    /**
     * Export to Excel.
     */
    public function exportExcel(Request $request)
    {
        $designs = $this->reportService->rows($this->filters($request));

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Designs Report');

        // Header row
        $headers = [
            'Service type', 'Activity', 'Route', 'Agent', 'Client Ref', 'Aipt Ref',
            'Application Title', 'App No', 'Date of filing', 'Priority No',
            'Priority filing date', 'Applicant Name', 'Application status',
            'Granting No.', 'Granting Date', 'Transactions Count', 'Total Amount (USD)'
        ];

        $sheet->fromArray($headers, null, 'A1');

        // Style header
        $headerStyle = [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '4472C4']
            ],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => '000000']
                ]
            ]
        ];
        $sheet->getStyle('A1:Q1')->applyFromArray($headerStyle);

        // Data rows
        $row = 2;
        foreach ($designs as $design) {
            $serviceType = $this->reportService->serviceNames($design->id);
            $route = $this->reportService->route($design->id);
            $agent = $this->reportService->associateNames($design->id);
            $countryDetail = $this->reportService->priorityDetail($design->id, 'priority_no');
            $applicant = $this->reportService->applicantNames($design->id);
            $transactionsCount = $this->reportService->transactionsCount($design->id);
            $transactionsTotal = $this->reportService->transactionsTotal($design->id);

            $sheet->setCellValue('A' . $row, $serviceType ?: '-');
            $sheet->setCellValue('B' . $row, $design->application_status ?? '-');
            $sheet->setCellValue('C' . $row, $route ?? '-');
            $sheet->setCellValue('D' . $row, $agent ?: '-');
            $sheet->setCellValue('E' . $row, $design->client_ref ?? '-');
            $sheet->setCellValue('F' . $row, $design->aipt_ref ?? '-');
            $sheet->setCellValue('G' . $row, $design->design_title ?? '-');
            $sheet->setCellValue('H' . $row, $design->filing_no ?? '-');
            $sheet->setCellValue('I' . $row, $design->filing_date ? date('Y-m-d', strtotime($design->filing_date)) : '-');
            $sheet->setCellValue('J' . $row, $countryDetail ? ($countryDetail->priority_no ?? '-') : '-');
            $sheet->setCellValue('K' . $row, $countryDetail && $countryDetail->priority_date ? date('Y-m-d', strtotime($countryDetail->priority_date)) : '-');
            $sheet->setCellValue('L' . $row, $applicant ?: '-');
            $sheet->setCellValue('M' . $row, $design->application_status ?? '-');
            $sheet->setCellValue('N' . $row, $design->registration_no ?? '-');
            $sheet->setCellValue('O' . $row, $design->registration_date ? date('Y-m-d', strtotime($design->registration_date)) : '-');
            $sheet->setCellValue('P' . $row, $transactionsCount);
            $sheet->setCellValue('Q' . $row, number_format($transactionsTotal, 2));

            $row++;
        }

        // Auto-size columns
        foreach (range('A', 'Q') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $filename = 'designs_report_' . date('Y-m-d_His') . '.xlsx';
        $writer = new Xlsx($spreadsheet);

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $writer->save('php://output');
        exit;
    }

    /**
     * Export to PDF.
     */
    public function exportPdf(Request $request)
    {
        $filters = $this->filters($request);
        $designs = $this->reportService->rows($filters);
        $stats = $this->reportService->statistics($filters);

        // Prepare data for PDF
        $pdfData = [];
        foreach ($designs as $design) {
            $serviceType = $this->reportService->serviceNames($design->id);
            $route = $this->reportService->route($design->id);
            $agent = $this->reportService->associateNames($design->id);
            $countryDetail = $this->reportService->priorityDetail($design->id, 'priority_no');
            $applicant = $this->reportService->applicantNames($design->id);

            $pdfData[] = [
                'service_type' => $serviceType ?: '-',
                'activity' => $design->application_status ?? '-',
                'route' => $route ?? '-',
                'agent' => $agent ?: '-',
                'client_ref' => $design->client_ref ?? '-',
                'aipt_ref' => $design->aipt_ref ?? '-',
                'application_title' => $design->design_title ?? '-',
                'app_no' => $design->filing_no ?? '-',
                'date_of_filing' => $design->filing_date ? date('Y-m-d', strtotime($design->filing_date)) : '-',
                'priority_no' => $countryDetail ? ($countryDetail->priority_no ?? '-') : '-',
                'priority_filing_date' => $countryDetail && $countryDetail->priority_date ? date('Y-m-d', strtotime($countryDetail->priority_date)) : '-',
                'applicant_name' => $applicant ?: '-',
                'application_status' => $design->application_status ?? '-',
                'granting_no' => $design->registration_no ?? '-',
                'granting_date' => $design->registration_date ? date('Y-m-d', strtotime($design->registration_date)) : '-',
            ];
        }

        $pdf = Pdf::loadView('patent::design.report-pdf', [
            'designs' => $pdfData,
            'stats' => $stats,
            'filters' => $request->all()
        ]);

        return $pdf->download('designs_report_' . date('Y-m-d_His') . '.pdf');
    }

    /**
     * Only the filled filter values, like $request->filled() did.
     */
    private function filters(Request $request): array
    {
        return array_filter($request->only(self::FILTERS), fn ($value) => filled($value));
    }
}
