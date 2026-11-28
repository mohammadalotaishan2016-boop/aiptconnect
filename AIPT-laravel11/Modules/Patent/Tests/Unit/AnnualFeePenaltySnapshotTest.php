<?php

namespace Modules\Patent\Tests\Unit;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\Patent\Services\AnnualFeeManagementService;
use Tests\TestCase;

/**
 * Live penalty snapshot (show page), the daily overdue job and its command, against the testing DB.
 * Everything runs inside a transaction that is rolled back.
 */
class AnnualFeePenaltySnapshotTest extends TestCase
{
    /** Saudi-style: due month = period 1; ×1 for 3 months, ×2, +10%, then ×3. */
    private const CALENDAR_TIERS = [
        'enabled' => true, 'period_unit' => 'months', 'count_from' => 'due_date',
        'period_calculation' => 'calendar_months_inclusive',
        'tiers' => [
            ['from' => 1, 'to' => 3, 'type' => 'multiplier', 'value' => 1, 'label' => 'Standard'],
            ['from' => 4, 'to' => 6, 'type' => 'multiplier', 'value' => 2, 'label' => 'First penalty'],
            ['from' => 7, 'to' => 9, 'type' => 'surcharge_percent', 'value' => 10, 'label' => 'Second penalty'],
            ['from' => 10, 'to' => null, 'type' => 'multiplier', 'value' => 3, 'label' => 'Final penalty'],
        ],
    ];

    private int $countryId;

    private int $patentId;

    private int $detailId;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-09-27 10:00:00'));

        foreach (['pt_patent_tkts', 'pt_country_details_tkts', 'pt_official_fee_rules', 'pt_annual_fee_deadlines', 'pt_countries', 'pt_annual_fee_history', 'users'] as $table) {
            if (! Schema::hasTable($table)) {
                $this->markTestSkipped("{$table} missing — the testing DB needs the Patent schema.");
            }
        }

