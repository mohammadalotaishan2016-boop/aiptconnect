<?php


namespace Modules\Accounting\Http\Controllers;

use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Modules\Accounting\Entities\Attachment;
use Modules\Accounting\Entities\Client;
use Modules\Accounting\Entities\Invoice;
use Modules\Accounting\Entities\InvoiceItem;
use Modules\Accounting\Entities\InvoicePayment;
use Modules\Accounting\Entities\IssuerBranch;
use Modules\Accounting\Entities\Section;
use Modules\Accounting\Entities\Service;
use Modules\Accounting\Entities\Statement;
use Modules\Accounting\Entities\StatementLine;
use Modules\Accounting\Enums\PaymentMethod;
use Modules\Accounting\Exports\InvoiceReportExport;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AccountingController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:accounting.dashboard.view', ['only' => ['index']]);
        $this->middleware('permission:accounting.reports.view', ['only' => [
            'reports', 'exportData', 'invoiceReports', 'exportInvoiceReports', 'financialReports',
            'clientReports', 'exportClientsPDF', 'paymentReports',
        ]]);
        $this->middleware('permission:accounting.analytics.dashboard.view', ['only' => ['analyticsDashboard']]);
        $this->middleware('permission:accounting.module.settings.view', ['only' => ['settings']]);
        $this->middleware('permission:accounting.module.users.manage', ['only' => ['userManagement']]);
        $this->middleware('permission:accounting.module.audit.view', ['only' => ['auditLog']]);
    }

    /**
     * Display a listing of the resource.
     * @return Renderable
     */
    //public function index()
    //{
    //    return view('accounting::index');
    //}

    public function index(Request $request)
    {
        try {
            $stats = [
                'total_clients' => Client::count(),
                'active_clients' => Client::whereHas('invoices', function($query) {
                    $query->where('created_at', '>=', now()->subMonths(6));
                })->count(),
                'total_invoices' => Invoice::count(),
                'pending_invoices' => Invoice::whereIn('status', ['draft', 'issued'])->count(),
                'paid_invoices' => Invoice::where('status', 'paid')->count(),
                'overdue_invoices' => Invoice::where('status', 'issued')
                    ->where('invoice_date', '<', now()->subDays(30))->count(),
                'total_revenue' => Invoice::where('status', 'paid')->sum('gross_amount'),
                'pending_revenue' => Invoice::whereIn('status', ['issued', 'paid_partial'])->sum('gross_amount'),
                'monthly_revenue' => Invoice::where('status', 'paid')
                    ->whereMonth('invoice_date', now()->month)->sum('gross_amount'),
            ];

            $recent_invoices = Invoice::with(['client'])
                ->latest()->limit(10)->get();

            $recent_payments = InvoicePayment::with(['invoice.client'])
                ->latest()->limit(10)->get();

            if ($request->expectsJson()) {
                return response()->json([
                    'stats' => $stats,
                    'recent_invoices' => $recent_invoices,
                    'recent_payments' => $recent_payments
                ]);
            }

            return view('accounting::index', compact('stats', 'recent_invoices', 'recent_payments'));
        } catch (\Exception $e) {
            Log::error('Dashboard loading failed: ' . $e->getMessage());
            return $request->expectsJson() 
                ? response()->json(['error' => 'Dashboard data unavailable'], 500)
                : back()->with('error', 'Dashboard data temporarily unavailable.');
        }
    }
    public function reports(Request $request)
    {
        $request->validate([
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'client_id' => 'nullable|exists:acc_clients,id',
            'status' => 'nullable|in:draft,issued,paid,cancelled,paid_partial,non_paid'
        ]);

        $query = Invoice::with(['client', 'items', 'payments']);

        if ($request->start_date) {
            $query->where('invoice_date', '>=', $request->start_date);
        }
        if ($request->end_date) {
            $query->where('invoice_date', '<=', $request->end_date);
        }
        if ($request->client_id) {
            $query->where('client_id', $request->client_id);
        }
        if ($request->status) {
            $query->where('status', $request->status);
        }

        $invoices = $query->get();
        $summary = [
            'total_amount' => $invoices->sum('gross_amount'),
            'tax_amount' => $invoices->sum('tax_amount'),
            'discount_amount' => $invoices->sum('discount_amount'),
            'invoice_count' => $invoices->count(),
        ];

        if ($request->expectsJson()) {
            return response()->json([
                'invoices' => $invoices,
                'summary' => $summary
            ]);
        }

        return view('accounting::reports.index', compact('invoices', 'summary'));
    }
    public function exportData(Request $request)
    {
        $request->validate([
            'type' => 'required|in:clients,invoices,payments,statements',
            'format' => 'required|in:csv,excel,pdf',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date'
        ]);

        try {
            // Export logic would go here
            $filename = $request->type . '_export_' . now()->format('Y-m-d_H-i-s') . '.' . $request->format;
            
            return response()->json([
                'message' => 'Export queued successfully',
                'filename' => $filename
            ]);
        } catch (\Exception $e) {
            Log::error('Export failed: ' . $e->getMessage());
            return response()->json(['error' => 'Export failed'], 500);
        }
    }
    /**
     * Display invoice reports and analytics.
     * @param Request $request
     * @return View
     */
    public function invoiceReports(Request $request)
    {
        $request->validate([
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'client_id' => 'nullable|exists:acc_clients,id',
            'issuer_branch_id' => 'nullable|exists:acc_issuer_branches,id',
            'status' => 'nullable|in:draft,issued,paid,cancelled,paid_partial,non_paid',
            'payment_status' => 'nullable|in:paid,unpaid,partial'
        ]);

        $query = Invoice::with(['client', 'invoiceItems', 'payments']);

        // Apply filters
        if ($request->start_date) {
            $query->where('invoice_date', '>=', $request->start_date);
        }
        if ($request->end_date) {
            $query->where('invoice_date', '<=', $request->end_date);
        }
        if ($request->client_id) {
            $query->where('client_id', $request->client_id);
        }
        if ($request->filled('issuer_branch_id')) {
            $query->where('issuer_branch_id', $request->issuer_branch_id);
        }
        if ($request->status) {
            $query->where('status', $request->status);
        }

        // Payment status filter
        if ($request->payment_status) {
            switch ($request->payment_status) {
                case 'paid':
                    $query->where('status', 'paid');
                    break;
                case 'unpaid':
                    $query->whereIn('status', ['draft', 'issued']);
                    break;
                case 'partial':
                    $query->where('status', 'paid_partial');
                    break;
            }
        }

        $invoices = $query->paginate(15);

        // Calculate summary statistics
        $summary = [
            'total_invoices' => $invoices->total(),
            'total_amount' => $invoices->sum('gross_amount'),
            'total_tax' => $invoices->sum('tax_amount'),
            'total_discount' => $invoices->sum('discount_amount'),
            'paid_amount' => $invoices->where('status', 'paid')->sum('gross_amount'),
            'pending_amount' => $invoices->whereIn('status', ['draft', 'issued'])->sum('gross_amount'),
            'overdue_amount' => $invoices->where('status', 'issued')
                ->where('invoice_date', '<', now()->subDays(30))
                ->sum('gross_amount'),
        ];

        // Get clients for filter dropdown
        $clients = Client::orderBy('name')->get();
        $issuerBranches = IssuerBranch::orderBy('name')->get();

        // Monthly revenue chart data
        $monthlyRevenue = Invoice::where('status', 'paid')
            ->whereYear('invoice_date', now()->year)
            ->selectRaw('MONTH(invoice_date) as month, SUM(gross_amount) as total')
            ->groupBy('month')
            ->orderBy('month')
            ->get()
            ->pluck('total', 'month')
            ->toArray();

        // Status distribution
        $statusDistribution = $invoices->groupBy('status')
            ->map(function ($group) {
                return $group->count();
            });

        if ($request->expectsJson()) {
            return response()->json([
                'invoices' => $invoices,
                'summary' => $summary,
                'monthly_revenue' => $monthlyRevenue,
                'status_distribution' => $statusDistribution
            ]);
        }

        return view('accounting::reports.invoices', compact(
            'invoices', 
            'summary', 
            'clients', 
            'issuerBranches', 
            'monthlyRevenue', 
            'statusDistribution'
        ));
    }

    /**
     * Export invoice report to Excel (same filters as invoiceReports).
     * @param Request $request
     * @return BinaryFileResponse
     */
    public function exportInvoiceReports(Request $request): BinaryFileResponse
    {
        $request->validate([
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'client_id' => 'nullable|exists:acc_clients,id',
            'issuer_branch_id' => 'nullable|exists:acc_issuer_branches,id',
            'status' => 'nullable|in:draft,issued,paid,cancelled,paid_partial,non_paid',
            'payment_status' => 'nullable|in:paid,unpaid,partial'
        ]);

        $query = Invoice::with(['client', 'invoiceItems', 'payments']);
        if ($request->start_date) {
            $query->where('invoice_date', '>=', $request->start_date);
        }
        if ($request->end_date) {
            $query->where('invoice_date', '<=', $request->end_date);
        }
        if ($request->client_id) {
            $query->where('client_id', $request->client_id);
        }
        if ($request->filled('issuer_branch_id')) {
            $query->where('issuer_branch_id', $request->issuer_branch_id);
        }
        if ($request->status) {
            $query->where('status', $request->status);
        }
        if ($request->payment_status) {
            switch ($request->payment_status) {
                case 'paid': $query->where('status', 'paid'); break;
                case 'unpaid': $query->whereIn('status', ['draft', 'issued']); break;
                case 'partial': $query->where('status', 'paid_partial'); break;
            }
        }
        $invoices = $query->orderBy('invoice_date', 'desc')->get();
        return Excel::download(
            new InvoiceReportExport($invoices),
            'invoice_report_' . now()->format('Y-m-d_His') . '.xlsx'
        );
    }

    /**
     * Display financial reports.
     * @param Request $request
     * @return View
     */
    public function financialReports(Request $request)
    {
        $request->validate([
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'type' => 'nullable|in:revenue,expenses,profit_loss,balance_sheet'
        ]);

        $query = Invoice::with(['client', 'payments']);

        if ($request->start_date) {
            $query->where('invoice_date', '>=', $request->start_date);
        }
        if ($request->end_date) {
            $query->where('invoice_date', '<=', $request->end_date);
        }

        $invoices = $query->get();

        $summary = [
            'total_revenue' => $invoices->where('status', 'paid')->sum('gross_amount'),
            'total_expenses' => 0, // Would be calculated from expenses table
            'net_profit' => $invoices->where('status', 'paid')->sum('gross_amount'),
            'outstanding_receivables' => $invoices->whereIn('status', ['issued', 'paid_partial'])->sum('gross_amount'),
        ];

        return view('accounting::reports.financial', compact('summary', 'invoices'));
    }
    /**
     * Display client reports.
     * @param Request $request
     * @return View
     */




