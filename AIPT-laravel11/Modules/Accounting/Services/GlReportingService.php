<?php

namespace Modules\Accounting\Services;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\Accounting\Entities\GlAccount;
use Modules\Accounting\Entities\JournalEntry;
use Modules\Accounting\Entities\JournalLine;

/**
 * Trial balance, balance sheet, and P/L from posted journal lines (Phase 3 GL).
 */
class GlReportingService
{
    /**
     * Period activity: sums per GL account (only posted journals).
     *
     * @return Collection<int, object{account: GlAccount, debit: string, credit: string, net_dc: float}>
     */
    public function trialBalance(Carbon $from, Carbon $to, ?int $issuerBranchId = null): Collection
    {
        $q = JournalLine::query()
            ->select('acc_journal_lines.gl_account_id')
            ->selectRaw('SUM(acc_journal_lines.debit) as sum_debit')
            ->selectRaw('SUM(acc_journal_lines.credit) as sum_credit')
            ->join('acc_journal_entries', 'acc_journal_lines.journal_entry_id', '=', 'acc_journal_entries.id')
            ->join('acc_gl_accounts', 'acc_journal_lines.gl_account_id', '=', 'acc_gl_accounts.id')
            ->where('acc_journal_entries.status', JournalEntry::STATUS_POSTED)
            ->whereBetween('acc_journal_entries.entry_date', [$from->toDateString(), $to->toDateString()])
            ->where('acc_gl_accounts.is_active', true);

        if ($issuerBranchId !== null) {
            $q->where('acc_journal_entries.issuer_branch_id', $issuerBranchId);
        }

        $rows = $q->groupBy('acc_journal_lines.gl_account_id')
            ->orderBy('acc_journal_lines.gl_account_id')
            ->get();

        $accounts = GlAccount::whereIn('id', $rows->pluck('gl_account_id'))->orderBy('code')->get()->keyBy('id');

        return $rows->map(function ($r) use ($accounts) {
            $acc = $accounts->get($r->gl_account_id);
            $debit = (float) $r->sum_debit;
            $credit = (float) $r->sum_credit;
            $net = $debit - $credit;

            return (object) [
                'account' => $acc,
                'debit' => $debit,
                'credit' => $credit,
                'net_dc' => $net,
                'debit_balance' => $net >= 0 ? $net : 0.0,
                'credit_balance' => $net < 0 ? abs($net) : 0.0,
            ];
        })->filter(fn ($r) => $r->debit > 0 || $r->credit > 0)->values();
    }

    /**
     * Cumulative balance per account: SUM(debit) - SUM(credit) for entries <= asOf.
     */
    public function accountNetBalance(int $glAccountId, Carbon $asOf, ?int $issuerBranchId = null): float
    {
        $q = JournalLine::query()
            ->join('acc_journal_entries', 'acc_journal_lines.journal_entry_id', '=', 'acc_journal_entries.id')
            ->where('acc_journal_entries.status', JournalEntry::STATUS_POSTED)
            ->whereDate('acc_journal_entries.entry_date', '<=', $asOf)
            ->where('acc_journal_lines.gl_account_id', $glAccountId);

        if ($issuerBranchId !== null) {
            $q->where('acc_journal_entries.issuer_branch_id', $issuerBranchId);
        }

        $sums = $q->selectRaw('COALESCE(SUM(acc_journal_lines.debit),0) as d, COALESCE(SUM(acc_journal_lines.credit),0) as c')->first();

        return (float) $sums->d - (float) $sums->c;
    }

