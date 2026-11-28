<?php

namespace Modules\Patent\Http\Controllers;

use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Routing\Controller;
use App\Exports\PatentInvoiceExport;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Facades\Excel;
use Modules\Patent\Services\PatentTransactionReportService;

class PatentTransactionReportController extends Controller
{
    /**
     * Accounting users only see / export approved transactions.
     */
    private const ACCOUNTING_DEPARTMENT_ID = 9;

    public function __construct(protected PatentTransactionReportService $reportService)
    {
        // Staff route permissions. Login, password reset, and /push-notification have none.
        $this->middleware('permission:patents-transaction-report-list', ['only' => ['index', 'detailed', 'financial', 'forecasting', 'patent', 'probabilityAnalysis', 'summary', 'transactionAnalysis']]);
        $this->middleware('permission:patents-transaction-report-export', ['only' => ['exportCsv', 'exportExcel', 'exportPdf']]);

    }

    /**
     * Display the reports index page.
     */
    public function index(Request $request)
    {
        // Check if accessed from accounting module
        $isFromAccounting = $request->header('referer') &&
            (str_contains($request->header('referer'), '/accounting') ||
                $request->has('from_accounting'));

        if ($isFromAccounting) {
            return view('patent::reports.index')->with('useRestrictedLayout', true);
        }

        return view('patent::reports.index');
    }

    /**
     * Generate summary statistics report.
     */
    public function summary(Request $request)
    {
        $filters = $this->getFilters($request);

        // statistics, monthlyData, topCountries, transactionTypes, statusDistribution
        $data = $this->reportService->summary($filters);

        // Check if accessed from accounting module
        $isFromAccounting = $request->header('referer') &&
            (str_contains($request->header('referer'), '/accounting') ||
                $request->has('from_accounting'));

        return view('patent::reports.summary', $data + compact('filters'))
            ->with('useRestrictedLayout', $isFromAccounting);
    }

    /**
     * Generate detailed transactions report.
     */
    public function detailed(Request $request)
    {
        $filters = $this->getFilters($request);

        // Check if user is from accounting department (only show approved transactions)
        $isAccountingUser = Auth::user()->department_id == self::ACCOUNTING_DEPARTMENT_ID;

        $transactions = $this->reportService->detailedTransactions($filters, $isAccountingUser)->withQueryString();

        // Check if accessed from accounting module
        $isFromAccounting = $request->header('referer') &&
            (str_contains($request->header('referer'), '/accounting') ||
                $request->has('from_accounting'));

        // + transactionTypes, countries, patents, users
        return view('patent::reports.detailed', compact(
            'transactions',
            'filters',
            'isAccountingUser'
        ) + $this->reportService->detailedFilterOptions())->with('useRestrictedLayout', $isFromAccounting);
    }

    /**
     * Generate financial analysis report.
     */
    public function financial(Request $request)
    {
        $filters = $this->getFilters($request);

        // financialStats, currencyBreakdown, monthlyRevenue, topEarningPatents, paymentMethodStats
        return view('patent::reports.financial', $this->reportService->financial($filters) + compact('filters'));
    }

    /**
     * Generate patent-specific report.
     */
    public function patent(Request $request, $patentId)
    {
        $patent = $this->reportService->findPatent($patentId);
        $filters = $this->getFilters($request);
        $filters['patent_id'] = $patentId;

        // patentStats, transactions
        return view('patent::reports.patent', compact('patent', 'filters') + $this->reportService->patentReport($patentId, $filters));
    }

    /**
     * Export report to PDF.
     */
    public function exportPdf(Request $request, $reportType)
    {
        $filters = $this->getFilters($request);

        switch ($reportType) {
            case 'summary':
                $data = $this->reportService->summaryReportData($filters);
                $pdf = Pdf::loadView('patent::reports.exports.summary-pdf', $data);
                break;

            case 'detailed':
                $data = $this->reportService->detailedReportData($filters, $this->approvedOnly());
                $pdf = Pdf::loadView('patent::reports.exports.detailed-pdf', $data);
                break;

            case 'financial':
                $data = $this->reportService->financialReportData($filters);
                $pdf = Pdf::loadView('patent::reports.exports.financial-pdf', $data);
                break;

            default:
                abort(404);
        }

        $filename = "patent_transactions_{$reportType}_" . date('Y-m-d') . ".pdf";
        return $pdf->download($filename);
    }

    /**
     * Export report to Excel.
     */
    // public function exportExcel(Request $request, $reportType)
    // {
    //     $filters = $this->getFilters($request);

    //     switch ($reportType) {