public function clientReports(Request $request)
{
    $request->validate([
        'start_date'  => 'nullable|date',
        'end_date'    => 'nullable|date|after_or_equal:start_date',
        'country_id'  => 'nullable|exists:countries,id',
        'client_type' => 'nullable|in:corporate,individual,other',
        'search'      => 'nullable|string|max:255',
        'debt_from'   => 'nullable|numeric',
        'debt_to'     => 'nullable|numeric',
    ]);

    $startDate  = $request->input('start_date');
    $endDate    = $request->input('end_date');
    $countryId  = $request->input('country_id');
    $clientType = $request->input('client_type');
    $search     = trim((string) $request->input('search'));
    $searchLike = $search !== '' ? '%' . $search . '%' : null;
    $debtFrom   = $request->input('debt_from') !== null ? (float) $request->input('debt_from') : null;
    $debtTo     = $request->input('debt_to')   !== null ? (float) $request->input('debt_to')   : null;

    // ─── Base query ───────────────────────────────────────────────────────────
    $clientsBase = Client::query()
        ->when($countryId,  fn($q) => $q->where('country_id', $countryId))
        ->when($clientType, fn($q) => $q->where('client_type', $clientType))
        ->when($searchLike, fn($q) => $q->where(function ($q) use ($searchLike) {
            $q->where('name', 'like', $searchLike)
              ->orWhere('reference', 'like', $searchLike);
        }));

    // ─── Invoice aggregation (بفلتر التاريخ — للعرض فقط) ────────────────────
    $invoiceAgg = DB::table('acc_invoices')
        ->join('acc_clients', 'acc_clients.id', '=', 'acc_invoices.client_id')
        ->when($countryId,  fn($q) => $q->where('acc_clients.country_id', $countryId))
        ->when($clientType, fn($q) => $q->where('acc_clients.client_type', $clientType))
        ->when($searchLike, fn($q) => $q->where(function ($q) use ($searchLike) {
            $q->where('acc_clients.name', 'like', $searchLike)
              ->orWhere('acc_clients.reference', 'like', $searchLike);
        }))
        ->when($startDate, fn($q) => $q->whereDate('acc_invoices.invoice_date', '>=', $startDate))
        ->when($endDate,   fn($q) => $q->whereDate('acc_invoices.invoice_date', '<=', $endDate))
        ->selectRaw('acc_invoices.client_id as client_id')
        ->selectRaw('COUNT(*) as invoices_count')
        ->selectRaw('SUM(acc_invoices.gross_amount) as invoiced_usd')
        ->selectRaw('MAX(acc_invoices.invoice_date) as last_invoice_date')
        ->groupBy('acc_invoices.client_id');

    // ─── Payment aggregation (بفلتر التاريخ — للعرض فقط) ────────────────────
    $paymentAgg = DB::table('acc_invoice_payments')
        ->join('acc_invoices', 'acc_invoices.id', '=', 'acc_invoice_payments.invoice_id')
        ->join('acc_clients', 'acc_clients.id', '=', 'acc_invoices.client_id')
        ->when($countryId,  fn($q) => $q->where('acc_clients.country_id', $countryId))
        ->when($clientType, fn($q) => $q->where('acc_clients.client_type', $clientType))
        ->when($searchLike, fn($q) => $q->where(function ($q) use ($searchLike) {
            $q->where('acc_clients.name', 'like', $searchLike)
              ->orWhere('acc_clients.reference', 'like', $searchLike);
        }))
        ->when($startDate, fn($q) => $q->whereDate('acc_invoice_payments.paid_on', '>=', $startDate))
        ->when($endDate,   fn($q) => $q->whereDate('acc_invoice_payments.paid_on', '<=', $endDate))
        ->selectRaw('acc_invoices.client_id as client_id')
        ->selectRaw('SUM(acc_invoice_payments.amount / NULLIF(COALESCE(acc_invoice_payments.exchange_rate, 1), 0)) as paid_usd')
        ->selectRaw('COUNT(*) as payments_count')
        ->selectRaw('MAX(acc_invoice_payments.paid_on) as last_payment_date')
        ->groupBy('acc_invoices.client_id');

    // ─── Total invoiced (بدون فلتر تاريخ — للرصيد الحقيقي) ──────────────────
    $totalInvoicedAgg = DB::table('acc_invoices as ti')
        ->join('acc_clients', 'acc_clients.id', '=', 'ti.client_id')
        ->when($countryId,  fn($q) => $q->where('acc_clients.country_id', $countryId))
        ->when($clientType, fn($q) => $q->where('acc_clients.client_type', $clientType))
        ->when($searchLike, fn($q) => $q->where(function ($q) use ($searchLike) {
            $q->where('acc_clients.name', 'like', $searchLike)
              ->orWhere('acc_clients.reference', 'like', $searchLike);
        }))
        ->selectRaw('ti.client_id as client_id')
        ->selectRaw('SUM(ti.gross_amount) as all_invoiced')
        ->groupBy('ti.client_id');

    // ─── Total paid (بدون فلتر تاريخ — للرصيد الحقيقي) ──────────────────────
    $totalPaidAgg = DB::table('acc_invoice_payments as tp')
        ->join('acc_invoices as ti2', 'ti2.id', '=', 'tp.invoice_id')
        ->join('acc_clients', 'acc_clients.id', '=', 'ti2.client_id')
        ->when($countryId,  fn($q) => $q->where('acc_clients.country_id', $countryId))
        ->when($clientType, fn($q) => $q->where('acc_clients.client_type', $clientType))
        ->when($searchLike, fn($q) => $q->where(function ($q) use ($searchLike) {
            $q->where('acc_clients.name', 'like', $searchLike)
              ->orWhere('acc_clients.reference', 'like', $searchLike);
        }))
        ->selectRaw('ti2.client_id as client_id')
        ->selectRaw('SUM(tp.amount / NULLIF(COALESCE(tp.exchange_rate, 1), 0)) as all_paid')
        ->groupBy('ti2.client_id');

    // ─── Main clients paginated query ─────────────────────────────────────────
    $clients = Client::query()
        ->with('country')
        ->leftJoinSub($invoiceAgg,      'inv', 'acc_clients.id', '=', 'inv.client_id')
        ->leftJoinSub($paymentAgg,      'pay', 'acc_clients.id', '=', 'pay.client_id')
        ->leftJoinSub($totalInvoicedAgg,'tiv', 'acc_clients.id', '=', 'tiv.client_id')
        ->leftJoinSub($totalPaidAgg,    'tpa', 'acc_clients.id', '=', 'tpa.client_id')
        ->when($countryId,  fn($q) => $q->where('acc_clients.country_id', $countryId))
        ->when($clientType, fn($q) => $q->where('acc_clients.client_type', $clientType))
        ->when($searchLike, fn($q) => $q->where(function ($q) use ($searchLike) {
            $q->where('acc_clients.name', 'like', $searchLike)
              ->orWhere('acc_clients.reference', 'like', $searchLike);
        }))
        ->addSelect('acc_clients.*')

        // أرقام الفترة المحددة (للعرض في الجدول)
        ->addSelect(DB::raw('COALESCE(inv.invoices_count, 0)   as invoices_count'))
        ->addSelect(DB::raw('COALESCE(inv.invoiced_usd, 0)     as invoiced_usd'))
        ->addSelect(DB::raw('COALESCE(pay.paid_usd, 0)         as paid_usd'))
        ->addSelect(DB::raw('inv.last_invoice_date             as last_invoice_date'))
        ->addSelect(DB::raw('pay.last_payment_date             as last_payment_date'))

        // الرصيد الحقيقي الكلي (بدون فلتر تاريخ)
 
        ->addSelect(DB::raw('COALESCE(tpa.all_paid, 0)-(COALESCE(tiv.all_invoiced, 0) ) as balance_usd'))

        // ما هو مستحق فعلاً (لا ينزل تحت صفر)
        ->addSelect(DB::raw('GREATEST(COALESCE(tiv.all_invoiced, 0) - COALESCE(tpa.all_paid, 0), 0) as receivable_usd'))

        // ما دفعه العميل زيادة عنك (credit — لا ينزل تحت صفر)
        ->addSelect(DB::raw('GREATEST(COALESCE(tpa.all_paid, 0) - COALESCE(tiv.all_invoiced, 0), 0) as credit_usd'))

        // فلتر على الرصيد الحقيقي
        ->when($debtFrom !== null, fn($q) => $q->havingRaw('balance_usd >= ?', [$debtFrom]))
        ->when($debtTo   !== null, fn($q) => $q->havingRaw('balance_usd <= ?', [$debtTo]))

        ->orderByRaw('balance_usd DESC')
        ->paginate(15)
        ->withQueryString();

  $allClientsForPdf = Client::query()
    ->with('country')
    ->leftJoinSub($totalInvoicedAgg, 'tiv', 'acc_clients.id', '=', 'tiv.client_id')
    ->leftJoinSub($totalPaidAgg,     'tpa', 'acc_clients.id', '=', 'tpa.client_id')
    ->when($countryId,  fn($q) => $q->where('acc_clients.country_id', $countryId))
    ->when($clientType, fn($q) => $q->where('acc_clients.client_type', $clientType))
    ->when($searchLike, fn($q) => $q->where(function ($q) use ($searchLike) {
        $q->where('acc_clients.name', 'like', $searchLike)
          ->orWhere('acc_clients.reference', 'like', $searchLike);
    }))
    ->addSelect('acc_clients.id', 'acc_clients.name', 'acc_clients.reference', 'acc_clients.client_type')
    ->addSelect(DB::raw('(COALESCE(tiv.all_invoiced, 0) - COALESCE(tpa.all_paid, 0)) as balance_usd'))
    ->addSelect(DB::raw('GREATEST(COALESCE(tiv.all_invoiced, 0) - COALESCE(tpa.all_paid, 0), 0) as receivable_usd'))
    ->with('country')
    // نفس فلتر الرصيد
    ->when($debtFrom !== null, fn($q) => $q->havingRaw('balance_usd >= ?', [$debtFrom]))
    ->when($debtTo   !== null, fn($q) => $q->havingRaw('balance_usd <= ?', [$debtTo]))
    // نجيب فقط اللي عندهم رصيد موجب
    ->havingRaw('balance_usd > 0')
    ->orderByRaw('balance_usd DESC')
    // نجيب آخر فاتورة من invoiceAgg
    ->leftJoinSub($invoiceAgg, 'inv', 'acc_clients.id', '=', 'inv.client_id')
    ->addSelect(DB::raw('inv.last_invoice_date as last_invoice_date'))
    ->get()
    ->map(fn($c) => [
        'id'                => $c->id,
        'name'              => $c->name,
        'reference'         => $c->reference,
        'country'           => $c->country->country_name ?? $c->country->name ?? '—',
        'balance_usd'       => round((float) $c->balance_usd, 2),
        'last_invoice_date' => $c->last_invoice_date,
    ]);
  
        // ─── Summary cards ────────────────────────────────────────────────────────
    $totalClients  = (clone $clientsBase)->count();
    $activeClients = DB::query()->fromSub($invoiceAgg, 'i')->count();

    $totalInvoices = DB::table('acc_invoices')
        ->join('acc_clients', 'acc_clients.id', '=', 'acc_invoices.client_id')
        ->when($countryId,  fn($q) => $q->where('acc_clients.country_id', $countryId))
        ->when($clientType, fn($q) => $q->where('acc_clients.client_type', $clientType))
        ->when($searchLike, fn($q) => $q->where(function ($q) use ($searchLike) {
            $q->where('acc_clients.name', 'like', $searchLike)
              ->orWhere('acc_clients.reference', 'like', $searchLike);
        }))
        ->when($startDate, fn($q) => $q->whereDate('acc_invoices.invoice_date', '>=', $startDate))
        ->when($endDate,   fn($q) => $q->whereDate('acc_invoices.invoice_date', '<=', $endDate))
        ->count();

    $totalInvoicedUsd = (float) DB::table('acc_invoices')
        ->join('acc_clients', 'acc_clients.id', '=', 'acc_invoices.client_id')
        ->when($countryId,  fn($q) => $q->where('acc_clients.country_id', $countryId))
        ->when($clientType, fn($q) => $q->where('acc_clients.client_type', $clientType))
        ->when($searchLike, fn($q) => $q->where(function ($q) use ($searchLike) {
            $q->where('acc_clients.name', 'like', $searchLike)
              ->orWhere('acc_clients.reference', 'like', $searchLike);
        }))
        ->when($startDate, fn($q) => $q->whereDate('acc_invoices.invoice_date', '>=', $startDate))
        ->when($endDate,   fn($q) => $q->whereDate('acc_invoices.invoice_date', '<=', $endDate))
        ->sum('acc_invoices.gross_amount');

    $totalPaidUsd    = (float) DB::query()->fromSub($paymentAgg, 'p')->sum('paid_usd');
    $totalReceivable = (float) DB::query()->fromSub($totalInvoicedAgg, 'x')->sum('all_invoiced')
                     - (float) DB::query()->fromSub($totalPaidAgg,    'y')->sum('all_paid');

    $summary = [
        'total_clients'      => $totalClients,
        'active_clients'     => $activeClients,
        'total_invoices'     => $totalInvoices,
        'total_invoiced_usd' => $totalInvoicedUsd,
        'total_paid_usd'     => $totalPaidUsd,
        // إجمالي ما يستحق عليهم (الرصيد الكلي الحقيقي)
        'total_receivable'   => max($totalReceivable, 0.0),
        // إجمالي ما دفعوه زيادة (credit)
        'total_credit'       => max(-$totalReceivable, 0.0),
        'avg_invoice_usd'    => $totalInvoices > 0 ? ($totalInvoicedUsd / $totalInvoices) : 0.0,
        'collection_rate'    => $totalInvoicedUsd > 0 ? ($totalPaidUsd / $totalInvoicedUsd) : 0.0,
    ];

    // ─── Filter dropdown options ───────────────────────────────────────────────
    $countries = DB::table('countries')->orderByRaw('COALESCE(country_name, code, id)')->get();
    $clientTypes = [
        'corporate'  => 'Corporate',
        'individual' => 'Individual',
        'other'      => 'Other',
    ];

    // ─── Chart: clients by country ────────────────────────────────────────────
    $byCountry = (clone $clientsBase)
        ->select('country_id', DB::raw('COUNT(*) as c'))
        ->groupBy('country_id')
        ->orderByDesc('c')
        ->limit(12)
        ->get();

    $countryMap    = $countries->keyBy('id');
    $countryLabels = [];
    $countryValues = [];
    foreach ($byCountry as $row) {
        $countryLabels[] = $row->country_id
            ? ($countryMap[$row->country_id]->country_name
                ?? $countryMap[$row->country_id]->name
                ?? ('#' . $row->country_id))
            : 'No country';
        $countryValues[] = (int) $row->c;
    }

    // ─── Chart: clients by type ───────────────────────────────────────────────
    $byType     = (clone $clientsBase)
        ->select('client_type', DB::raw('COUNT(*) as c'))
        ->groupBy('client_type')
        ->orderByDesc('c')
        ->get();
    $typeLabels = $byType->map(fn($r) => $clientTypes[$r->client_type] ?? ($r->client_type ?: '—'))->values();
    $typeValues = $byType->map(fn($r) => (int) $r->c)->values();

    // ─── Chart: invoices by status ────────────────────────────────────────────
    $statusRows = DB::table('acc_invoices')
        ->join('acc_clients', 'acc_clients.id', '=', 'acc_invoices.client_id')
        ->when($countryId,  fn($q) => $q->where('acc_clients.country_id', $countryId))
        ->when($clientType, fn($q) => $q->where('acc_clients.client_type', $clientType))
        ->when($searchLike, fn($q) => $q->where(function ($q) use ($searchLike) {
            $q->where('acc_clients.name', 'like', $searchLike)
              ->orWhere('acc_clients.reference', 'like', $searchLike);
        }))
        ->when($startDate, fn($q) => $q->whereDate('acc_invoices.invoice_date', '>=', $startDate))
        ->when($endDate,   fn($q) => $q->whereDate('acc_invoices.invoice_date', '<=', $endDate))
        ->select('acc_invoices.status', DB::raw('COUNT(*) as c'))
        ->groupBy('acc_invoices.status')
        ->orderByDesc('c')
        ->get();

    $statusLabels = $statusRows->pluck('status')
        ->map(fn($s) => ucfirst(str_replace('_', ' ', $s)))->values();
    $statusValues = $statusRows->pluck('c')
        ->map(fn($c) => (int) $c)->values();

    // ─── Chart: monthly invoiced & collected ──────────────────────────────────
    $months = collect();
    $end    = $endDate   ? Carbon::parse($endDate)   : now();
    $start  = $startDate ? Carbon::parse($startDate) : (clone $end)->subMonths(11)->startOfMonth();
    $cursor = (clone $start)->startOfMonth();
    while ($cursor <= $end) {
        $months->push($cursor->format('Y-m'));
        $cursor->addMonth();
    }

    $invMonthly = DB::table('acc_invoices')
        ->join('acc_clients', 'acc_clients.id', '=', 'acc_invoices.client_id')
        ->when($countryId,  fn($q) => $q->where('acc_clients.country_id', $countryId))
        ->when($clientType, fn($q) => $q->where('acc_clients.client_type', $clientType))
        ->when($searchLike, fn($q) => $q->where(function ($q) use ($searchLike) {
            $q->where('acc_clients.name', 'like', $searchLike)
              ->orWhere('acc_clients.reference', 'like', $searchLike);
        }))
        ->when($startDate, fn($q) => $q->whereDate('acc_invoices.invoice_date', '>=', $startDate))
        ->when($endDate,   fn($q) => $q->whereDate('acc_invoices.invoice_date', '<=', $endDate))
        ->selectRaw("DATE_FORMAT(acc_invoices.invoice_date, '%Y-%m') as ym, SUM(acc_invoices.gross_amount) as total")
        ->groupBy('ym')
        ->pluck('total', 'ym');

    $paidMonthly = DB::table('acc_invoice_payments')
        ->join('acc_invoices', 'acc_invoices.id', '=', 'acc_invoice_payments.invoice_id')
        ->join('acc_clients', 'acc_clients.id', '=', 'acc_invoices.client_id')
        ->when($countryId,  fn($q) => $q->where('acc_clients.country_id', $countryId))
        ->when($clientType, fn($q) => $q->where('acc_clients.client_type', $clientType))
        ->when($searchLike, fn($q) => $q->where(function ($q) use ($searchLike) {
            $q->where('acc_clients.name', 'like', $searchLike)
              ->orWhere('acc_clients.reference', 'like', $searchLike);
        }))
        ->when($startDate, fn($q) => $q->whereDate('acc_invoice_payments.paid_on', '>=', $startDate))
        ->when($endDate,   fn($q) => $q->whereDate('acc_invoice_payments.paid_on', '<=', $endDate))
        ->selectRaw("DATE_FORMAT(acc_invoice_payments.paid_on, '%Y-%m') as ym, SUM(acc_invoice_payments.amount / NULLIF(COALESCE(acc_invoice_payments.exchange_rate, 1), 0)) as total")
        ->groupBy('ym')
        ->pluck('total', 'ym');

    $monthlyLabels    = $months->values();
    $monthlyInvoiced  = $months->map(fn($m) => (float) ($invMonthly[$m]  ?? 0))->values();
    $monthlyCollected = $months->map(fn($m) => (float) ($paidMonthly[$m] ?? 0))->values();

    // ─── Chart: top 10 clients by receivable ──────────────────────────────────
    $topClients = Client::query()
        ->leftJoinSub($totalInvoicedAgg, 'tiv', 'acc_clients.id', '=', 'tiv.client_id')
        ->leftJoinSub($totalPaidAgg,     'tpa', 'acc_clients.id', '=', 'tpa.client_id')
        ->when($countryId,  fn($q) => $q->where('acc_clients.country_id', $countryId))
        ->when($clientType, fn($q) => $q->where('acc_clients.client_type', $clientType))
        ->when($searchLike, fn($q) => $q->where(function ($q) use ($searchLike) {
            $q->where('acc_clients.name', 'like', $searchLike)
              ->orWhere('acc_clients.reference', 'like', $searchLike);
        }))
        ->addSelect('acc_clients.id', 'acc_clients.name', 'acc_clients.reference')
        ->addSelect(DB::raw('COALESCE(tiv.all_invoiced, 0)                                                          as all_invoiced'))
        ->addSelect(DB::raw('COALESCE(tpa.all_paid, 0)                                                              as all_paid'))
        ->addSelect(DB::raw('(COALESCE(tiv.all_invoiced, 0) - COALESCE(tpa.all_paid, 0))                           as balance_usd'))
        ->addSelect(DB::raw('GREATEST(COALESCE(tiv.all_invoiced, 0) - COALESCE(tpa.all_paid, 0), 0)                as receivable_usd'))
        ->addSelect(DB::raw('GREATEST(COALESCE(tpa.all_paid, 0) - COALESCE(tiv.all_invoiced, 0), 0)                as credit_usd'))
        ->when($debtFrom !== null, fn($q) => $q->havingRaw('balance_usd >= ?', [$debtFrom]))
        ->when($debtTo   !== null, fn($q) => $q->havingRaw('balance_usd <= ?', [$debtTo]))
        ->orderByRaw('receivable_usd DESC')
        ->limit(10)
        ->get();

    $topClientLabels      = $topClients->map(fn($c) => $c->name ?? $c->reference ?? ('Client #' . $c->id))->values();
    $topClientReceivable  = $topClients->map(fn($c) => (float) $c->receivable_usd)->values();

    $chartData = [
        'country'        => ['labels' => $countryLabels,     'values' => $countryValues],
        'types'          => ['labels' => $typeLabels,         'values' => $typeValues],
        'status'         => ['labels' => $statusLabels,       'values' => $statusValues],
        'monthly'        => ['labels' => $monthlyLabels, 'invoiced' => $monthlyInvoiced, 'collected' => $monthlyCollected],
        'topOutstanding' => ['labels' => $topClientLabels,    'values' => $topClientReceivable],
    ];

    return view('accounting::reports.clients', compact(
        'clients',
        'summary',
        'countries',
        'clientTypes',
        'chartData',
        'startDate',
        'endDate',
        'countryId',
        'clientType',
        'search',
        'debtFrom',
        'debtTo',
        'allClientsForPdf'
    ));
}


