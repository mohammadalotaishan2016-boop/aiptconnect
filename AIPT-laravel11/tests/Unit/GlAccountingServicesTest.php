<?php

namespace Tests\Unit;

use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Modules\Accounting\Entities\FiscalPeriod;
use Modules\Accounting\Entities\GlAccount;
use Modules\Accounting\Entities\JournalEntry;
use Modules\Accounting\Services\GlReportingService;
use Modules\Accounting\Services\JournalEntryService;
use RuntimeException;
use Tests\TestCase;

/**
 * Phase 3 GL: journal posting and reporting services.
 *
 * Prerequisites (testing DB from phpunit.xml, e.g. aipt_testing):
 *
 *   php artisan migrate --path=Modules/Accounting/Database/Migrations/2026_02_17_600000_create_acc_issuer_branches_table.php --force
 *   php artisan migrate --path=Modules/Accounting/Database/Migrations/2026_04_18_100000_create_gl_core_tables.php --force
 *
 * Do not run full migrate:fresh inside this test class: DDL breaks DatabaseTransactions rollbacks.
 */
class GlAccountingServicesTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        if (! \Illuminate\Support\Facades\Schema::hasTable('acc_fiscal_periods')) {
            $this->markTestSkipped('GL tables missing. Run the issuer-branch and GL migrations against the testing database (see docblock).');
        }
    }

    private function seedPeriodAndAccounts(): array
    {
        $start = Carbon::parse('2026-04-01')->startOfMonth();
        $end = $start->copy()->endOfMonth();
        $u = substr(str_replace('.', '', uniqid('', true)), 0, 10);

        $period = FiscalPeriod::create([
            'name' => 'April 2026 '.$u,
            'year' => (int) $start->format('Y'),
            'month' => (int) $start->format('n'),
            'start_date' => $start->toDateString(),
            'end_date' => $end->toDateString(),
            'is_closed' => false,
        ]);

        $cash = GlAccount::create([
            'code' => 'C'.$u,
            'name' => 'Cash',
            'type' => GlAccount::TYPE_ASSET,
            'sort_order' => 10,
            'is_active' => true,
        ]);

        $revenue = GlAccount::create([
            'code' => 'R'.$u,
            'name' => 'Service Revenue',
            'type' => GlAccount::TYPE_REVENUE,
            'sort_order' => 50,
            'is_active' => true,
        ]);

        $expense = GlAccount::create([
            'code' => 'E'.$u,
            'name' => 'Expense',
            'type' => GlAccount::TYPE_EXPENSE,
            'sort_order' => 60,
            'is_active' => true,
        ]);

        return compact('period', 'cash', 'revenue', 'expense');
    }

    /** @test */
    public function journal_entry_service_posts_balanced_two_line_entry(): void
    {
        $a = $this->seedPeriodAndAccounts();
        $svc = app(JournalEntryService::class);

        $entry = $svc->createAndPost(
            [
                'fiscal_period_id' => $a['period']->id,
                'entry_date' => '2026-04-15',
                'reference' => 'TEST-1',
                'description' => 'Unit test entry',
                'source_type' => 'test',
                'issuer_branch_id' => null,
            ],
            [
                ['gl_account_id' => $a['cash']->id, 'debit' => 150.5, 'credit' => 0, 'memo' => 'dr'],
                ['gl_account_id' => $a['revenue']->id, 'debit' => 0, 'credit' => 150.5, 'memo' => 'cr'],
            ],
            null
        );

        $this->assertSame(JournalEntry::STATUS_POSTED, $entry->status);
        $this->assertCount(2, $entry->lines);
    }

    /** @test */
    public function journal_entry_service_rejects_unbalanced_journal(): void
    {
        $a = $this->seedPeriodAndAccounts();
        $svc = app(JournalEntryService::class);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('not balanced');

        $svc->createAndPost(
            [
                'fiscal_period_id' => $a['period']->id,
                'entry_date' => '2026-04-15',
                'source_type' => 'test',
            ],
            [
                ['gl_account_id' => $a['cash']->id, 'debit' => 100, 'credit' => 0],
                ['gl_account_id' => $a['revenue']->id, 'debit' => 0, 'credit' => 50],
            ],
            null
        );
    }

    /**
     * Single-line journals are rejected as unbalanced before the "minimum two lines" rule runs.
     *
     * @test
     */
    public function journal_entry_service_rejects_single_line_as_unbalanced(): void
    {
        $a = $this->seedPeriodAndAccounts();
        $svc = app(JournalEntryService::class);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('not balanced');

        $svc->createAndPost(
            [
                'fiscal_period_id' => $a['period']->id,
                'entry_date' => '2026-04-15',
                'source_type' => 'test',
            ],
            [
                ['gl_account_id' => $a['cash']->id, 'debit' => 100, 'credit' => 0],
            ],
            null
        );
    }

    /** @test */
    public function journal_entry_service_rejects_line_with_both_debit_and_credit(): void
    {
        $a = $this->seedPeriodAndAccounts();
        $svc = app(JournalEntryService::class);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('debit or credit');

        $svc->createAndPost(
            [
                'fiscal_period_id' => $a['period']->id,
                'entry_date' => '2026-04-15',
                'source_type' => 'test',
            ],
            [
                ['gl_account_id' => $a['cash']->id, 'debit' => 50, 'credit' => 50],
                ['gl_account_id' => $a['revenue']->id, 'debit' => 0, 'credit' => 100],
            ],
            null
        );
    }

    /** @test */
    public function gl_reporting_trial_balance_debits_equal_credits(): void
    {
        $a = $this->seedPeriodAndAccounts();
        app(JournalEntryService::class)->createAndPost(
            [
                'fiscal_period_id' => $a['period']->id,
                'entry_date' => '2026-04-10',
                'source_type' => 'test',
            ],
            [
                ['gl_account_id' => $a['cash']->id, 'debit' => 200, 'credit' => 0],
                ['gl_account_id' => $a['revenue']->id, 'debit' => 0, 'credit' => 200],
            ],
            null
        );

        $rep = app(GlReportingService::class);
        $from = Carbon::parse('2026-04-01');
        $to = Carbon::parse('2026-04-30');
        $rows = $rep->trialBalance($from, $to, null);

        $sumDr = (float) $rows->sum(fn ($r) => $r->debit);
        $sumCr = (float) $rows->sum(fn ($r) => $r->credit);
        $this->assertEqualsWithDelta($sumDr, $sumCr, 0.01);

        $cashRow = $rows->first(fn ($r) => $r->account && $r->account->id === $a['cash']->id);
        $revRow = $rows->first(fn ($r) => $r->account && $r->account->id === $a['revenue']->id);
        $this->assertNotNull($cashRow);
        $this->assertNotNull($revRow);
        $this->assertEqualsWithDelta(200.0, $cashRow->debit, 0.01);
        $this->assertEqualsWithDelta(200.0, $revRow->credit, 0.01);
    }

    /** @test */
    public function gl_reporting_profit_loss_matches_revenue_and_expense_activity(): void
    {
        $a = $this->seedPeriodAndAccounts();
        $j = app(JournalEntryService::class);
        $j->createAndPost(
            [
                'fiscal_period_id' => $a['period']->id,
                'entry_date' => '2026-04-12',
                'source_type' => 'test',
            ],
            [
                ['gl_account_id' => $a['cash']->id, 'debit' => 300, 'credit' => 0],
                ['gl_account_id' => $a['revenue']->id, 'debit' => 0, 'credit' => 300],
            ],
            null
        );
        $j->createAndPost(
            [
                'fiscal_period_id' => $a['period']->id,
                'entry_date' => '2026-04-12',
                'source_type' => 'test',
            ],
            [
                ['gl_account_id' => $a['expense']->id, 'debit' => 100, 'credit' => 0],
                ['gl_account_id' => $a['cash']->id, 'debit' => 0, 'credit' => 100],
            ],
            null
        );

        $rep = app(GlReportingService::class);
        $pl = $rep->profitLoss(Carbon::parse('2026-04-01'), Carbon::parse('2026-04-30'), null);

        $revLine = collect($pl['revenue_lines'])->first(fn ($l) => str_contains($l['label'], $a['revenue']->code));
        $expLine = collect($pl['expense_lines'])->first(fn ($l) => str_contains($l['label'], $a['expense']->code));
        $this->assertNotNull($revLine);
        $this->assertNotNull($expLine);
        $this->assertEqualsWithDelta(300.0, $revLine['amount'], 0.01);
        $this->assertEqualsWithDelta(100.0, $expLine['amount'], 0.01);
        $this->assertEqualsWithDelta(200.0, $revLine['amount'] - $expLine['amount'], 0.01);
    }

    /** @test */
    public function gl_reporting_has_posted_journals_reflects_database(): void
    {
        $rep = app(GlReportingService::class);

        $a = $this->seedPeriodAndAccounts();
        app(JournalEntryService::class)->createAndPost(
            [
                'fiscal_period_id' => $a['period']->id,
                'entry_date' => '2026-04-05',
                'source_type' => 'test',
            ],
            [
                ['gl_account_id' => $a['cash']->id, 'debit' => 10, 'credit' => 0],
                ['gl_account_id' => $a['revenue']->id, 'debit' => 0, 'credit' => 10],
            ],
            null
        );

        $this->assertTrue($rep->hasPostedJournals());
    }

    /** @test */
    public function gl_reporting_balance_sheet_includes_asset_balance_from_journals(): void
    {
        $a = $this->seedPeriodAndAccounts();
        app(JournalEntryService::class)->createAndPost(
            [
                'fiscal_period_id' => $a['period']->id,
                'entry_date' => '2026-04-08',
                'source_type' => 'test',
            ],
            [
                ['gl_account_id' => $a['cash']->id, 'debit' => 75, 'credit' => 0],
                ['gl_account_id' => $a['revenue']->id, 'debit' => 0, 'credit' => 75],
            ],
            null
        );

        $bs = app(GlReportingService::class)->balanceSheet(Carbon::parse('2026-04-30'), null);

        $cashLine = collect($bs['assets'])->first(fn ($row) => str_contains($row['label'], $a['cash']->code));
        $this->assertNotNull($cashLine);
        $this->assertEqualsWithDelta(75.0, $cashLine['amount'], 0.01);
        $this->assertNotEmpty($bs['assets']);
    }
}
