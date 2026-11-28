<?php

namespace Modules\Accounting\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;
use Modules\Accounting\Entities\Invoice;
use Modules\Accounting\Entities\InvoicePayment;
use Modules\Accounting\Entities\Client;
use Modules\Accounting\Entities\IssuerBranch;
use Modules\Accounting\Services\GlReportingService;

class FinancialReportController extends Controller
{
    public function __construct(
        protected GlReportingService $glReporting
    ) {
        $this->middleware('permission:accounting.financial-reports.view');
    }

    public function generalLedger() { return view('accounting::reports.general-ledger'); }

    public function trialBalance(Request $request): View
    {
        $from = $request->get('date_from')
            ? Carbon::parse($request->get('date_from'))->startOfDay()
            : now()->startOfMonth();
        $to = $request->get('date_to')
            ? Carbon::parse($request->get('date_to'))->endOfDay()
            : now()->endOfMonth();
        $branchId = $this->resolveIssuerBranchId($request);

        $rows = $this->glReporting->trialBalance($from, $to, $branchId);
        $totalDebit = (float) $rows->sum(fn ($r) => $r->debit);
        $totalCredit = (float) $rows->sum(fn ($r) => $r->credit);
        $branches = IssuerBranch::orderBy('name')->get();

        return view('accounting::reports.trial-balance', [
            'rows' => $rows,
            'totalDebit' => $totalDebit,
            'totalCredit' => $totalCredit,
            'from' => $from,
            'to' => $to,
            'branches' => $branches,
            'issuer_branch_id' => $request->get('issuer_branch_id'),
        ]);
    }

    /**
     * Balance Sheet as of a given date.
     * Default: GL (posted journals) when any exist; otherwise invoice/payment snapshot.
     * Use ?basis=invoices or ?basis=gl to force the source.
     */
    public function balanceSheet(Request $request): View
    {
        $asOf = $request->has('date_as_of')
            ? Carbon::parse($request->get('date_as_of'))->endOfDay()
            : now()->endOfDay();

        $asOfDate = $asOf->copy()->startOfDay();
        $branchId = $this->resolveIssuerBranchId($request);
        $branches = IssuerBranch::orderBy('name')->get();

        $hasGl = $this->glReporting->hasPostedJournals();
        $useGl = $request->get('basis') === 'gl' || ($hasGl && $request->get('basis') !== 'invoices');

        if ($useGl) {
            $glBs = $this->glReporting->balanceSheet($asOf->copy(), $branchId);

            return view('accounting::reports.balance-sheet', [
                'reportSource' => 'gl',
                'asOfDate' => $asOfDate,
                'branches' => $branches,
                'issuer_branch_id' => $request->get('issuer_branch_id'),
                'glBs' => $glBs,
            ]);
        }

        // Accounts Receivable: invoice balances as of date (invoices issued on or before as_of, minus payments up to as_of)
        $invoices = Invoice::where('status', '!=', Invoice::STATUS_CANCELLED)
            ->whereDate('invoice_date', '<=', $asOfDate)
            ->get(['id', 'gross_amount', 'invoice_date']);

        $accountsReceivable = 0.0;
        foreach ($invoices as $invoice) {
            $paidAsOf = (float) InvoicePayment::where('invoice_id', $invoice->id)
                ->whereDate('paid_on', '<=', $asOfDate)
                ->sum('amount');
            $balanceAsOf = (float) $invoice->gross_amount - $paidAsOf;
            if ($balanceAsOf > 0) {
                $accountsReceivable += $balanceAsOf;
            }
        }

        // Cash: total payments received on or before as_of date
        $cash = (float) InvoicePayment::whereDate('paid_on', '<=', $asOfDate)->sum('amount');

        $totalAssets = $cash + $accountsReceivable;

        // Liabilities: no AP/loans in current schema; structure in place for future
        $liabilities = [];
        $totalLiabilities = 0.0;

        // Equity = Total Assets - Total Liabilities (net position)
        $equity = $totalAssets - $totalLiabilities;

        $assets = [
            ['label' => 'Cash', 'amount' => $cash],
            ['label' => 'Accounts Receivable', 'amount' => $accountsReceivable],
        ];

        return view('accounting::reports.balance-sheet', [
            'reportSource' => 'invoices',
            'asOfDate' => $asOfDate,
            'branches' => $branches,
            'issuer_branch_id' => $request->get('issuer_branch_id'),
            'assets' => $assets,
            'totalAssets' => $totalAssets,
            'liabilities' => $liabilities,
            'totalLiabilities' => $totalLiabilities,
            'equity' => $equity,
            'totalLiabilitiesAndEquity' => $totalLiabilities + $equity,
        ]);
    }

    private function resolveIssuerBranchId(Request $request): ?int
    {
        if (! $request->filled('issuer_branch_id')) {
            return null;
        }

        return (int) $request->get('issuer_branch_id');
    }