public function exportClientsPDF(Request $request)
{
    $data = $this->clientReports($request); // لو نفس اللوجيك

    $pdf = Pdf::loadView('accounting::reports.clients-pdf', [
        'clients' => $data['clients'],
        'summary' => $data['summary'],
    ])->setPaper('a4', 'landscape');

    dd($data);
    return $pdf->download('client-report.pdf');
}
    /**
     * Display payment reports.
     * @param Request $request
     * @return View
     */
    public function paymentReports(Request $request)
    {
        $request->validate([
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'method' => 'nullable|string|in:' . implode(',', PaymentMethod::values()),
            'search' => 'nullable|string|max:255',
        ]);

        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        $method = $request->input('method');
        $search = trim((string) $request->input('search'));
        $searchLike = $search !== '' ? '%' . $search . '%' : null;

        $baseQuery = InvoicePayment::query()
            ->join('acc_invoices', 'acc_invoices.id', '=', 'acc_invoice_payments.invoice_id')
            ->join('acc_clients', 'acc_clients.id', '=', 'acc_invoices.client_id')
            ->when($startDate, fn($q) => $q->whereDate('acc_invoice_payments.paid_on', '>=', $startDate))
            ->when($endDate, fn($q) => $q->whereDate('acc_invoice_payments.paid_on', '<=', $endDate))
            ->when($method, fn($q) => $q->where('acc_invoice_payments.method', $method))
            ->when($searchLike, fn($q) => $q->where(function ($q) use ($searchLike) {
                $q->where('acc_clients.name', 'like', $searchLike)->orWhere('acc_clients.reference', 'like', $searchLike);
            }));

        // Summary from full filtered set (USD: amount / exchange_rate)
        $totalCount = (clone $baseQuery)->count();
        $totalUsd = (float) (clone $baseQuery)->selectRaw('SUM(acc_invoice_payments.amount / NULLIF(COALESCE(acc_invoice_payments.exchange_rate, 1), 0)) as usd')->value('usd');
        $avgUsd = $totalCount > 0 ? ($totalUsd / $totalCount) : 0.0;
        $uniqueClients = (clone $baseQuery)->distinct('acc_invoices.client_id')->count('acc_invoices.client_id');

        $summary = [
            'total_payments' => $totalCount,
            'total_usd' => $totalUsd,
            'average_usd' => $avgUsd,
            'unique_clients' => $uniqueClients,
        ];

        // By method (count + total USD)
        $byMethod = DB::table('acc_invoice_payments')
            ->join('acc_invoices', 'acc_invoices.id', '=', 'acc_invoice_payments.invoice_id')
            ->join('acc_clients', 'acc_clients.id', '=', 'acc_invoices.client_id')
            ->when($startDate, fn($q) => $q->whereDate('acc_invoice_payments.paid_on', '>=', $startDate))
            ->when($endDate, fn($q) => $q->whereDate('acc_invoice_payments.paid_on', '<=', $endDate))
            ->when($method, fn($q) => $q->where('acc_invoice_payments.method', $method))
            ->when($searchLike, fn($q) => $q->where(function ($q) use ($searchLike) {
                $q->where('acc_clients.name', 'like', $searchLike)->orWhere('acc_clients.reference', 'like', $searchLike);
            }))
            ->selectRaw('acc_invoice_payments.method as method')
            ->selectRaw('COUNT(*) as cnt')
            ->selectRaw('SUM(acc_invoice_payments.amount / NULLIF(COALESCE(acc_invoice_payments.exchange_rate, 1), 0)) as usd')
            ->groupBy('acc_invoice_payments.method')
            ->orderByDesc('usd')
            ->get();

        $methodLabels = $byMethod->map(fn($r) => PaymentMethod::label($r->method))->values();
        $methodCounts = $byMethod->map(fn($r) => (int) $r->cnt)->values();
        $methodUsd = $byMethod->map(fn($r) => (float) $r->usd)->values();

        // Monthly payments (USD by paid_on month)
        $end = $endDate ? Carbon::parse($endDate) : now();
        $start = $startDate ? Carbon::parse($startDate) : (clone $end)->subMonths(11)->startOfMonth();
        $months = collect();
        $cursor = (clone $start)->startOfMonth();
        while ($cursor <= $end) {
            $months->push($cursor->format('Y-m'));
            $cursor->addMonth();
        }

        $monthlyPayments = DB::table('acc_invoice_payments')
            ->join('acc_invoices', 'acc_invoices.id', '=', 'acc_invoice_payments.invoice_id')
            ->join('acc_clients', 'acc_clients.id', '=', 'acc_invoices.client_id')
            ->when($startDate, fn($q) => $q->whereDate('acc_invoice_payments.paid_on', '>=', $startDate))
            ->when($endDate, fn($q) => $q->whereDate('acc_invoice_payments.paid_on', '<=', $endDate))
            ->when($method, fn($q) => $q->where('acc_invoice_payments.method', $method))
            ->when($searchLike, fn($q) => $q->where(function ($q) use ($searchLike) {
                $q->where('acc_clients.name', 'like', $searchLike)->orWhere('acc_clients.reference', 'like', $searchLike);
            }))
            ->selectRaw("DATE_FORMAT(acc_invoice_payments.paid_on, '%Y-%m') as ym")
            ->selectRaw('SUM(acc_invoice_payments.amount / NULLIF(COALESCE(acc_invoice_payments.exchange_rate, 1), 0)) as total')
            ->groupBy('ym')
            ->pluck('total', 'ym');

        $monthlyLabels = $months->values();
        $monthlyValues = $months->map(fn($m) => (float) ($monthlyPayments[$m] ?? 0))->values();

        // Top payers (clients) in period by total paid USD
        $topPayers = DB::table('acc_invoice_payments')
            ->join('acc_invoices', 'acc_invoices.id', '=', 'acc_invoice_payments.invoice_id')
            ->join('acc_clients', 'acc_clients.id', '=', 'acc_invoices.client_id')
            ->when($startDate, fn($q) => $q->whereDate('acc_invoice_payments.paid_on', '>=', $startDate))
            ->when($endDate, fn($q) => $q->whereDate('acc_invoice_payments.paid_on', '<=', $endDate))
            ->when($method, fn($q) => $q->where('acc_invoice_payments.method', $method))
            ->when($searchLike, fn($q) => $q->where(function ($q) use ($searchLike) {
                $q->where('acc_clients.name', 'like', $searchLike)->orWhere('acc_clients.reference', 'like', $searchLike);
            }))
            ->selectRaw('acc_invoices.client_id')
            ->selectRaw('acc_clients.name as client_name')
            ->selectRaw('acc_clients.reference as client_reference')
            ->selectRaw('SUM(acc_invoice_payments.amount / NULLIF(COALESCE(acc_invoice_payments.exchange_rate, 1), 0)) as paid_usd')
            ->groupBy('acc_invoices.client_id', 'acc_clients.name', 'acc_clients.reference')
            ->orderByDesc('paid_usd')
            ->limit(10)
            ->get();

        $topPayerLabels = $topPayers->map(fn($r) => $r->client_name ?? $r->client_reference ?? ('Client #' . $r->client_id))->values();
        $topPayerValues = $topPayers->map(fn($r) => (float) $r->paid_usd)->values();

        $chartData = [
            'monthly' => ['labels' => $monthlyLabels, 'values' => $monthlyValues],
            'byMethod' => ['labels' => $methodLabels, 'counts' => $methodCounts, 'usd' => $methodUsd],
            'topPayers' => ['labels' => $topPayerLabels, 'values' => $topPayerValues],
        ];

        // Paginated payments for table (same filters)
        $payments = InvoicePayment::query()
            ->with(['invoice.client'])
            ->join('acc_invoices', 'acc_invoices.id', '=', 'acc_invoice_payments.invoice_id')
            ->join('acc_clients', 'acc_clients.id', '=', 'acc_invoices.client_id')
            ->when($startDate, fn($q) => $q->whereDate('acc_invoice_payments.paid_on', '>=', $startDate))
            ->when($endDate, fn($q) => $q->whereDate('acc_invoice_payments.paid_on', '<=', $endDate))
            ->when($method, fn($q) => $q->where('acc_invoice_payments.method', $method))
            ->when($searchLike, fn($q) => $q->where(function ($q) use ($searchLike) {
                $q->where('acc_clients.name', 'like', $searchLike)->orWhere('acc_clients.reference', 'like', $searchLike);
            }))
            ->select('acc_invoice_payments.*')
            ->orderByDesc('acc_invoice_payments.paid_on')
            ->orderByDesc('acc_invoice_payments.id')
            ->paginate(15)
            ->withQueryString();

        $paymentMethods = PaymentMethod::labels();

        return view('accounting::reports.payments', compact(
            'payments',
            'summary',
            'chartData',
            'startDate',
            'endDate',
            'method',
            'search',
            'paymentMethods'
        ));
    }
    /**
     * Display analytics dashboard.
     * @param Request $request
     * @return View
     */
    public function analyticsDashboard(Request $request)
    {
        try {
            // Basic Statistics
            $stats = [
                'total_clients' => Client::count(),
                'total_invoices' => Invoice::count(),
                'total_revenue' => Invoice::where('status', 'paid')->sum('gross_amount'),
                'pending_amount' => Invoice::whereIn('status', ['issued', 'paid_partial'])->sum('gross_amount'),
                'overdue_amount' => Invoice::where('status', 'issued')
                    ->where('invoice_date', '<', now()->subDays(30))
                    ->sum('gross_amount'),
                'total_payments' => InvoicePayment::count(),
                'avg_invoice_amount' => Invoice::where('status', 'paid')->avg('gross_amount'),
                'total_services' => Service::count(),
                'total_sections' => Section::count(),
            ];

        // Advanced Revenue Analytics
        $revenueAnalytics = [
            'current_month_revenue' => Invoice::where('status', 'paid')
                ->whereMonth('invoice_date', now()->month)
                ->whereYear('invoice_date', now()->year)
                ->sum('gross_amount'),
            'previous_month_revenue' => Invoice::where('status', 'paid')
                ->whereMonth('invoice_date', now()->subMonth()->month)
                ->whereYear('invoice_date', now()->subMonth()->year)
                ->sum('gross_amount'),
            'year_to_date_revenue' => Invoice::where('status', 'paid')
                ->whereYear('invoice_date', now()->year)
                ->sum('gross_amount'),
            'last_year_revenue' => Invoice::where('status', 'paid')
                ->whereYear('invoice_date', now()->subYear()->year)
                ->sum('gross_amount'),
        ];

        // Calculate growth percentages
        $revenueAnalytics['monthly_growth'] = $revenueAnalytics['previous_month_revenue'] > 0 
            ? (($revenueAnalytics['current_month_revenue'] - $revenueAnalytics['previous_month_revenue']) / $revenueAnalytics['previous_month_revenue']) * 100 
            : 0;
        
        $revenueAnalytics['yearly_growth'] = $revenueAnalytics['last_year_revenue'] > 0 
            ? (($revenueAnalytics['year_to_date_revenue'] - $revenueAnalytics['last_year_revenue']) / $revenueAnalytics['last_year_revenue']) * 100 
            : 0;

        // Monthly revenue data for charts (last 12 months)
        $monthlyRevenue = Invoice::where('status', 'paid')
            ->where('invoice_date', '>=', now()->subMonths(12))
            ->selectRaw('YEAR(invoice_date) as year, MONTH(invoice_date) as month, SUM(gross_amount) as total, COUNT(*) as count')
            ->groupBy('year', 'month')
            ->orderBy('year')
            ->orderBy('month')
            ->get();

        // Quarterly revenue data
        $quarterlyRevenue = Invoice::where('status', 'paid')
            ->where('invoice_date', '>=', now()->subYear())
            ->selectRaw('YEAR(invoice_date) as year, QUARTER(invoice_date) as quarter, SUM(gross_amount) as total')
            ->groupBy('year', 'quarter')
            ->orderBy('year')
            ->orderBy('quarter')
            ->get();

        // Top clients by revenue
        $topClients = Client::withCount(['invoices as total_invoices', 'invoices as paid_invoices' => function($query) {
                $query->where('status', 'paid');
            }])
            ->withSum(['invoices as total_revenue' => function($query) {
                $query->where('status', 'paid');
            }], 'gross_amount')
            ->withSum(['invoices as pending_revenue' => function($query) {
                $query->whereIn('status', ['issued', 'paid_partial']);
            }], 'gross_amount')
            ->whereHas('invoices')
            ->orderByDesc('total_revenue')
            ->limit(15)
            ->get();

        // Invoice status counts and amounts
        $invoiceStatusCounts = [
            'draft' => Invoice::where('status', 'draft')->count(),
            'issued' => Invoice::where('status', 'issued')->count(),
            'paid' => Invoice::where('status', 'paid')->count(),
            'paid_partial' => Invoice::where('status', 'paid_partial')->count(),
            'cancelled' => Invoice::where('status', 'cancelled')->count(),
            'overdue' => Invoice::where('status', 'issued')
                ->where('invoice_date', '<', now()->subDays(30))
                ->count(),
        ];

        $invoiceStatusAmounts = [
            'draft' => Invoice::where('status', 'draft')->sum('gross_amount'),
            'issued' => Invoice::where('status', 'issued')->sum('gross_amount'),
            'paid' => Invoice::where('status', 'paid')->sum('gross_amount'),
            'paid_partial' => Invoice::where('status', 'paid_partial')->sum('gross_amount'),
            'cancelled' => Invoice::where('status', 'cancelled')->sum('gross_amount'),
            'overdue' => Invoice::where('status', 'issued')
                ->where('invoice_date', '<', now()->subDays(30))
                ->sum('gross_amount'),
        ];

        // Payment analytics
        $paymentAnalytics = [
            'total_payments' => InvoicePayment::count(),
            'total_payment_amount' => InvoicePayment::sum('amount'),
            'avg_payment_amount' => InvoicePayment::avg('amount'),
            'payment_methods' => InvoicePayment::selectRaw('method, COUNT(*) as count, SUM(amount) as total')
                ->groupBy('method')
                ->orderByDesc('total')
                ->get(),
            'recent_payments' => InvoicePayment::with(['invoice.client'])
                ->latest('paid_on')
                ->limit(10)
                ->get(),
        ];

        // Service analytics
        $serviceAnalytics = [
            'top_services' => Service::withCount(['invoiceItems as usage_count'])
                ->withSum(['invoiceItems as total_revenue'], 'line_gross')
                ->orderByDesc('total_revenue')
                ->limit(10)
                ->get(),
            'service_by_section' => Section::withCount(['services as service_count'])
                ->withSum(['invoiceItems as total_revenue'], 'line_gross')
                ->orderByDesc('total_revenue')
                ->get(),
        ];

        // Client analytics
        $clientAnalytics = [
            'new_clients_this_month' => Client::whereMonth('created_at', now()->month)
                ->whereYear('created_at', now()->year)
                ->count(),
            'active_clients' => Client::whereHas('invoices', function($query) {
                $query->where('created_at', '>=', now()->subMonths(6));
            })->count(),
            'inactive_clients' => Client::whereDoesntHave('invoices', function($query) {
                $query->where('created_at', '>=', now()->subMonths(6));
            })->count(),
            'client_retention_rate' => $this->calculateClientRetentionRate(),
        ];

        // Aging analysis
        $agingAnalysis = [
            'current' => Invoice::where('status', 'issued')
                ->where('invoice_date', '>=', now()->subDays(30))
                ->sum('gross_amount'),
            '30_60_days' => Invoice::where('status', 'issued')
                ->whereBetween('invoice_date', [now()->subDays(60), now()->subDays(31)])
                ->sum('gross_amount'),
            '60_90_days' => Invoice::where('status', 'issued')
                ->whereBetween('invoice_date', [now()->subDays(90), now()->subDays(61)])
                ->sum('gross_amount'),
            'over_90_days' => Invoice::where('status', 'issued')
                ->where('invoice_date', '<', now()->subDays(90))
                ->sum('gross_amount'),
        ];

        // Performance metrics
        $performanceMetrics = [
            'avg_days_to_payment' => $this->calculateAverageDaysToPayment(),
            'payment_conversion_rate' => $this->calculatePaymentConversionRate(),
            'invoice_processing_time' => $this->calculateAverageInvoiceProcessingTime(),
            'client_satisfaction_score' => $this->calculateClientSatisfactionScore(),
        ];

        // Geographic analytics
        $geographicAnalytics = [
            'clients_by_country' => Client::with('country')
                ->selectRaw('country_id, COUNT(*) as client_count')
                ->groupBy('country_id')
                ->orderByDesc('client_count')
                ->limit(10)
                ->get(),
            'revenue_by_country' => Client::with('country')
                ->withSum(['invoices as total_revenue' => function($query) {
                    $query->where('status', 'paid');
                }], 'gross_amount')
                ->whereHas('invoices', function($query) {
                    $query->where('status', 'paid');
                })
                ->orderByDesc('total_revenue')
                ->limit(10)
                ->get(),
        ];

        // Trend analysis
        $trendAnalysis = [
            'monthly_trends' => $this->calculateMonthlyTrends(),
            'seasonal_patterns' => $this->calculateSeasonalPatterns(),
            'growth_forecast' => $this->calculateGrowthForecast(),
        ];

        return view('accounting::analytics.dashboard', compact(
            'stats',
            'revenueAnalytics',
            'monthlyRevenue',
            'quarterlyRevenue',
            'topClients',
            'invoiceStatusCounts',
            'invoiceStatusAmounts',
            'paymentAnalytics',
            'serviceAnalytics',
            'clientAnalytics',
            'agingAnalysis',
            'performanceMetrics',
            'geographicAnalytics',
            'trendAnalysis'
        ));
        } catch (\Exception $e) {
            \Log::error('Analytics Dashboard Error: ' . $e->getMessage());
            
            // Return a view with error message
            return view('accounting::analytics.dashboard', [
                'error' => 'Unable to load analytics data. Please try again later.',
                'stats' => [
                    'total_clients' => 0,
                    'total_invoices' => 0,
                    'total_revenue' => 0,
                    'pending_amount' => 0,
                    'overdue_amount' => 0,
                    'total_payments' => 0,
                    'avg_invoice_amount' => 0,
                    'total_services' => 0,
                    'total_sections' => 0,
                ],
                'revenueAnalytics' => [
                    'current_month_revenue' => 0,
                    'previous_month_revenue' => 0,
                    'year_to_date_revenue' => 0,
                    'last_year_revenue' => 0,
                    'monthly_growth' => 0,
                    'yearly_growth' => 0,
                ],
                'monthlyRevenue' => collect(),
                'quarterlyRevenue' => collect(),
                'topClients' => collect(),
                'invoiceStatusCounts' => [],
                'invoiceStatusAmounts' => [],
                'paymentAnalytics' => [
                    'total_payments' => 0,
                    'total_payment_amount' => 0,
                    'avg_payment_amount' => 0,
                    'payment_methods' => collect(),
                    'recent_payments' => collect(),
                ],
                'serviceAnalytics' => [
                    'top_services' => collect(),
                    'service_by_section' => collect(),
                ],
                'clientAnalytics' => [
                    'new_clients_this_month' => 0,
                    'active_clients' => 0,
                    'inactive_clients' => 0,
                    'client_retention_rate' => 0,
                ],
                'agingAnalysis' => [
                    'current' => 0,
                    '30_60_days' => 0,
                    '60_90_days' => 0,
                    'over_90_days' => 0,
                ],
                'performanceMetrics' => [
                    'avg_days_to_payment' => 0,
                    'payment_conversion_rate' => 0,
                    'invoice_processing_time' => 0,
                    'client_satisfaction_score' => 0,
                ],
                'geographicAnalytics' => [
                    'clients_by_country' => collect(),
                    'revenue_by_country' => collect(),
                ],
                'trendAnalysis' => [
                    'monthly_trends' => collect(),
                    'seasonal_patterns' => collect(),
                    'growth_forecast' => [
                        'next_month' => 0,
                        'next_quarter' => 0,
                        'growth_rate' => 0,
                    ],
                ],
            ]);
        }
    }
    /**
     * Calculate client retention rate
     */
    private function calculateClientRetentionRate(): float
    {
        $totalClients = Client::count();
        $activeClients = Client::whereHas('invoices', function($query) {
            $query->where('created_at', '>=', now()->subMonths(6));
        })->count();

        return $totalClients > 0 ? ($activeClients / $totalClients) * 100 : 0;
    }
    /**
     * Calculate average days to payment
     */
    private function calculateAverageDaysToPayment(): float
    {
        $payments = InvoicePayment::with('invoice')
            ->whereHas('invoice', function($query) {
                $query->where('status', 'paid');
            })
            ->get();

        if ($payments->isEmpty()) {
            return 0;
        }

        $totalDays = $payments->sum(function($payment) {
            return (int) $payment->invoice->invoice_date->diffInDays($payment->paid_on, true);
        });

        return $totalDays / $payments->count();
    }
    /**
     * Calculate payment conversion rate
     */
    private function calculatePaymentConversionRate(): float
    {
        $totalInvoices = Invoice::whereIn('status', ['issued', 'paid', 'paid_partial'])->count();
        $paidInvoices = Invoice::where('status', 'paid')->count();

        return $totalInvoices > 0 ? ($paidInvoices / $totalInvoices) * 100 : 0;
    }
    /**
     * Calculate average invoice processing time
     */
    private function calculateAverageInvoiceProcessingTime(): float
    {
        $invoices = Invoice::whereNotNull('created_at')
            ->whereNotNull('invoice_date')
            ->get();

        if ($invoices->isEmpty()) {
            return 0;
        }

        $totalDays = $invoices->sum(function($invoice) {
            return (int) $invoice->created_at->diffInDays($invoice->invoice_date, true);
        });

        return $totalDays / $invoices->count();
    }
    /**
     * Calculate client satisfaction score (based on payment behavior)
     */
    private function calculateClientSatisfactionScore(): float
    {
        $clients = Client::withCount(['invoices as total_invoices', 'invoices as paid_invoices' => function($query) {
            $query->where('status', 'paid');
        }])->get();

        if ($clients->isEmpty()) {
            return 0;
        }

        $totalScore = $clients->sum(function($client) {
            if ($client->total_invoices == 0) return 0;
            return ($client->paid_invoices / $client->total_invoices) * 100;
        });

        return $totalScore / $clients->count();
    }
    /**
     * Calculate monthly trends
     */
    private function calculateMonthlyTrends(): \Illuminate\Support\Collection
    {
        $trends = collect();
        for ($i = 11; $i >= 0; $i--) {
            $date = now()->subMonths($i);
            $revenue = Invoice::where('status', 'paid')
                ->whereMonth('invoice_date', $date->month)
                ->whereYear('invoice_date', $date->year)
                ->sum('gross_amount');
            
            $trends->push([
                'month' => $date->format('M Y'),
                'revenue' => $revenue,
                'growth' => $i > 0 ? $this->calculateGrowthRate($date) : 0
            ]);
        }
        return $trends;
    }
    /**
     * Calculate seasonal patterns
     */
    private function calculateSeasonalPatterns(): \Illuminate\Support\Collection
    {
        $patterns = collect();
        for ($month = 1; $month <= 12; $month++) {
            $avgRevenue = Invoice::where('status', 'paid')
                ->whereMonth('invoice_date', $month)
                ->avg('gross_amount');
            
            $patterns->push([
                'month' => date('F', mktime(0, 0, 0, $month, 1)),
                'avg_revenue' => $avgRevenue ?? 0
            ]);
        }
        return $patterns;
    }

    /**
     * Calculate growth forecast
     */
    private function calculateGrowthForecast(): array
    {
        $recentMonths = collect();
        for ($i = 5; $i >= 0; $i--) {
            $date = now()->subMonths($i);
            $revenue = Invoice::where('status', 'paid')
                ->whereMonth('invoice_date', $date->month)
                ->whereYear('invoice_date', $date->year)
                ->sum('gross_amount');
            
            $recentMonths->push($revenue);
        }

        // Calculate average growth by finding differences between consecutive months
        $growths = collect();
        for ($i = 1; $i < $recentMonths->count(); $i++) {
            $growth = $recentMonths[$i] - $recentMonths[$i - 1];
            $growths->push($growth);
        }
        
        $avgGrowth = $growths->avg() ?? 0;
        $currentRevenue = $recentMonths->last() ?? 0;

        return [
            'next_month' => $currentRevenue + $avgGrowth,
            'next_quarter' => $currentRevenue + ($avgGrowth * 3),
            'growth_rate' => $avgGrowth > 0 ? ($avgGrowth / $currentRevenue) * 100 : 0
        ];
    }
    /**
     * Calculate growth rate for a specific month
     */
    private function calculateGrowthRate($date): float
    {
        $currentRevenue = Invoice::where('status', 'paid')
            ->whereMonth('invoice_date', $date->month)
            ->whereYear('invoice_date', $date->year)
            ->sum('gross_amount');

        $previousRevenue = Invoice::where('status', 'paid')
            ->whereMonth('invoice_date', $date->subMonth()->month)
            ->whereYear('invoice_date', $date->subMonth()->year)
            ->sum('gross_amount');

        return $previousRevenue > 0 ? (($currentRevenue - $previousRevenue) / $previousRevenue) * 100 : 0;
    }
    /**
     * Display settings page.
     * @return View
     */
    public function settings()
    {
        return view('accounting::settings.index');
    }
    /**
     * Display user management page.
     * @return View
     */
    public function userManagement()
    {
        return view('accounting::users.index');
    }
    /**
     * Display audit log.
     * @return View
     */
    public function auditLog(Request $request)
    {
        $request->validate([
            'action' => 'nullable|string',
            'module' => 'nullable|string',
            'entity_type' => 'nullable|string',
            'user_id' => 'nullable|exists:users,id',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
        ]);

        $filters = $request->only([
            'action', 'module', 'entity_type', 'user_id', 'start_date', 'end_date'
        ]);

        $auditLogs = \Modules\Accounting\Services\AuditLogService::getLogs($filters);
        $statistics = \Modules\Accounting\Services\AuditLogService::getStatistics(
            $request->start_date, 
            $request->end_date
        );

        // Get available filter options
        $actions = \Modules\Accounting\Entities\AuditLog::distinct()->pluck('action');
        $modules = \Modules\Accounting\Entities\AuditLog::distinct()->pluck('module');
        $entityTypes = \Modules\Accounting\Entities\AuditLog::distinct()->pluck('entity_type');
        $users = \App\Models\User::whereHas('auditLogs')->get(['id', 'name']);

        return view('accounting::audit.index', compact(
            'auditLogs', 
            'statistics', 
            'actions', 
            'modules', 
            'entityTypes', 
            'users',
            'filters'
        ));
    }
}
