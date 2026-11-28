<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Modules\Accounting\Entities\FiscalPeriod;
use Modules\Accounting\Entities\GlAccount;
use Tests\TestCase;

/**
 * HTTP coverage for GL journal UI and financial report routes.
 *
 * Accounting middleware allows users whose department_id is in the accounting allow-list
 * (see AccountingAuthMiddleware). On a fresh migrated DB the first department is usually id 1.
 *
 * GL tables must exist on the testing database (see GlAccountingServicesTest docblock for migrate commands).
 */
class GlAccountingHttpTest extends TestCase
{
    use DatabaseTransactions;

    protected User $accountingUser;

    protected function setUp(): void
    {
        parent::setUp();

        if (! \Illuminate\Support\Facades\Schema::hasTable('acc_fiscal_periods')) {
            $this->markTestSkipped('GL tables missing. Run GL migrations against the testing database.');
        }

        $this->withoutMiddleware([
            \App\Http\Middleware\VerifyCsrfToken::class,
        ]);

        $dept = Department::create(['department_name' => 'Accounting']);

        $this->accountingUser = User::create([
            'name' => 'GL Tester',
            'email' => 'gl.tester@example.com',
            'username' => 'gl_tester',
            'password' => Hash::make('password'),
            'department_id' => $dept->id,
            'status' => 1,
            'login_status' => 0,
        ]);
    }

    /** @test */
    public function authenticated_user_can_view_trial_balance_report(): void
    {
        $response = $this->actingAs($this->accountingUser)
            ->get(route('accounting.financial-reports.trial-balance', [
                'date_from' => '2026-04-01',
                'date_to' => '2026-04-30',
            ]));

        $response->assertStatus(200);
        $response->assertSee('Trial Balance', false);
    }

    /** @test */
    public function authenticated_user_can_view_balance_sheet_gl_basis(): void
    {
        // Use basis=gl so the controller does not query invoice payments (avoids schema drift on soft-delete columns in aipt_testing).
        $response = $this->actingAs($this->accountingUser)
            ->get(route('accounting.financial-reports.balance-sheet', [
                'date_as_of' => '2026-04-18',
                'basis' => 'gl',
            ]));

        $response->assertStatus(200);
        $response->assertSee('Balance Sheet', false);
    }

    /** @test */
    public function authenticated_user_can_view_profit_loss_with_basis_query(): void
    {
        $response = $this->actingAs($this->accountingUser)
            ->get(route('accounting.financial-reports.profit-loss-statement', [
                'start_date' => '2026-04-01',
                'end_date' => '2026-04-30',
                'basis' => 'invoices',
            ]));

        $response->assertStatus(200);
        $response->assertSee('Profit', false);
    }

    /** @test */
    public function authenticated_user_can_open_journal_entry_create_form(): void
    {
        FiscalPeriod::create([
            'name' => 'Apr 2026',
            'year' => 2026,
            'month' => 4,
            'start_date' => '2026-04-01',
            'end_date' => '2026-04-30',
            'is_closed' => false,
        ]);
        GlAccount::create([
            'code' => '1999',
            'name' => 'Test Asset',
            'type' => GlAccount::TYPE_ASSET,
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->accountingUser)
            ->get(route('accounting.journal_entries.create'));

        $response->assertStatus(200);
        $response->assertSee('journal', false);
    }

    /** @test */
    public function authenticated_user_can_post_a_balanced_journal_entry(): void
    {
        $period = FiscalPeriod::create([
            'name' => 'Apr 2026',
            'year' => 2026,
            'month' => 4,
            'start_date' => '2026-04-01',
            'end_date' => '2026-04-30',
            'is_closed' => false,
        ]);
        $cash = GlAccount::create([
            'code' => '1998',
            'name' => 'Cash Test',
            'type' => GlAccount::TYPE_ASSET,
            'sort_order' => 1,
            'is_active' => true,
        ]);
        $rev = GlAccount::create([
            'code' => '4998',
            'name' => 'Revenue Test',
            'type' => GlAccount::TYPE_REVENUE,
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->accountingUser)
            ->post(route('accounting.journal_entries.store'), [
                'fiscal_period_id' => $period->id,
                'entry_date' => Carbon::now()->format('Y-m-d'),
                'reference' => 'HTTP-TEST',
                'description' => 'Feature test journal',
                'issuer_branch_id' => null,
                'lines' => [
                    ['gl_account_id' => $cash->id, 'memo' => 'd', 'debit' => 42, 'credit' => 0],
                    ['gl_account_id' => $rev->id, 'memo' => 'c', 'debit' => 0, 'credit' => 42],
                ],
            ]);

        $response->assertRedirect(route('accounting.journal_entries.index'));
        $response->assertSessionHas('success');
    }

    /** @test */
    public function journal_store_validation_fails_with_unbalanced_lines(): void
    {
        $period = FiscalPeriod::create([
            'name' => 'Apr 2026',
            'year' => 2026,
            'month' => 4,
            'start_date' => '2026-04-01',
            'end_date' => '2026-04-30',
            'is_closed' => false,
        ]);
        $cash = GlAccount::create([
            'code' => '1997',
            'name' => 'Cash Test 2',
            'type' => GlAccount::TYPE_ASSET,
            'sort_order' => 1,
            'is_active' => true,
        ]);
        $rev = GlAccount::create([
            'code' => '4997',
            'name' => 'Revenue Test 2',
            'type' => GlAccount::TYPE_REVENUE,
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->accountingUser)
            ->from(route('accounting.journal_entries.create'))
            ->post(route('accounting.journal_entries.store'), [
                'fiscal_period_id' => $period->id,
                'entry_date' => Carbon::now()->format('Y-m-d'),
                'lines' => [
                    ['gl_account_id' => $cash->id, 'debit' => 10, 'credit' => 0],
                    ['gl_account_id' => $rev->id, 'debit' => 0, 'credit' => 5],
                ],
            ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors('lines');
    }

    /** @test */
    public function guest_cannot_access_journal_entries_index(): void
    {
        $response = $this->get(route('accounting.journal_entries.index'));
        $response->assertRedirect();
    }
}
