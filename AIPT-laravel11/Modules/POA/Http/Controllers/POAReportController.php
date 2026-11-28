<?php

namespace Modules\POA\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\POA\Entities\POADocument;
use Modules\POA\Services\POAReportService;
use Symfony\Component\HttpFoundation\StreamedResponse;

class POAReportController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        protected POAReportService $reportService
    ) {
        $this->middleware('auth');
        $this->middleware('permission:poa-report-view|poa-document-list|poa-document-list-all', ['only' => ['index']]);
        $this->middleware('permission:poa-report-export', ['only' => ['export']]);
    }

    public function index(Request $request)
    {
        $this->authorize('viewReports', POADocument::class);

        $report = $this->reportService->build($request->all(), $request->user());

        return view('poa::reports.index', $report);
    }

    public function export(Request $request): StreamedResponse
    {
        $this->authorize('exportReports', POADocument::class);

        $filters = $this->reportService->normalizeFilters($request->all());
        $documents = $this->reportService->filteredQuery($filters, $request->user())
            ->with(['type', 'countries', 'agents', 'actions', 'subjectMatters', 'creator', 'durationType', 'signature'])
            ->orderByDesc('created_at')
            ->get();

        $filename = 'POA_Report_' . now()->format('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($documents) {
            $out = fopen('php://output', 'w');
            fputcsv($out, [
                'Reference',
                'Type',
                'Status',
                'Source Module',
                'Applicant',
                'Countries',
                'Agents',
                'Actions',
                'Subject Matters',
                'Duration',
                'Created By',
                'Created At',
                'Signed At',
                'Verification Code',
            ]);

            foreach ($documents as $doc) {
                fputcsv($out, [
                    $doc->reference,
                    $doc->type->name_en ?? '',
                    $doc->status,
                    $doc->source_module ?? '',
                    $doc->applicant_name,
                    $doc->countries->pluck('country_name')->implode('; '),
                    $doc->agents->pluck('name_en')->implode('; '),
                    $doc->actions->pluck('label_en')->implode('; '),
                    $doc->subjectMatters->pluck('label_en')->implode('; '),
                    $doc->durationType->label_en ?? '',
                    $doc->creator->name ?? ('#' . $doc->created_by),
                    optional($doc->created_at)->format('Y-m-d H:i'),
                    optional($doc->signed_at)->format('Y-m-d H:i'),
                    $doc->signature->verification_code ?? '',
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