    /**
     * Balance sheet: assets, liabilities, equity using cumulative balances as of date.
     *
     * @return array{assets: array, liabilities: array, equity: array, total_assets: float, total_liabilities: float, total_equity: float, imbalance: float}
     */
    public function balanceSheet(Carbon $asOf, ?int $issuerBranchId = null): array
    {
        $accounts = GlAccount::where('is_active', true)->orderBy('code')->get();

        $assets = [];
        $liabilities = [];
        $equity = [];
        $totalAssets = 0.0;
        $totalLiabilities = 0.0;
        $totalEquity = 0.0;

        foreach ($accounts as $acc) {
            $net = $this->accountNetBalance($acc->id, $asOf, $issuerBranchId);
            if (abs($net) < 0.00001) {
                continue;
            }

            $row = ['label' => $acc->code.' — '.$acc->name, 'amount' => abs($net), 'raw_net' => $net];

            if ($acc->type === GlAccount::TYPE_ASSET) {
                $amt = $net >= 0 ? $net : -$net;
                $row['amount'] = $amt;
                $assets[] = $row;
                $totalAssets += $amt;
            } elseif ($acc->type === GlAccount::TYPE_LIABILITY) {
                $amt = $net <= 0 ? abs($net) : $net;
                $row['amount'] = $amt;
                $liabilities[] = $row;
                $totalLiabilities += $amt;
            } elseif ($acc->type === GlAccount::TYPE_EQUITY) {
                $amt = $net <= 0 ? abs($net) : $net;
                $row['amount'] = $amt;
                $equity[] = $row;
                $totalEquity += $amt;
            }
        }

        $imbalance = $totalAssets - ($totalLiabilities + $totalEquity);

        return [
            'assets' => $assets,
            'liabilities' => $liabilities,
            'equity' => $equity,
            'total_assets' => $totalAssets,
            'total_liabilities' => $totalLiabilities,
            'total_equity' => $totalEquity,
            'imbalance' => $imbalance,
        ];
    }

    /**
     * Profit & loss for period from revenue/expense account activity.
     *
     * @return array{revenue_lines: array, expense_lines: array, total_revenue: float, total_expenses: float, net_income: float}
     */
    public function profitLoss(Carbon $from, Carbon $to, ?int $issuerBranchId = null): array
    {
        $q = JournalLine::query()
            ->select('acc_journal_lines.gl_account_id')
            ->selectRaw('SUM(acc_journal_lines.debit) as sum_debit')
            ->selectRaw('SUM(acc_journal_lines.credit) as sum_credit')
            ->join('acc_journal_entries', 'acc_journal_lines.journal_entry_id', '=', 'acc_journal_entries.id')
            ->join('acc_gl_accounts', 'acc_journal_lines.gl_account_id', '=', 'acc_gl_accounts.id')
            ->where('acc_journal_entries.status', JournalEntry::STATUS_POSTED)
            ->whereBetween('acc_journal_entries.entry_date', [$from->toDateString(), $to->toDateString()])
            ->whereIn('acc_gl_accounts.type', [GlAccount::TYPE_REVENUE, GlAccount::TYPE_EXPENSE])
            ->where('acc_gl_accounts.is_active', true);

        if ($issuerBranchId !== null) {
            $q->where('acc_journal_entries.issuer_branch_id', $issuerBranchId);
        }

        $rows = $q->groupBy('acc_journal_lines.gl_account_id')->get();
        $accounts = GlAccount::whereIn('id', $rows->pluck('gl_account_id'))->get()->keyBy('id');

        $revenueLines = [];
        $expenseLines = [];
        $totalRevenue = 0.0;
        $totalExpenses = 0.0;

        foreach ($rows as $r) {
            $acc = $accounts->get($r->gl_account_id);
            if (! $acc) {
                continue;
            }
            $debit = (float) $r->sum_debit;
            $credit = (float) $r->sum_credit;

            if ($acc->type === GlAccount::TYPE_REVENUE) {
                $amount = $credit - $debit;
                $revenueLines[] = ['label' => $acc->code.' — '.$acc->name, 'amount' => $amount];
                $totalRevenue += $amount;
            } else {
                $amount = $debit - $credit;
                $expenseLines[] = ['label' => $acc->code.' — '.$acc->name, 'amount' => $amount];
                $totalExpenses += $amount;
            }
        }

        return [
            'revenue_lines' => $revenueLines,
            'expense_lines' => $expenseLines,
            'total_revenue' => $totalRevenue,
            'total_expenses' => $totalExpenses,
            'net_income' => $totalRevenue - $totalExpenses,
        ];
    }

    public function hasPostedJournals(): bool
    {
        return JournalEntry::where('status', JournalEntry::STATUS_POSTED)->exists();
    }
}