    public function incomeStatement() { return view('accounting::reports.income-statement'); }
    public function cashFlow() { return view('accounting::reports.cash-flow'); }
    public function accountsReceivableAging() { return view('accounting::reports.accounts-receivable-aging'); }
    public function accountsPayableAging() { return view('accounting::reports.accounts-payable-aging'); }
    public function sales() { return view('accounting::reports.sales'); }
    public function expenses() { return view('accounting::reports.expenses'); }
    public function tax() { return view('accounting::reports.tax'); }
    public function invoiceSummary() { return view('accounting::reports.invoice-summary'); }
    public function clientStatement() { return view('accounting::reports.client-statement'); }
    public function departmentSummary() { return view('accounting::reports.department-summary'); }
    public function periodSummary() { return view('accounting::reports.period-summary'); }
    public function custom() { return view('accounting::reports.custom'); }

    /**
     * Generate Profit & Loss Statement
     * @param Request $request
     * @return View
     */
    public function profitLossStatement(Request $request): View
    {
        $startDate = $request->get('start_date') ? Carbon::parse($request->get('start_date')) : now()->startOfMonth();
        $endDate = $request->get('end_date') ? Carbon::parse($request->get('end_date')) : now()->endOfMonth();
        $clientId = $request->get('client_id');
        $branchId = $this->resolveIssuerBranchId($request);
        $branches = IssuerBranch::orderBy('name')->get();

        $hasGl = $this->glReporting->hasPostedJournals();
        $useGl = $request->get('basis') === 'gl' || ($hasGl && $request->get('basis') !== 'invoices');

        if ($useGl) {
            $glPl = $this->glReporting->profitLoss($startDate, $endDate, $branchId);
            $clients = Client::orderBy('name')->get();

            return view('accounting::reports.profit-loss-statement', [
                'reportSource' => 'gl',
                'startDate' => $startDate,
                'endDate' => $endDate,
                'clientId' => $clientId,
                'clients' => $clients,
                'branches' => $branches,
                'issuer_branch_id' => $request->get('issuer_branch_id'),
                'glPl' => $glPl,
            ]);
        }

        // Get invoices for the period
        $invoicesQuery = Invoice::with(['client', 'invoiceItems', 'adders', 'payments'])
            ->whereBetween('invoice_date', [$startDate, $endDate]);

        if ($clientId) {
            $invoicesQuery->where('client_id', $clientId);
        }

        $invoices = $invoicesQuery->get();

        // Calculate revenue
        $totalRevenue = $invoices->sum('gross_amount');
        $totalDiscounts = $invoices->sum('discount_amount');
        $netRevenue = $totalRevenue - $totalDiscounts;

        // Calculate costs (from invoice items)
        $totalCosts = $invoices->sum(function ($invoice) {
            return $invoice->invoiceItems->sum('line_net');
        });

        // Calculate adders (charges and discounts)
        $totalCharges = $invoices->sum(function ($invoice) {
            return $invoice->adders->where('type', 'charge')->sum('amount');
        });

        $totalDiscountsFromAdders = $invoices->sum(function ($invoice) {
            return $invoice->adders->where('type', 'discount')->sum('amount');
        });

        // Calculate gross profit
        $grossProfit = $netRevenue + $totalCharges - $totalCosts - $totalDiscountsFromAdders;

        // Get monthly data for charts
        $monthlyData = $this->getMonthlyPLData($startDate, $endDate, $clientId);

        // Get clients for filter
        $clients = Client::orderBy('name')->get();

        return view('accounting::reports.profit-loss-statement', array_merge(compact(
            'invoices',
            'totalRevenue',
            'totalDiscounts',
            'netRevenue',
            'totalCosts',
            'totalCharges',
            'totalDiscountsFromAdders',
            'grossProfit',
            'monthlyData',
            'startDate',
            'endDate',
            'clientId',
            'clients'
        ), [
            'reportSource' => 'invoices',
            'branches' => $branches,
            'issuer_branch_id' => $request->get('issuer_branch_id'),
        ]));
    }

