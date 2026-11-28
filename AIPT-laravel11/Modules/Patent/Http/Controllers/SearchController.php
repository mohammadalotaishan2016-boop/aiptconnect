<?php

namespace Modules\Patent\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Pagination\LengthAwarePaginator;
use Barryvdh\DomPDF\Facade\Pdf as pdf;
use Modules\Patent\Services\SearchService;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;

class SearchController extends Controller
{
    private const FILTERS = [
        'client_id', 'applicant_id', 'associate_id', 'procedure_id', 'method_id', 'country_id', 'added_by',
        'priority', 'client_ref', 'aipt_ref', 'filing', 'pct',
        'from_date', 'to_date', 'pct_from_date', 'pct_to_date',
        'filing_from_date', 'filing_to_date', 'priority_from_date', 'priority_to_date',
        'search',
    ];

    public function __construct(protected SearchService $searchService)
    {
        // Staff route permissions. Login, password reset, and /push-notification have none.
        $this->middleware('permission:patents-application-list', ['only' => ['index']]);
        $this->middleware('permission:patents-application-export', ['only' => ['exportExcel', 'exportPdf']]);

    }

    public function index(Request $request)
    {
        $options = $this->searchService->filterOptions();

        if (!$request->except(['page'])) {
            session(['patent_search_ids' => []]);
            return view('patent::search', $options);
        }

        $results = $this->searchService->search($this->filters($request));

        // The country filter matched no patent
        if (! $results) {
            $results = new LengthAwarePaginator(
                collect([]),
                0,
                50,
                1,
                ['path' => $request->url(), 'query' => $request->query()]
            );
            session(['patent_search_ids' => []]);
            return view('patent::search', compact('results') + $options);
        }

        session(['patent_search_ids' => $results->pluck('id')->toArray()]);
        return view('patent::search', compact('results') + $options);
    }

    public function exportPdf(Request $request)
    {
        $results = $this->searchService->exportResults($this->filters($request)); // نفس لوجيك البحث

        $pdf = Pdf::loadView('patent::pdf.report_pdf', compact('results'))
            ->setPaper('a4', 'landscape');

        return $pdf->download('patent-search-report.pdf');
    }

    public function exportExcel(Request $request)
    {
        $results = $this->searchService->exportResults($this->filters($request));

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Patent Search Report');

        // Headers
        $headers = [
            'Filing No',
            'AIPT Ref',
            'Client',
            'Associate',
            'Applicant',
            'Country',
            'Procedure',
            'Status',
            'Priority No',
            'PCT No',
            'Deadline',
            'Application Status',
            'Created At',
            'Added By',
        ];

        $sheet->fromArray($headers, null, 'A1');

        // Header Style
        $headerStyle = [
            'font' => [
                'bold'  => true,
                'color' => ['rgb' => 'FFFFFF'],
            ],
            'fill' => [
                'fillType'   => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '4472C4'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical'   => Alignment::VERTICAL_CENTER,
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color'       => ['rgb' => '000000'],
                ],
            ],
        ];

        // Apply header style (A:N)
        $sheet->getStyle('A1:N1')->applyFromArray($headerStyle);

        // Freeze header row
        $sheet->freezePane('A2');

        // Fill Data
        $row = 2;

        foreach ($results as $result) {
            $sheet->fromArray([
                $result->filing_no ?? '-',
                $result->aipt_ref ?? '-',
                $result->client_name ?? '-',
                $result->associate_name ?? '-',
                $result->applicant_name ?? '-',
                $result->country_name ?? '-',
                $result->procedure_name ?? '-',
                $result->method_name ?? '-',
                $result->priority_no ?? '-',
                $result->pct_no ?? '-',
                $result->deadline_add ?? '-',
                $result->application_status ?? '-',
                $result->created_at
                    ? date('Y-m-d', strtotime($result->created_at))
                    : '-',
                $result->added_by_name ?? '-',
            ], null, "A{$row}");

            $row++;
        }

        // Style data rows
        if ($row > 2) {
            $sheet->getStyle("A2:N" . ($row - 1))->applyFromArray([
                'alignment' => [
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color'       => ['rgb' => 'D9D9D9'],
                    ],
                ],
            ]);
        }

        // Auto-size columns
        foreach (range('A', 'N') as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        // Auto filter
        $sheet->setAutoFilter('A1:N1');

        // File name
        $filename = 'patent_search_report_' . now()->format('Y_m_d_His') . '.xlsx';

        // Clean output buffer to avoid corrupted Excel files
        if (ob_get_length()) {
            ob_end_clean();
        }

        $writer = new Xlsx($spreadsheet);

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Only the filled filter values, like $request->filled() did.
     */
    private function filters(Request $request): array
    {
        return array_filter($request->only(self::FILTERS), fn ($value) => filled($value));
    }
}
