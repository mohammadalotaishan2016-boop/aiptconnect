<?php

namespace Modules\ClientPortal\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Modules\Accounting\Entities\Statement;
use Modules\ClientPortal\Entities\PortalActivityLog;
use Symfony\Component\HttpFoundation\Response;

class AccountingStatementsController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:client');
    }

    /**
     * List accessible accounting statements.
     */
    public function index(Request $request)
    {
        $client = Auth::guard('client')->user();

        PortalActivityLog::logActivity($client->id, 'view_accounting_statements', 'Viewed accounting statements list');

        $accClientIds = $client->accountingAccess()->pluck('department_client_id')->map(fn ($v) => (int) $v)->all();

        $perPage = (int) $request->input('per_page', 15) ?: 15;
        $perPage = min(max($perPage, 5), 100);

        $query = Statement::query()
            ->with(['client', 'country'])
            ->withCount('statementLines')
            ->withSum('statementLines as total_fees_sum', 'total_fees')
            ->whereIn('client_id', $accClientIds)
            ->orderByDesc('id');

        // Search by statement id
        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            if (ctype_digit($search)) {
                $query->where('id', (int) $search);
            }
        }

        $statements = $query->paginate($perPage)->withQueryString();

        return view('clientportal::accounting.statements.index', [
            'client' => $client,
            'statements' => $statements,
        ]);
    }

    /**
     * Show a statement with its lines (portal-authorized).
     */
    public function show(int $id)
    {
        $client = Auth::guard('client')->user();

        $statement = Statement::with(['client', 'country'])
            ->findOrFail($id);

        $accClientIds = $client->accountingAccess()->pluck('department_client_id')->map(fn ($v) => (int) $v)->all();
        if (!in_array((int) $statement->client_id, $accClientIds, true)) {
            abort(403, 'You do not have access to this statement.');
        }

        $lines = $statement->statementLines()
            ->with('invoice')
            ->orderBy('date')
            ->orderBy('line_no')
            ->get();

        PortalActivityLog::logActivity(
            $client->id,
            'view_accounting_statement',
            "Viewed accounting statement: {$statement->id}",
            'accounting_statement',
            $statement->id
        );

        return view('clientportal::accounting.statements.show', [
            'client' => $client,
            'statement' => $statement,
            'lines' => $lines,
        ]);
    }

    /**
     * Download ATB PDF export for a statement (portal-authorized).
     */
    public function exportAtbPdf(int $id): Response
    {
        $client = Auth::guard('client')->user();

        $statement = Statement::with(['client', 'country', 'statementLines.invoice.client'])->findOrFail($id);

        // Authorize: statement must belong to one of the accounting client IDs mapped to this portal client
        $accClientIds = $client->accountingAccess()->pluck('department_client_id')->map(fn ($v) => (int) $v)->all();
        if (!in_array((int) $statement->client_id, $accClientIds, true)) {
            abort(403, 'You do not have access to this statement.');
        }

        PortalActivityLog::logActivity(
            $client->id,
            'download_accounting_statement_atb_pdf',
            "Downloaded ATB PDF for statement: {$statement->id}",
            'accounting_statement',
            $statement->id
        );

        $html = view('accounting::statements.export-atb-pdf', compact('statement'))->render();
        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadHTML($html)->setPaper('A4', 'portrait');
        $filename = 'ATB_Statement_' . $statement->id . '_' . date('Y-m-d_H-i-s') . '.pdf';

        return $pdf->download($filename);
    }
}