    /**
     * Generate Aging Report per Client
     * @param Request $request
     * @return View
     */
    public function agingReport(Request $request): View
    {
        $clientId = $request->get('client_id');
        $asOfDate = $request->get('as_of_date') ? \Carbon\Carbon::parse($request->get('as_of_date')) : now();

        // Get all invoices with payments
        $invoicesQuery = Invoice::with(['client', 'payments'])
            ->where('status', '!=', 'cancelled');

        if ($clientId) {
            $invoicesQuery->where('client_id', $clientId);
        }

        $invoices = $invoicesQuery->get();

        // Calculate aging for each invoice
        $agingData = $invoices->map(function ($invoice) use ($asOfDate) {
            $balance = $invoice->balance;
            $daysOverdue = $invoice->invoice_date ? (int) $invoice->invoice_date->diffInDays($asOfDate, true) : 0;
            
            return [
                'invoice' => $invoice,
                'balance' => $balance,
                'days_overdue' => $daysOverdue,
                'aging_bucket' => $this->getAgingBucket($daysOverdue),
                'client_name' => $invoice->client->name
            ];
        })->filter(function ($item) {
            return $item['balance'] > 0; // Only show invoices with outstanding balances
        });

        // Group by client
        $clientAging = $agingData->groupBy('client_name')->map(function ($clientInvoices) {
            $totalBalance = $clientInvoices->sum('balance');
            $agingBuckets = [
                'current' => $clientInvoices->where('aging_bucket', 'current')->sum('balance'),
                '30_days' => $clientInvoices->where('aging_bucket', '30_days')->sum('balance'),
                '60_days' => $clientInvoices->where('aging_bucket', '60_days')->sum('balance'),
                '90_days' => $clientInvoices->where('aging_bucket', '90_days')->sum('balance'),
                'over_90_days' => $clientInvoices->where('aging_bucket', 'over_90_days')->sum('balance'),
            ];

            return [
                'total_balance' => $totalBalance,
                'aging_buckets' => $agingBuckets,
                'invoices' => $clientInvoices
            ];
        });

        // Get chart data
        $chartData = $this->getAgingChartData($clientAging);

        // Get clients for filter
        $clients = Client::orderBy('name')->get();

        return view('accounting::reports.aging-report', compact(
            'clientAging',
            'chartData',
            'asOfDate',
            'clientId',
            'clients'
        ));
    }

    /**
     * Get monthly PL data for charts
     */
    private function getMonthlyPLData($startDate, $endDate, $clientId = null)
    {
        $months = [];
        $currentDate = \Carbon\Carbon::parse($startDate)->startOfMonth();

        while ($currentDate <= \Carbon\Carbon::parse($endDate)) {
            $monthStart = $currentDate->copy()->startOfMonth();
            $monthEnd = $currentDate->copy()->endOfMonth();

            $invoicesQuery = Invoice::with(['invoiceItems', 'adders'])
                ->whereBetween('invoice_date', [$monthStart, $monthEnd]);

            if ($clientId) {
                $invoicesQuery->where('client_id', $clientId);
            }

            $invoices = $invoicesQuery->get();

            $revenue = $invoices->sum('gross_amount');
            $costs = $invoices->sum(function ($invoice) {
                return $invoice->invoiceItems->sum('line_net');
            });
            $charges = $invoices->sum(function ($invoice) {
                return $invoice->adders->where('type', 'charge')->sum('amount');
            });
            $discounts = $invoices->sum(function ($invoice) {
                return $invoice->adders->where('type', 'discount')->sum('amount');
            });

            $profit = $revenue + $charges - $costs - $discounts;

            $months[] = [
                'month' => $currentDate->format('M Y'),
                'revenue' => $revenue,
                'costs' => $costs,
                'charges' => $charges,
                'discounts' => $discounts,
                'profit' => $profit
            ];

            $currentDate->addMonth();
        }

        return $months;
    }

    /**
     * Get aging bucket for days overdue
     */
    private function getAgingBucket($daysOverdue)
    {
        if ($daysOverdue <= 0) return 'current';
        if ($daysOverdue <= 30) return '30_days';
        if ($daysOverdue <= 60) return '60_days';
        if ($daysOverdue <= 90) return '90_days';
        return 'over_90_days';
    }

    /**
     * Get chart data for aging report
     */
    private function getAgingChartData($clientAging)
    {
        $labels = $clientAging->keys()->toArray();
        $current = $clientAging->pluck('aging_buckets.current')->toArray();
        $days30 = $clientAging->pluck('aging_buckets.30_days')->toArray();
        $days60 = $clientAging->pluck('aging_buckets.60_days')->toArray();
        $days90 = $clientAging->pluck('aging_buckets.90_days')->toArray();
        $over90 = $clientAging->pluck('aging_buckets.over_90_days')->toArray();

        return [
            'labels' => $labels,
            'datasets' => [
                [
                    'label' => 'Current',
                    'data' => $current,
                    'backgroundColor' => '#28a745'
                ],
                [
                    'label' => '1-30 Days',
                    'data' => $days30,
                    'backgroundColor' => '#ffc107'
                ],
                [
                    'label' => '31-60 Days',
                    'data' => $days60,
                    'backgroundColor' => '#fd7e14'
                ],
                [
                    'label' => '61-90 Days',
                    'data' => $days90,
                    'backgroundColor' => '#dc3545'
                ],
                [
                    'label' => 'Over 90 Days',
                    'data' => $over90,
                    'backgroundColor' => '#6c757d'
                ]
            ]
        ];
    }
} 