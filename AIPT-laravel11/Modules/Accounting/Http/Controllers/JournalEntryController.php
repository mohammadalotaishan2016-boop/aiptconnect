<?php

namespace Modules\Accounting\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;
use Modules\Accounting\Entities\FiscalPeriod;
use Modules\Accounting\Entities\GlAccount;
use Modules\Accounting\Entities\IssuerBranch;
use Modules\Accounting\Entities\JournalEntry;
use Modules\Accounting\Services\JournalEntryService;
use RuntimeException;

class JournalEntryController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:accounting.journal-entries.view', ['only' => ['index']]);
        $this->middleware('permission:accounting.journal-entries.create', ['only' => ['create', 'store']]);
    }

    public function index(Request $request): View
    {
        $q = JournalEntry::with(['fiscalPeriod', 'issuerBranch', 'lines.glAccount'])
            ->orderByDesc('entry_date')
            ->orderByDesc('id');

        if ($request->filled('issuer_branch_id')) {
            $q->where('issuer_branch_id', (int) $request->issuer_branch_id);
        }

        $entries = $q->paginate(25)->withQueryString();
        $branches = IssuerBranch::orderBy('name')->get();

        return view('accounting::journal_entries.index', compact('entries', 'branches'));
    }

    public function create(): View
    {
        $periods = FiscalPeriod::orderByDesc('start_date')->get();
        $accounts = GlAccount::where('is_active', true)->orderBy('code')->get();
        $branches = IssuerBranch::orderBy('name')->get();

        return view('accounting::journal_entries.create', compact('periods', 'accounts', 'branches'));
    }

    public function store(Request $request, JournalEntryService $journalService): RedirectResponse
    {
        $validated = $request->validate([
            'fiscal_period_id' => 'nullable|exists:acc_fiscal_periods,id',
            'entry_date' => 'required|date',
            'reference' => 'nullable|string|max:64',
            'description' => 'nullable|string|max:512',
            'issuer_branch_id' => 'nullable|exists:acc_issuer_branches,id',
            'lines' => 'required|array|min:2',
            'lines.*.gl_account_id' => 'required|exists:acc_gl_accounts,id',
            'lines.*.memo' => 'nullable|string|max:512',
            'lines.*.debit' => 'nullable|numeric|min:0',
            'lines.*.credit' => 'nullable|numeric|min:0',
        ]);

        $lines = [];
        foreach ($validated['lines'] as $ln) {
            $d = round((float) ($ln['debit'] ?? 0), 2);
            $c = round((float) ($ln['credit'] ?? 0), 2);
            if ($d <= 0 && $c <= 0) {
                continue;
            }
            $lines[] = [
                'gl_account_id' => (int) $ln['gl_account_id'],
                'memo' => $ln['memo'] ?? null,
                'debit' => $d,
                'credit' => $c,
            ];
        }

        if (count($lines) < 2) {
            return back()->withInput()->withErrors(['lines' => 'At least two lines with a debit or credit amount are required.']);
        }

        try {
            $journalService->createAndPost(
                [
                    'fiscal_period_id' => $validated['fiscal_period_id'] ?? null,
                    'entry_date' => $validated['entry_date'],
                    'reference' => $validated['reference'] ?? null,
                    'description' => $validated['description'] ?? null,
                    'source_type' => 'manual',
                    'issuer_branch_id' => $validated['issuer_branch_id'] ?? null,
                ],
                $lines
            );
        } catch (RuntimeException $e) {
            return back()->withInput()->withErrors(['lines' => $e->getMessage()]);
        }

        return redirect()->route('accounting.journal_entries.index')->with('success', 'Journal entry posted.');
    }
}
