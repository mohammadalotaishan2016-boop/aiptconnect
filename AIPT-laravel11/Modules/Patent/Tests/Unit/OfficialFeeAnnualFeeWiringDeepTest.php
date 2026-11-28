<?php

namespace Modules\Patent\Tests\Unit;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\Patent\Services\AnnualFeeManagementService;
use Modules\Patent\Support\OfficialFeeDueDateCalculator;
use Modules\Patent\Support\OfficialFeePenaltyCalculator;
use Tests\TestCase;

/**
 * End-to-end wiring: Official Fee due_date_rules + penalty_rules →
 * AnnualFeeManagementService::calculateFees, scoped by country_detail_id.
 *
 * Requires MySQL testing DB with Patent migrations applied.
 */
class OfficialFeeAnnualFeeWiringDeepTest extends TestCase
{
    protected AnnualFeeManagementService $service;

    protected int $patentId;

    protected int $countryId;

    protected int $mainDetailId;

    protected int $nestedDetailId;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-09-24'));

        if (! Schema::hasTable('pt_patent_tkts')
            || ! Schema::hasTable('pt_country_details_tkts')
            || ! Schema::hasTable('pt_official_fee_rules')
            || ! Schema::hasTable('pt_annual_fee_deadlines')
        ) {
            $this->markTestSkipped('Patent tables missing — run Patent migrations on testing DB.');
        }

        // Legacy Gen1/Gen2 table queried (and ignored when empty) by calculateFees
        if (! Schema::hasTable('pt_annual_fee_country_rules')) {
            Schema::create('pt_annual_fee_country_rules', function ($table) {
                $table->id();
                $table->unsignedBigInteger('country_id')->nullable();
                $table->unsignedInteger('year_number')->nullable();
                $table->decimal('official_fee', 12, 2)->nullable();
                $table->string('fee_currency', 3)->nullable();
                $table->decimal('small_entity_discount', 8, 2)->default(0);
                $table->decimal('micro_entity_discount', 8, 2)->default(0);
                $table->unsignedInteger('grace_period_days')->default(0);
                $table->string('due_date_basis')->nullable();
                $table->integer('due_month_offset')->nullable();
                $table->boolean('is_active')->default(true);
                $table->date('effective_from')->nullable();
                $table->date('effective_until')->nullable();
            });
        }

        // Ensure Gen3 fee columns exist on deadlines (testing DB schema may lag production)
        Schema::table('pt_annual_fee_deadlines', function ($table) {
            $cols = [
                'official_fee' => 'decimal',
                'agent_fee' => 'decimal',
                'service_fee' => 'decimal',
                'late_fees' => 'decimal',
                'country_detail_id' => 'bigint',
            ];
            foreach ($cols as $col => $type) {
                if (Schema::hasColumn('pt_annual_fee_deadlines', $col)) {
                    continue;
                }
                if ($type === 'decimal') {
                    $table->decimal($col, 12, 2)->nullable();
                } else {
                    $table->unsignedBigInteger($col)->nullable();
                }
            }
        });