    //         case 'summary':
    //             $export   = new PatentInvoiceExport($filters, 'summary');
    //             $filename = 'patent_transactions_summary_' . date('Y-m-d') . '.xlsx';
    //             break;

    //         case 'detailed':
    //             $export   = new PatentInvoiceExport($filters, 'detailed');
    //             $filename = 'patent_transactions_detailed_' . date('Y-m-d') . '.xlsx';
    //             break;

    //         case 'financial':
    //             $export   = new PatentInvoiceExport($filters, 'financial');
    //             $filename = 'patent_transactions_financial_' . date('Y-m-d') . '.xlsx';
    //             break;

    //         default:
    //             abort(404);
    //     }

    //     return Excel::download($export, $filename);
    // }
public function exportExcel(Request $request, $reportType)
{
    $filters = $this->getFilters($request);

    // ✅ الأعمدة المختارة من صفحة Export Options
    $columns = $request->input('columns', []);

    if (empty($columns)) {
        return back()->with("error", "Please select at least one column.");
    }

    switch ($reportType) {

        case 'summary':
            $export   = new PatentInvoiceExport($filters, 'summary', $columns);
            $filename = 'patent_transactions_summary_' . date('Y-m-d') . '.xlsx';
            break;

        case 'detailed':
            $export   = new PatentInvoiceExport($filters, 'detailed', $columns);
            $filename = 'patent_transactions_detailed_' . date('Y-m-d') . '.xlsx';
            break;

        case 'financial':
            $export   = new PatentInvoiceExport($filters, 'financial', $columns);
            $filename = 'patent_transactions_financial_' . date('Y-m-d') . '.xlsx';
            break;

        default:
            abort(404);
    }

    return Excel::download($export, $filename);
}


    /**
     * Export report to CSV.
     */
    public function exportCsv(Request $request, $reportType)
    {
        $filters = $this->getFilters($request);

        $data = $this->reportService->exportData($filters, $this->approvedOnly());
        $filename = "patent_transactions_{$reportType}_" . date('Y-m-d') . ".csv";

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function () use ($data) {
            $file = fopen('php://output', 'w');

            // Write headers
            fputcsv($file, array_keys($data[0] ?? []));

            // Write data
            foreach ($data as $row) {
                fputcsv($file, $row);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Generate transaction analysis report with advanced statistics.
     */
    public function transactionAnalysis(Request $request)
    {
        $filters = $this->getFilters($request);

        // analysis, trends, patterns, correlations, seasonality
        return view('patent::reports.transaction-analysis', $this->reportService->transactionAnalysis($filters) + compact('filters'));
    }

    /**
     * Generate probability analysis report.
     */
    public function probabilityAnalysis(Request $request)
    {
        $filters = $this->getFilters($request);

        // probabilities, riskAnalysis, successRates, failureAnalysis, predictiveModels
        return view('patent::reports.probability-analysis', $this->reportService->probabilityAnalysis($filters) + compact('filters'));
    }

    /**
     * Generate forecasting report.
     */
    public function forecasting(Request $request)
    {
        $filters = $this->getFilters($request);

        // forecasts, revenueProjections, demandForecasting, scenarioAnalysis, accuracyMetrics
        return view('patent::reports.forecasting', $this->reportService->forecasting($filters) + compact('filters'));
    }

    /**
     * Get filter parameters from request.
     */
    private function getFilters(Request $request)
    {
        return [
            'date_from' => $request->get('date_from'),
            'date_to' => $request->get('date_to'),
            'transaction_date_from' => $request->get('transaction_date_from'),
            'transaction_date_to' => $request->get('transaction_date_to'),
            'approval_date_from' => $request->get('approval_date_from'),
            'approval_date_to' => $request->get('approval_date_to'),
            'sort_by' => $request->get('sort_by', 'created_at'),
            'sort_order' => $request->get('sort_order', 'desc'),
            'status' => $request->get('status'),
            'bill_status' => $request->get('bill_status'),
            'country' => $request->get('country'),
            'transaction_type_id' => $request->get('transaction_type_id'),
            'patent_id' => $request->get('patent_id'),
            'search' => $request->get('search'), // Search by Reference, AIPT Reference, or Patent Title
            'created_by' => $request->get('created_by'), // Filter by creator
            'invoice_no' => $request->get('invoice_no'),
            'bill_number' => $request->get('bill_number'), // Bill/transaction reference
            'filing_no' => $request->get('filing_no'),
            'filing_date' => $request->get('filing_date'),
        ];
    }

    /**
     * Accounting department can only export approved transactions.
     */
    private function approvedOnly(): bool
    {
        return Auth::user()->department_id == self::ACCOUNTING_DEPARTMENT_ID;
    }
}