        DB::beginTransaction();
        $this->countryId = (int) DB::table('pt_countries')->insertGetId(['name' => 'Penaltyland', 'code' => 'PL']);
        $this->patentId = (int) DB::table('pt_patent_tkts')->insertGetId([
            'application_title' => 'Penalty test', 'aipt_ref' => 'PEN-1', 'application_status' => 'Active', 'route' => 'PCT',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->detailId = (int) DB::table('pt_country_details_tkts')->insertGetId([
            'table_id' => $this->patentId, 'table_type' => 'pt_patent_tkts', 'country_id' => $this->countryId,
            'client_ref' => '', 'aipt_ref' => 'PEN-1', 'filing_date' => '2023-12-21', 'route' => 'PCT',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->rule('corporate', 3, 800, self::CALENDAR_TIERS);
        $this->rule('individual', 3, 400, self::CALENDAR_TIERS);
    }

    protected function tearDown(): void
    {
        while (DB::transactionLevel() > 0) {
            DB::rollBack();
        }
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function rule(string $type, int $year, float $fee, ?array $penalty, ?int $countryId = null): int
    {
        return (int) DB::table('pt_official_fee_rules')->insertGetId([
            'country_id' => $countryId ?? $this->countryId,
            'applicant_type' => $type,
            'fee_year' => $year,
            'due_date_month' => 1,
            'due_date_rules' => json_encode(['version' => 2, 'base_date' => 'filing_date']),
            'penalty_rules' => $penalty ? json_encode($penalty) : null,
            'official_fee' => $fee,
            'currency' => 'SAR',
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function deadline(array $attrs = []): int
    {
        return (int) DB::table('pt_annual_fee_deadlines')->insertGetId(array_merge([
            'patent_id' => $this->patentId,
            'country_id' => $this->countryId,
            'country_detail_id' => $this->detailId,
            'fee_year' => 3,
            'due_date' => '2026-07-21',
            'official_fee' => 400,
            'service_fee' => 0,
            'late_fees' => 0,
            'base_fee_amount' => 0,
            'total_amount_due' => 400,
            'amount_usd' => 0,
            'currency' => 'SAR',
            'status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ], $attrs));
    }

    private function snapshot(int $id, ?string $asOf = null): array
    {
        return $this->service()->penaltySnapshot(
            DB::table('pt_annual_fee_deadlines')->find($id),
            $asOf ? Carbon::parse($asOf) : null
        );
    }

    private function service(): AnnualFeeManagementService
    {
        return app(AnnualFeeManagementService::class);
    }

    private function row(int $id): object
    {
        return DB::table('pt_annual_fee_deadlines')->find($id);
    }

    // ------------------------------------------------------------------ snapshot

    public function test_schedule_dates_follow_calendar_month_periods(): void
    {
        $s = $this->snapshot($this->deadline());

        $this->assertSame('official_fee_rule', $s['source']);
        $this->assertSame([
            ['2026-07-21', '2026-09-30', 0.0, 400.0],
            ['2026-10-01', '2026-12-31', 400.0, 800.0],
            ['2027-01-01', '2027-03-31', 40.0, 440.0],
            ['2027-04-01', null, 800.0, 1200.0],
        ], array_map(fn ($r) => [$r['starts_on'], $r['ends_on'], $r['penalty'], $r['total']], $s['schedule']));
    }

    public function test_every_schedule_row_matches_the_charge_on_its_first_and_last_day(): void
    {
        $id = $this->deadline();
        foreach ($this->snapshot($id)['schedule'] as $row) {
            $first = Carbon::parse($row['starts_on'])->gt(Carbon::parse('2026-07-21')) ? $row['starts_on'] : '2026-07-22';
            $this->assertSame($row['penalty'], $this->snapshot($id, $first)['live_late_fees'], "first day {$first}");
            if ($row['ends_on']) {
                $this->assertSame($row['penalty'], $this->snapshot($id, $row['ends_on'])['live_late_fees'], "last day {$row['ends_on']}");
            }
        }
    }

    public function test_inside_the_free_window_the_penalty_is_zero_and_the_next_change_is_announced(): void
    {
        $s = $this->snapshot($this->deadline());

        $this->assertTrue($s['is_overdue']);
        $this->assertSame(3, $s['periods_elapsed']);
        $this->assertSame(0.0, $s['live_late_fees']);
        $this->assertSame('Standard', $s['current']['label']);
        $this->assertSame('2026-10-01', $s['next']['starts_on']);
        $this->assertSame(400.0, $s['next']['penalty']);
        $this->assertTrue($s['schedule'][0]['active']);
        $this->assertFalse($s['out_of_sync']);
        $this->assertSame(400.0, $s['live_total']);
    }

    public function test_later_tiers_and_a_stale_saved_value(): void
    {
        $id = $this->deadline(['due_date' => '2026-01-21']);

        $s = $this->snapshot($id);
        $this->assertSame(9, $s['periods_elapsed']);
        $this->assertSame(40.0, $s['live_late_fees']);
        $this->assertSame('Second penalty', $s['current']['label']);
        $this->assertTrue($s['out_of_sync'], 'saved late fee 0 is behind');
        $this->assertSame(440.0, $s['live_total']);
        $this->assertSame('2026-10-01', $s['next']['starts_on']);
        $this->assertSame(800.0, $s['next']['penalty']);

        $final = $this->snapshot($id, '2027-06-01');
        $this->assertSame(800.0, $final['live_late_fees']);
        $this->assertNull($final['next'], 'nothing after the open-ended tier');
    }

    public function test_not_yet_due(): void
    {
        $s = $this->snapshot($this->deadline(['due_date' => '2026-12-05']));

        $this->assertFalse($s['is_overdue']);
        $this->assertNull($s['current']);
        $this->assertSame(0.0, $s['live_late_fees']);
        $this->assertSame('2027-03-01', $s['next']['starts_on'], 'first tier with a penalty (Dec = period 1)');
    }

    public function test_periods_can_count_from_the_grace_end(): void
    {
        $config = self::CALENDAR_TIERS;
        $config['count_from'] = 'grace_period_end';
        DB::table('pt_official_fee_rules')->where('country_id', $this->countryId)->update(['penalty_rules' => json_encode($config)]);

        $s = $this->snapshot($this->deadline(['due_date' => '2026-03-10', 'grace_period_end' => '2026-06-10']));

        $this->assertSame('grace_period_end', $s['count_from']);
        $this->assertSame('2026-06-10', $s['schedule'][0]['starts_on']);
        $this->assertSame('2026-09-01', $s['schedule'][1]['starts_on']);
        $this->assertSame(4, $s['periods_elapsed']);
        $this->assertSame(400.0, $s['live_late_fees']);
        $this->assertFalse($s['in_grace']);
        $this->assertTrue($this->snapshot($this->deadline(['due_date' => '2026-09-01', 'grace_period_end' => '2026-12-01']))['in_grace']);
    }

    public function test_thirty_day_buckets_boundaries(): void
    {
        DB::table('pt_official_fee_rules')->where('country_id', $this->countryId)->update(['penalty_rules' => json_encode([
            'enabled' => true, 'period_unit' => 'months', 'period_calculation' => 'thirty_day_buckets',
            'tiers' => [
                ['from' => 1, 'to' => 1, 'type' => 'multiplier', 'value' => 1, 'label' => 'Free'],
                ['from' => 2, 'to' => null, 'type' => 'fixed_surcharge', 'value' => 55, 'label' => 'Late'],
            ],
        ])]);
        $id = $this->deadline(['due_date' => '2026-08-01']);
        $s = $this->snapshot($id);

        $this->assertSame('2026-08-31', $s['schedule'][0]['ends_on']);
        $this->assertSame('2026-09-01', $s['schedule'][1]['starts_on']);
        $this->assertSame(0.0, $this->snapshot($id, '2026-08-31')['live_late_fees']);
        $this->assertSame(55.0, $this->snapshot($id, '2026-09-01')['live_late_fees']);
    }

    public function test_without_any_rule_nothing_is_calculated_and_manual_late_fees_stay(): void
    {
        $id = $this->deadline(['fee_year' => 1, 'late_fees' => 25, 'total_amount_due' => 425]);
        $s = $this->snapshot($id);

        $this->assertSame('none', $s['source']);
        $this->assertSame(25.0, $s['live_late_fees']);
        $this->assertFalse($s['out_of_sync']);
        $this->assertSame([], $s['schedule']);
        $this->assertSame(425.0, $s['live_total']);
    }

    public function test_disabled_penalty_rules_fall_back_to_the_country_surcharge(): void
    {
        DB::table('pt_official_fee_rules')->where('country_id', $this->countryId)->update(['penalty_rules' => json_encode(['enabled' => false, 'tiers' => []])]);
        DB::table('pt_annual_fee_country_rules')->insert([
            'country_id' => $this->countryId, 'year_number' => 3, 'official_fee' => 400,
            'late_payment_surcharge_percent' => 15, 'late_payment_surcharge_fixed' => 50, 'is_active' => 1,
        ]);

        $overdue = $this->snapshot($this->deadline(['due_date' => '2026-05-01', 'grace_period_end' => '2026-08-01']));
        $this->assertSame('country_rule', $overdue['source']);
        $this->assertSame(60.0, $overdue['live_late_fees'], 'max(15% of 400, 50)');

        $inGrace = $this->snapshot($this->deadline(['due_date' => '2026-08-01', 'grace_period_end' => '2026-11-01']));
        $this->assertSame(0.0, $inGrace['live_late_fees'], 'surcharge starts after the grace end');
        $this->assertSame('2026-11-02', $inGrace['next']['starts_on']);
    }

    public function test_paid_and_closed_deadlines_are_frozen(): void
    {
        foreach ([['status' => 'paid'], ['status' => 'waived'], ['status' => 'pending', 'is_closed' => 1]] as $attrs) {
            $s = $this->snapshot($this->deadline(['due_date' => '2026-01-21', 'late_fees' => 12] + $attrs));
            $this->assertTrue($s['frozen']);
            $this->assertSame(12.0, $s['live_late_fees']);
            $this->assertFalse($s['out_of_sync']);
        }
    }

    public function test_without_applicant_type_the_schedule_matching_the_saved_fee_is_used(): void
    {
        $individual = $this->snapshot($this->deadline(['official_fee' => 400]));
        $corporate = $this->snapshot($this->deadline(['official_fee' => 800]));

        $this->assertSame('individual', $individual['rule_applicant_type']);
        $this->assertSame('corporate', $corporate['rule_applicant_type']);

        DB::table('pt_country_details_tkts')->where('id', $this->detailId)->update(['applicant_type' => 'corporate']);
        $this->assertSame('corporate', $this->snapshot($this->deadline(['official_fee' => 400]))['rule_applicant_type'], 'explicit type wins');
    }

    // ------------------------------------------------------------------ daily job

    public function test_job_marks_overdue_and_escalates_late_fees_over_time(): void
    {
        // Without a logged-in user (cron) history rows are attributed to user 1, as in production ("System Admin").
        if (! DB::table('users')->where('id', 1)->exists()) {
            DB::table('users')->insert([
                'id' => 1, 'name' => 'System Admin', 'username' => 'system_' . uniqid(), 'gender' => 'male',
                'email' => 'system_' . uniqid() . '@example.test', 'password' => bcrypt('secret'),
                'status' => 1, 'login_status' => 0, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        $id = $this->deadline(['due_date' => '2026-01-21']);

        $r = $this->service()->updateOverdueStatuses();
        $this->assertSame(1, $r['marked_overdue']);
        $this->assertSame(1, $r['late_fees_changed']);
        $row = $this->row($id);
        $this->assertSame('overdue', $row->status);
        $this->assertEquals(40, $row->late_fees);
        $this->assertEquals(440, $row->total_amount_due);

        $again = $this->service()->updateOverdueStatuses();
        $this->assertSame(0, $again['updated'], 'idempotent on the same day');

        $later = $this->service()->updateOverdueStatuses(Carbon::parse('2026-10-02'));
        $this->assertSame(1, $later['late_fees_changed']);
        $this->assertSame(0, $later['marked_overdue']);
        $this->assertEquals(800, $this->row($id)->late_fees);
        $this->assertEquals(1200, $this->row($id)->total_amount_due);

        $history = DB::table('pt_annual_fee_history')->where('deadline_id', $id)->pluck('action')->all();
        $this->assertSame(1, count(array_keys($history, 'status_changed')));
        $this->assertSame(2, count(array_keys($history, 'late_fees_updated')));
    }

    public function test_job_keeps_other_amounts_in_the_total(): void
    {
        $id = $this->deadline(['due_date' => '2026-01-21', 'service_fee' => 30, 'agent_fee' => 20, 'discount_amount' => 5, 'total_amount_due' => 445]);

        $this->service()->updateOverdueStatuses();

        $this->assertEquals(400 + 30 + 20 - 5 + 40, $this->row($id)->total_amount_due);
    }

    public function test_job_leaves_manual_late_fees_without_a_rule_and_skips_closed_rows(): void
    {
        $noRule = $this->deadline(['fee_year' => 1, 'due_date' => '2025-12-05', 'late_fees' => 25, 'total_amount_due' => 425]);
        $paid = $this->deadline(['due_date' => '2026-01-21', 'status' => 'paid']);
        $closed = $this->deadline(['due_date' => '2026-01-21', 'is_closed' => 1]);
        $future = $this->deadline(['due_date' => '2026-12-01']);

        $this->service()->updateOverdueStatuses();

        $this->assertSame('overdue', $this->row($noRule)->status);
        $this->assertEquals(25, $this->row($noRule)->late_fees, 'no invented penalty');
        $this->assertEquals(425, $this->row($noRule)->total_amount_due);
        $this->assertSame('paid', $this->row($paid)->status);
        $this->assertEquals(0, $this->row($paid)->late_fees);
        $this->assertSame('pending', $this->row($closed)->status);
        $this->assertSame('pending', $this->row($future)->status);
    }

    public function test_command_runs_the_job(): void
    {
        $id = $this->deadline(['due_date' => '2026-01-21']);

        $code = Artisan::call('patent:annual-fees:update-overdue');

        $this->assertSame(0, $code);
        $this->assertStringContainsString('marked overdue', Artisan::output());
        $this->assertEquals(40, $this->row($id)->late_fees);
    }

    public function test_command_is_scheduled_daily(): void
    {
        $events = collect(app(\Illuminate\Console\Scheduling\Schedule::class)->events())
            ->filter(fn ($e) => str_contains($e->command ?? '', 'patent:annual-fees:update-overdue'));

        $this->assertCount(1, $events);
        $this->assertSame('30 0 * * *', $events->first()->expression);
    }

    // ------------------------------------------------------------------ show page

    public function test_show_page_always_has_the_penalty_line_and_schedule(): void
    {
        $id = $this->deadline(['due_date' => '2026-01-21']);
        $html = $this->actingUser()->get(route('patent.annual-fees-management.show', $id))->assertOk()->getContent();

        $this->assertStringContainsString('id="afPenaltyRow"', $html);
        $this->assertStringContainsString('SAR 40.00', $html);
        $this->assertStringContainsString('SAR 440.00', $html, 'total due today');
        $this->assertStringContainsString('Second penalty', $html);
        $this->assertStringContainsString('Oct 01, 2026', $html, 'next change date');
        $this->assertSame(4, substr_count(preg_replace('/.*id="afPenaltySchedule"(.*?)<\/table>.*/s', '$1', $html), '<tr class'));
        $this->assertStringContainsString('daily overdue job', $html, 'stale saved value explained');
    }

    public function test_show_page_explains_a_missing_rule(): void
    {
        $id = $this->deadline(['fee_year' => 1]);
        $html = $this->actingUser()->get(route('patent.annual-fees-management.show', $id))->assertOk()->getContent();

        $this->assertStringContainsString('id="afPenaltyRow"', $html);
        $this->assertStringContainsString('No penalty rule is configured', $html);
        $this->assertStringNotContainsString('id="afPenaltySchedule"', $html);
    }

    private function actingUser(): static
    {
        $user = new User();
        $user->id = (int) DB::table('users')->insertGetId([
            'name' => 'Penalty Tester', 'username' => 'pen_' . uniqid(), 'gender' => 'male',
            'email' => 'pen_' . uniqid() . '@example.test', 'password' => bcrypt('secret'),
            'status' => 1, 'login_status' => 0, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $user->exists = true;

        return $this->actingAs($user)->withSession(['patent_locale' => 'en']);
    }
}