        $this->service = app(AnnualFeeManagementService::class);
        $this->seedFixture();
    }

    protected function tearDown(): void
    {
        $this->cleanupFixture();
        Carbon::setTestNow();
        parent::tearDown();
    }

    protected function seedFixture(): void
    {
        // Prefer a real country row (FK); create a disposable one if table is empty
        $this->countryId = (int) (DB::table('pt_countries')->orderBy('id')->value('id') ?? 0);
        if ($this->countryId <= 0) {
            $countryCols = Schema::getColumnListing('pt_countries');
            $countryRow = ['created_at' => now(), 'updated_at' => now()];
            if (in_array('name', $countryCols, true)) {
                $countryRow['name'] = 'OFEE Testland';
            }
            if (in_array('code', $countryCols, true)) {
                $countryRow['code'] = 'OT';
            }
            $this->countryId = (int) DB::table('pt_countries')->insertGetId($countryRow);
        }

        $patentRow = [
            'application_title' => 'OFEE Wiring Test Patent',
            'created_at' => now(),
            'updated_at' => now(),
        ];
        $patentCols = Schema::getColumnListing('pt_patent_tkts');
        if (in_array('pct_date', $patentCols, true)) {
            $patentRow['pct_date'] = '2024-05-27';
        }
        if (in_array('priority_date', $patentCols, true)) {
            $patentRow['priority_date'] = '2023-05-26';
        }
        $this->patentId = (int) DB::table('pt_patent_tkts')->insertGetId($patentRow);

        $detailCols = Schema::getColumnListing('pt_country_details_tkts');
        $main = array_filter([
            'table_id' => $this->patentId,
            'table_type' => 'pt_patent_tkts',
            'country_id' => $this->countryId,
            'filing_date' => in_array('filing_date', $detailCols, true) ? null : null,
            'pct_date' => in_array('pct_date', $detailCols, true) ? '2024-05-27' : null,
            'priority_date' => in_array('priority_date', $detailCols, true) ? '2023-05-26' : null,
            'grant_date' => in_array('grant_date', $detailCols, true) ? null : null,
            'aipt_ref' => in_array('aipt_ref', $detailCols, true) ? 'TEST-MAIN-OFEE' : null,
            'verify' => in_array('verify', $detailCols, true) ? 0 : null,
            'created_at' => now(),
            'updated_at' => now(),
        ], fn ($v, $k) => $v !== null || in_array($k, ['filing_date', 'grant_date', 'table_id', 'table_type', 'country_id', 'created_at', 'updated_at'], true), ARRAY_FILTER_USE_BOTH);

        // Keep only columns that exist
        $main = array_intersect_key($main, array_flip($detailCols));
        // Ensure filing_date key exists when column exists (null OK)
        if (in_array('filing_date', $detailCols, true)) {
            $main['filing_date'] = null;
        }
        if (in_array('pct_date', $detailCols, true)) {
            $main['pct_date'] = '2024-05-27';
        }
        if (in_array('priority_date', $detailCols, true)) {
            $main['priority_date'] = '2023-05-26';
        }

        $this->mainDetailId = (int) DB::table('pt_country_details_tkts')->insertGetId($main);

        $nested = [
            'table_id' => $this->mainDetailId,
            'table_type' => 'pt_country_details_tkts',
            'country_id' => $this->countryId,
            'created_at' => now(),
            'updated_at' => now(),
        ];
        if (in_array('filing_date', $detailCols, true)) {
            $nested['filing_date'] = '2025-01-15';
        }
        if (in_array('grant_date', $detailCols, true)) {
            $nested['grant_date'] = '2025-06-01';
        }
        if (in_array('aipt_ref', $detailCols, true)) {
            $nested['aipt_ref'] = 'TEST-NESTED-OFEE';
        }
        if (in_array('verify', $detailCols, true)) {
            $nested['verify'] = 0;
        }
        $nested = array_intersect_key($nested, array_flip($detailCols));
        $this->nestedDetailId = (int) DB::table('pt_country_details_tkts')->insertGetId($nested);

        // Clean any leftover test rules for this country/year
        DB::table('pt_official_fee_rules')
            ->where('country_id', $this->countryId)
            ->where('notes', 'OFEE_WIRING_TEST')
            ->delete();

        $dueY1 = json_encode([
            'version' => 1,
            'base_date' => 'filing_date',
            'base_date_fallbacks' => ['pct_date', 'priority_date'],
            'years_formula' => 'fee_year',
            'day_rule' => 'same_day',
            'force_month' => 1,
        ]);
        $dueY2 = json_encode([
            'version' => 1,
            'base_date' => 'filing_date',
            'base_date_fallbacks' => ['pct_date', 'priority_date'],
            'years_formula' => 'fee_year',
            'day_rule' => 'same_day',
            'force_month' => 7,
        ]);
        $penalties = json_encode([
            'enabled' => true,
            'period_unit' => 'months',
            'count_from' => 'due_date',
            'period_calculation' => 'thirty_day_buckets',
            'tiers' => [
                ['from' => 1, 'to' => 3, 'type' => 'multiplier', 'value' => 1.0, 'label' => 'Standard'],
                ['from' => 4, 'to' => 6, 'type' => 'multiplier', 'value' => 2.0, 'label' => 'Double'],
                ['from' => 7, 'to' => 9, 'type' => 'multiplier', 'value' => 3.0, 'label' => 'Triple'],
                ['from' => 10, 'to' => null, 'type' => 'multiplier', 'value' => 4.0, 'label' => 'Maximum'],
            ],
        ]);

        $ruleCols = Schema::getColumnListing('pt_official_fee_rules');
        foreach ([[1, 1140.0, $dueY1], [2, 2000.0, $dueY2]] as [$year, $fee, $due]) {
            $row = [
                'country_id' => $this->countryId,
                'applicant_type' => 'corporate',
                'fee_year' => $year,
                'due_date_month' => $year === 1 ? 1 : 7,
                'official_fee' => $fee,
                'currency' => 'SAR',
                'status' => 'active',
                'notes' => 'OFEE_WIRING_TEST',
                'created_at' => now(),
                'updated_at' => now(),
            ];
            if (in_array('due_date_rules', $ruleCols, true)) {
                $row['due_date_rules'] = $due;
            }
            if (in_array('penalty_rules', $ruleCols, true)) {
                $row['penalty_rules'] = $penalties;
            }
            DB::table('pt_official_fee_rules')->insert($row);
        }
    }

    protected function cleanupFixture(): void
    {
        if (! isset($this->patentId)) {
            return;
        }

        DB::table('pt_official_fee_rules')
            ->where('notes', 'OFEE_WIRING_TEST')
            ->delete();

        if (Schema::hasColumn('pt_annual_fee_deadlines', 'country_detail_id')) {
            DB::table('pt_annual_fee_deadlines')
                ->whereIn('country_detail_id', array_filter([
                    $this->mainDetailId ?? null,
                    $this->nestedDetailId ?? null,
                ]))
                ->delete();
        }
        DB::table('pt_annual_fee_deadlines')->where('patent_id', $this->patentId)->delete();

        if (! empty($this->nestedDetailId)) {
            DB::table('pt_country_details_tkts')->where('id', $this->nestedDetailId)->delete();
        }
        if (! empty($this->mainDetailId)) {
            DB::table('pt_country_details_tkts')->where('id', $this->mainDetailId)->delete();
        }
        DB::table('pt_patent_tkts')->where('id', $this->patentId)->delete();
    }

    public function test_main_detail_uses_pct_fallback_for_due_date(): void
    {
        $fee = $this->service->calculateFees(
            $this->patentId,
            $this->countryId,
            1,
            null,
            $this->mainDetailId
        );

        $this->assertSame('2025-01-27', $fee['due_date']);
        $this->assertSame(1140.0, $fee['official_fee']);
        $this->assertSame('SAR', $fee['currency']);
        $this->assertSame($this->mainDetailId, $fee['country_detail_id']);
    }

    public function test_main_detail_year_2_force_july(): void
    {
        $fee = $this->service->calculateFees(
            $this->patentId,
            $this->countryId,
            2,
            null,
            $this->mainDetailId
        );

        $this->assertSame('2026-07-27', $fee['due_date']);
        $this->assertSame(2000.0, $fee['official_fee']);
    }

    public function test_nested_sub_app_uses_its_own_filing_not_parent_pct(): void
    {
        $fee = $this->service->calculateFees(
            $this->patentId,
            $this->countryId,
            1,
            null,
            $this->nestedDetailId
        );

        // Nested has filing 2025-01-15 → Y1 force Jan → 2026-01-15
        $this->assertSame('2026-01-15', $fee['due_date']);
        $this->assertSame($this->nestedDetailId, $fee['country_detail_id']);
        $this->assertNotSame('2025-01-27', $fee['due_date']);
    }

    public function test_overdue_year_applies_penalty_rules_into_late_fees(): void
    {
        // asOf = 2026-09-24, due Y1 for main = 2025-01-27 → heavily overdue
        $fee = $this->service->calculateFees(
            $this->patentId,
            $this->countryId,
            1,
            null,
            $this->mainDetailId
        );

        $this->assertGreaterThan(0, $fee['late_fees']);
        $this->assertEqualsWithDelta(
            $fee['official_fee'] + $fee['service_fee'] + $fee['agent_fee'] + $fee['late_fees'] - $fee['discount_amount'],
            $fee['total_amount_due'],
            0.01
        );

        // Cross-check with penalty engine directly
        $direct = OfficialFeePenaltyCalculator::calculate(
            (float) $fee['official_fee'],
            Carbon::parse($fee['due_date']),
            json_decode(DB::table('pt_official_fee_rules')
                ->where('notes', 'OFEE_WIRING_TEST')
                ->where('fee_year', 1)
                ->value('penalty_rules'), true),
            Carbon::today(),
            $fee['grace_period_end'] ? Carbon::parse($fee['grace_period_end']) : null
        );
        $this->assertEqualsWithDelta($direct['penalty_amount'], $fee['late_fees'], 0.01);
    }

    public function test_deadline_exists_is_scoped_per_country_detail(): void
    {
        if (! Schema::hasColumn('pt_annual_fee_deadlines', 'country_detail_id')) {
            $this->markTestSkipped('country_detail_id column missing');
        }

        $this->service->createDeadline([
            'patent_id' => $this->patentId,
            'country_id' => $this->countryId,
            'country_detail_id' => $this->mainDetailId,
            'fee_year' => 1,
            'due_date' => '2025-01-27',
            'official_fee' => 1140,
            'late_fees' => 0,
            'service_fee' => 0,
            'currency' => 'SAR',
            'status' => 'pending',
        ]);

        $this->assertTrue(
            $this->service->deadlineExists($this->patentId, $this->countryId, 1, $this->mainDetailId)
        );
        // Nested sub-app must NOT be blocked by parent's year-1 fee
        $this->assertFalse(
            $this->service->deadlineExists($this->patentId, $this->countryId, 1, $this->nestedDetailId)
        );
    }

    public function test_create_deadline_persists_country_detail_id_and_late_fees(): void
    {
        if (! Schema::hasColumn('pt_annual_fee_deadlines', 'country_detail_id')) {
            $this->markTestSkipped('country_detail_id column missing');
        }

        $calc = $this->service->calculateFees(
            $this->patentId,
            $this->countryId,
            1,
            null,
            $this->mainDetailId
        );

        $id = $this->service->createDeadline([
            'patent_id' => $this->patentId,
            'country_id' => $this->countryId,
            'country_detail_id' => $this->mainDetailId,
            'fee_year' => 1,
            'due_date' => $calc['due_date'],
            'grace_period_end' => $calc['grace_period_end'],
            'official_fee' => $calc['official_fee'],
            'late_fees' => $calc['late_fees'],
            'service_fee' => $calc['service_fee'],
            'currency' => $calc['currency'],
            'status' => 'pending',
        ]);

        $row = DB::table('pt_annual_fee_deadlines')->find($id);
        $this->assertNotNull($row);
        $this->assertSame($this->mainDetailId, (int) $row->country_detail_id);
        $this->assertEqualsWithDelta($calc['late_fees'], (float) $row->late_fees, 0.01);
        $this->assertSame($calc['due_date'], Carbon::parse($row->due_date)->toDateString());
    }

    public function test_pure_calculator_pipeline_matches_service_due_date(): void
    {
        $rules = json_decode(DB::table('pt_official_fee_rules')
            ->where('notes', 'OFEE_WIRING_TEST')
            ->where('fee_year', 2)
            ->value('due_date_rules'), true);

        $pure = OfficialFeeDueDateCalculator::calculate(2, $rules, [
            'pct_date' => '2024-05-27',
            'priority_date' => '2023-05-26',
        ]);

        $viaService = $this->service->calculateFees(
            $this->patentId,
            $this->countryId,
            2,
            null,
            $this->mainDetailId
        );

        $this->assertSame(
            $pure['due_date']->toDateString(),
            $viaService['due_date']
        );
    }
}
