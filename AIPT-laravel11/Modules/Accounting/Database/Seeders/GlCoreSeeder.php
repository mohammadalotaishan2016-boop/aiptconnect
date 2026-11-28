<?php

namespace Modules\Accounting\Database\Seeders;

use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Modules\Accounting\Entities\FiscalPeriod;
use Modules\Accounting\Entities\GlAccount;
use Modules\Accounting\Services\JournalEntryService;

class GlCoreSeeder extends Seeder
{
    public function run(): void
    {
        if (GlAccount::query()->exists()) {
            return;
        }

        $accounts = [
            ['code' => '1010', 'name' => 'Cash', 'type' => GlAccount::TYPE_ASSET, 'sort_order' => 10],
            ['code' => '1210', 'name' => 'Accounts Receivable', 'type' => GlAccount::TYPE_ASSET, 'sort_order' => 20],
            ['code' => '2010', 'name' => 'Accounts Payable', 'type' => GlAccount::TYPE_LIABILITY, 'sort_order' => 30],
            ['code' => '3010', 'name' => 'Capital / Equity', 'type' => GlAccount::TYPE_EQUITY, 'sort_order' => 40],
            ['code' => '4010', 'name' => 'Service Revenue', 'type' => GlAccount::TYPE_REVENUE, 'sort_order' => 50],
            ['code' => '5010', 'name' => 'Cost of Services', 'type' => GlAccount::TYPE_EXPENSE, 'sort_order' => 60],
            ['code' => '6110', 'name' => 'Operating Expenses', 'type' => GlAccount::TYPE_EXPENSE, 'sort_order' => 70],
        ];

        foreach ($accounts as $a) {
            GlAccount::create($a + ['is_active' => true]);
        }

        $cash = GlAccount::where('code', '1010')->first();
        $rev = GlAccount::where('code', '4010')->first();

        $start = Carbon::now()->startOfMonth();
        $end = Carbon::now()->endOfMonth();
        $period = FiscalPeriod::firstOrCreate(
            [
                'year' => (int) $start->format('Y'),
                'month' => (int) $start->format('n'),
            ],
            [
                'name' => $start->format('F Y'),
                'start_date' => $start->toDateString(),
                'end_date' => $end->toDateString(),
                'is_closed' => false,
            ]
        );

        $journalService = app(JournalEntryService::class);
        $journalService->createAndPost(
            [
                'fiscal_period_id' => $period->id,
                'entry_date' => Carbon::now()->toDateString(),
                'reference' => 'OPEN-SEED',
                'description' => 'Sample opening entry (seed) — remove in production if not needed',
                'source_type' => 'seed',
                'issuer_branch_id' => null,
            ],
            [
                ['gl_account_id' => $cash->id, 'debit' => 1000, 'credit' => 0, 'memo' => 'Sample cash'],
                ['gl_account_id' => $rev->id, 'debit' => 0, 'credit' => 1000, 'memo' => 'Sample revenue'],
            ],
            null
        );
    }
}
