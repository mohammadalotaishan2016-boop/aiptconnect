<?php

namespace Modules\Patent\Tests\Unit;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\Patent\Services\AnnualFeeManagementService;
use Modules\Patent\Support\OfficialFeeRuleContext;
use Tests\TestCase;

/**
 * Designation → rule → case → due date, end to end against the testing DB:
 * context building, rule resolution, calculateFees, the by-country-type API and the store endpoints.
 */
class OfficialFeeDesignationFlowDeepTest extends TestCase
{
    private const NOTE = 'OFEE_FLOW_TEST';

    private int $countryId;

    private int $patentId;

    private int $mainId;

    private int $divisionalId;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-09-27'));

        foreach (['pt_patent_tkts', 'pt_country_details_tkts', 'pt_official_fee_rules', 'pt_annual_fee_deadlines', 'pt_countries'] as $table) {
            if (! Schema::hasTable($table)) {
                $this->markTestSkipped("{$table} missing — run Patent migrations on the testing DB.");
            }
        }

        // Mirror production columns the flow depends on (DDL must run before the transaction).
        if (! Schema::hasColumn('pt_country_details_tkts', 'applicant_type')) {
            Schema::table('pt_country_details_tkts', fn ($t) => $t->string('applicant_type', 20)->nullable());
        }
        if (! Schema::hasColumn('pt_country_details_tkts', 'pct_date')) {
            Schema::table('pt_country_details_tkts', fn ($t) => $t->date('pct_date')->nullable());
        }
        if (! Schema::hasColumn('pt_patent_tkts', 'route')) {
            Schema::table('pt_patent_tkts', fn ($t) => $t->string('route', 30)->nullable());
        }
        if (! Schema::hasColumn('pt_patent_tkts', 'priority_date')) {
            Schema::table('pt_patent_tkts', fn ($t) => $t->string('priority_date')->nullable());
        }
        foreach (['calculation_details' => 'text', 'grace_period_end' => 'date', 'filing_date' => 'date', 'filing_no' => 'string'] as $col => $type) {
            if (! Schema::hasColumn('pt_annual_fee_deadlines', $col)) {
                Schema::table('pt_annual_fee_deadlines', fn ($t) => $t->{$type}($col)->nullable());
            }
        }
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

        DB::beginTransaction();
        $this->seedFlowFixture();
    }

    protected function tearDown(): void
    {
        if (DB::transactionLevel() > 0) {
            DB::rollBack();
        }
        Carbon::setTestNow();
        parent::tearDown();
    }

    // ------------------------------------------------------------------ fixture

    private function seedFlowFixture(): void
    {
        $this->countryId = (int) DB::table('pt_countries')->insertGetId([
            'name' => 'Flowland', 'code' => 'FL', 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->patentId = (int) DB::table('pt_patent_tkts')->insertGetId([
            'application_title' => 'Flow test patent',
            'pct_date' => '2024-02-28',
            'priority_date' => '2023-03-01',
            'route' => 'PCT',
            'created_at' => '2020-01-01 00:00:00',
            'updated_at' => now(),
        ]);

        $this->mainId = $this->detail([
            'table_id' => $this->patentId,
            'table_type' => 'pt_patent_tkts',
            'filing_date' => '2026-08-20',
            'route' => 'PCT',
            'applicant_type' => 'individual',
        ]);

        $this->divisionalId = $this->detail([
            'table_id' => $this->mainId,
            'table_type' => 'pt_country_details_tkts',
            'filing_date' => '2027-03-10',
        ]);

        // Year 1–3 for both applicant types; Year 2 has PCT + divisional cases.
        $cases = [
            [
                'key' => 'divisional', 'label' => 'Divisional',
                'conditions' => ['application_kind' => 'divisional'],
                'base_date' => 'filing_date', 'base_date_fallbacks' => [],
                'years_formula' => 'fee_year', 'day_rule' => 'fixed_day', 'fixed_day' => 30, 'force_month' => 9,
            ],
            [
                'key' => 'pct', 'label' => 'PCT',
                'conditions' => ['routes' => ['PCT']],
                'base_date' => 'pct_date', 'base_date_fallbacks' => [],
                'years_formula' => 'fee_year', 'day_rule' => 'fixed_day', 'fixed_day' => 1,
                'grace_period' => ['enabled' => true, 'unit' => 'months', 'amount' => 3, 'end_rule' => 'same_day'],
            ],
        ];
        $default = [
            'version' => 2,
            'base_date' => 'filing_date',
            'base_date_fallbacks' => ['pct_date', 'priority_date'],
            'years_formula' => 'fee_year',
            'day_rule' => 'same_day',
            'force_month' => 1,
        ];

        foreach (['corporate' => 1000, 'individual' => 500] as $type => $fee) {
            foreach ([1, 2, 3] as $year) {
                $this->rule($type, $year, $fee + $year, $year === 2 ? $default + ['cases' => $cases] : $default);
            }
        }
    }

    private function detail(array $attrs): int
    {
        $row = array_merge([
            'country_id' => $this->countryId,
            'created_at' => now(),
            'updated_at' => now(),
        ], $attrs);

        return (int) DB::table('pt_country_details_tkts')->insertGetId(
            array_intersect_key($row, array_flip(Schema::getColumnListing('pt_country_details_tkts')))
        );
    }

    private function rule(string $type, int $year, float $fee, array $due, string $status = 'active'): int
    {
        return (int) DB::table('pt_official_fee_rules')->insertGetId([
            'country_id' => $this->countryId,
            'applicant_type' => $type,
            'fee_year' => $year,
            'due_date_month' => 1,
            'due_date_rules' => json_encode($due),
            'official_fee' => $fee,
            'currency' => 'SAR',
            'status' => $status,
            'notes' => self::NOTE,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function updateDetail(int $id, array $attrs): void
    {
        DB::table('pt_country_details_tkts')->where('id', $id)->update($attrs);
    }

    private function service(): AnnualFeeManagementService
    {
        return app(AnnualFeeManagementService::class);
    }

    private function actingUser(): static
    {
        $user = new User();
        $user->id = (int) DB::table('users')->insertGetId([
            'name' => 'Flow Tester', 'username' => 'flow_tester_' . uniqid(), 'gender' => 'male',
            'email' => 'flow_' . uniqid() . '@example.test', 'password' => bcrypt('secret'),
            'status' => 1, 'login_status' => 0, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $user->exists = true;

        return $this->actingAs($user);
    }

    private function api(array $query): array
    {
        return $this->actingUser()
            ->getJson(route('patent.official-fees.api.by-country-type', $query))
            ->assertOk()
            ->json();
    }

    // ------------------------------------------------------------------ context

    public function test_main_designation_own_dates_win_and_patent_fills_missing_pct_priority(): void
    {
        $ctx = OfficialFeeRuleContext::forCountryDetail($this->mainId);

        $this->assertSame('2026-08-20', $ctx['filing_date']);
        $this->assertSame('2024-02-28', $ctx['pct_date'], 'PCT date falls back to the patent');
        $this->assertSame('2023-03-01', $ctx['priority_date'], 'priority falls back to the patent');
        $this->assertSame('PCT', $ctx['route']);
        $this->assertFalse($ctx['is_divisional']);
        $this->assertSame('individual', $ctx['applicant_type']);

        $this->updateDetail($this->mainId, ['pct_date' => '2024-03-15']);
        $this->assertSame('2024-03-15', OfficialFeeRuleContext::forCountryDetail($this->mainId)['pct_date']);
    }

    public function test_divisional_uses_only_its_own_dates_but_inherits_route_and_applicant_type(): void
    {
        $ctx = OfficialFeeRuleContext::forCountryDetail($this->divisionalId);

        $this->assertSame('2027-03-10', $ctx['filing_date']);
        $this->assertArrayNotHasKey('pct_date', $ctx, 'no parent/patent PCT date for divisionals');
        $this->assertArrayNotHasKey('priority_date', $ctx);
        $this->assertTrue($ctx['is_divisional']);
        $this->assertSame('PCT', $ctx['route'], 'route inherited from parent designation');
        $this->assertSame('individual', $ctx['applicant_type'], 'applicant type inherited from parent');

        $this->updateDetail($this->divisionalId, ['route' => 'Regular', 'applicant_type' => 'corporate']);
        $ctx = OfficialFeeRuleContext::forCountryDetail($this->divisionalId);
        $this->assertSame('Regular', $ctx['route'], 'own route overrides parent');
        $this->assertSame('corporate', $ctx['applicant_type'], 'own applicant type overrides parent');
    }

    public function test_route_falls_back_to_patent_route_and_maps_paris_national_to_regular(): void
    {
        $this->updateDetail($this->mainId, ['route' => null]);
        $this->assertSame('PCT', OfficialFeeRuleContext::forCountryDetail($this->mainId)['route']);

        foreach (['Paris' => 'Regular', 'National' => 'Regular', 'PCT' => 'PCT'] as $patentRoute => $expected) {
            DB::table('pt_patent_tkts')->where('id', $this->patentId)->update(['route' => $patentRoute]);
            $this->assertSame($expected, OfficialFeeRuleContext::forCountryDetail($this->mainId)['route'], $patentRoute);
        }

        // Divisional with no route anywhere on the chain except the patent
        $this->updateDetail($this->divisionalId, ['route' => null]);
        DB::table('pt_patent_tkts')->where('id', $this->patentId)->update(['route' => 'Paris']);
        $this->assertSame('Regular', OfficialFeeRuleContext::forCountryDetail($this->divisionalId)['route']);
    }

    public function test_free_text_patent_priority_date_is_never_guessed(): void
    {
        $cases = [
            '2023-03-01' => '2023-03-01',
            '2023-03-01 00:00:00' => '2023-03-01',
            '01/03/2023' => '2023-03-01',
            '01.03.2023' => '2023-03-01',
            '2023' => null,
            '0000-00-00' => null,
            'N/A' => null,
            '2023-02-30' => null,
            '2023-03-01, 2023-04-01' => null,
            '' => null,
        ];

        foreach ($cases as $raw => $expected) {
            DB::table('pt_patent_tkts')->where('id', $this->patentId)->update(['priority_date' => $raw]);
            $ctx = OfficialFeeRuleContext::forCountryDetail($this->mainId);
            $this->assertSame($expected, $ctx['priority_date'] ?? null, "priority_date '{$raw}'");
        }
    }

    public function test_applicant_type_normalization(): void
    {
        $this->assertSame('individual', OfficialFeeRuleContext::normalizeApplicantType(' Individual '));
        $this->assertSame('corporate', OfficialFeeRuleContext::normalizeApplicantType('CORPORATE'));
        $this->assertNull(OfficialFeeRuleContext::normalizeApplicantType('small'));
        $this->assertNull(OfficialFeeRuleContext::normalizeApplicantType(null));
        $this->assertNull(OfficialFeeRuleContext::normalizeApplicantType(['corporate']));
    }

    public function test_missing_detail_gives_empty_context(): void
    {
        $this->assertSame([], OfficialFeeRuleContext::forCountryDetail(987654321));
        $this->assertSame([], OfficialFeeRuleContext::forCountryDetail(null));
    }

    // ------------------------------------------------------------------ resolver

    public function test_rule_resolution_prefers_exact_type_then_falls_back(): void
    {
        $this->assertSame('individual', OfficialFeeRuleContext::resolveRule($this->countryId, 1, 'individual')->applicant_type);
        $this->assertSame('corporate', OfficialFeeRuleContext::resolveRule($this->countryId, 1, 'corporate')->applicant_type);
        $this->assertSame('corporate', OfficialFeeRuleContext::resolveRule($this->countryId, 1, null)->applicant_type, 'no type → corporate first');

        // Only corporate exists for year 4 → individual falls back to it
        $this->rule('corporate', 4, 1004, ['base_date' => 'filing_date']);
        $this->assertSame('corporate', OfficialFeeRuleContext::resolveRule($this->countryId, 4, 'individual')->applicant_type);

        $this->assertNull(OfficialFeeRuleContext::resolveRule($this->countryId, 19, 'corporate'));
    }

    public function test_inactive_rules_are_ignored(): void
    {
        $this->rule('individual', 5, 1, ['base_date' => 'filing_date'], 'inactive');
        $this->rule('corporate', 5, 2, ['base_date' => 'filing_date']);
        $this->assertSame('corporate', OfficialFeeRuleContext::resolveRule($this->countryId, 5, 'individual')->applicant_type);

        $this->rule('corporate', 6, 3, ['base_date' => 'filing_date'], 'inactive');
        $this->assertNull(OfficialFeeRuleContext::resolveRule($this->countryId, 6, 'corporate'));
    }

    // ------------------------------------------------------------------ calculateFees

    public function test_calculate_fees_uses_designation_type_and_matching_case(): void
    {
        $fee = $this->service()->calculateFees($this->patentId, $this->countryId, 2, null, $this->mainId);

        $this->assertSame(502.0, $fee['official_fee'], 'individual schedule from the designation');
        $this->assertSame('SAR', $fee['currency']);
        $this->assertSame('PCT', $fee['due_date_case']);
        $this->assertSame('2026-02-01', $fee['due_date'], 'PCT 2024-02-28 + 2y, fixed day 1');
        $this->assertSame('2026-05-01', $fee['grace_period_end']);
        $this->assertSame('official_fee_rule', $fee['due_date_source']);
        $this->assertTrue($fee['due_date_reliable']);

        $details = json_decode($fee['calculation_details'], true);
        $this->assertSame('individual', $details['applicant_type']);
        $this->assertSame('individual', $details['designation_applicant_type']);
        $this->assertSame('PCT', $details['route']);
        $this->assertSame('pct', $details['due_date_case']['key']);
        $this->assertSame(1, $details['due_date_case']['index']);
    }

    public function test_calculate_fees_default_case_for_regular_route(): void
    {
        $this->updateDetail($this->mainId, ['route' => 'Regular']);
        $fee = $this->service()->calculateFees($this->patentId, $this->countryId, 2, null, $this->mainId);

        $this->assertSame('Default', $fee['due_date_case']);
        $this->assertSame('2028-01-20', $fee['due_date'], 'filing 2026-08-20 + 2y, forced January');
        $this->assertNull($fee['grace_period_end']);
    }

    public function test_calculate_fees_divisional_case_uses_own_filing_date(): void
    {
        $fee = $this->service()->calculateFees($this->patentId, $this->countryId, 2, null, $this->divisionalId);

        $this->assertSame('Divisional', $fee['due_date_case'], 'divisional case is listed first so it wins over PCT');
        $this->assertSame('2029-09-30', $fee['due_date']);
        $this->assertSame(502.0, $fee['official_fee'], 'inherited individual type');
    }

    public function test_calculate_fees_without_any_date_is_flagged_unreliable(): void
    {
        DB::table('pt_patent_tkts')->where('id', $this->patentId)->update(['pct_date' => null, 'priority_date' => null]);
        $this->updateDetail($this->mainId, ['filing_date' => null]);

        $fee = $this->service()->calculateFees($this->patentId, $this->countryId, 1, null, $this->mainId);

        $this->assertSame('estimated', $fee['due_date_source']);
        $this->assertFalse($fee['due_date_reliable']);
    }

    // ------------------------------------------------------------------ by-country-type API

    public function test_api_without_dates_returns_no_invented_due_date(): void
    {
        DB::table('pt_patent_tkts')->where('id', $this->patentId)->update(['pct_date' => null, 'priority_date' => null]);
        $this->updateDetail($this->mainId, ['filing_date' => null, 'applicant_type' => null]);

        $json = $this->api([
            'country_id' => $this->countryId, 'applicant_type' => 'corporate', 'fee_year' => 2,
            'country_detail_id' => $this->mainId,
        ]);

        $this->assertFalse($json['designation']['has_dates']);
        $this->assertNull($json['designation']['applicant_type']);
        $this->assertSame('corporate', $json['designation']['requested_applicant_type']);
        $this->assertFalse($json['designation']['applicant_type_mismatch']);
        $this->assertSame('PCT', $json['designation']['route']);

        $rule = $json['rules'][0];
        $this->assertNull($rule['due_date'], 'must not fall back to 1 Jan of the current year');
        $this->assertSame('no_dates', $rule['due_date_source']);
        $this->assertTrue($rule['due_date_has_cases']);
        $this->assertSame(0.0, (float) $rule['penalty_amount']);
    }

    public function test_api_bulk_reports_case_base_fallback_and_missing_rules(): void
    {
        // No filing date → default years fall back to PCT; year 2 matches the PCT case.
        $this->updateDetail($this->mainId, ['filing_date' => null]);

        $json = $this->api([
            'country_id' => $this->countryId, 'applicant_type' => 'corporate', 'start_year' => 1, 'count' => 4,
            'country_detail_id' => $this->mainId,
        ]);

        $this->assertTrue($json['designation']['applicant_type_mismatch'], 'designation is individual, request is corporate');
        $years = collect($json['years'])->keyBy('fee_year');

        $this->assertSame('application_dates', $years[1]['due_date_source']);
        $this->assertNull($years[1]['due_date_case_index']);
        $this->assertTrue($years[1]['due_date_base_fallback']);
        $this->assertSame('filing_date', $years[1]['due_date_base_preferred']);
        $this->assertSame('pct_date', $years[1]['due_date_base_used']);
        $this->assertSame('2025-01-28', $years[1]['due_date']);

        $this->assertSame(1, $years[2]['due_date_case_index']);
        $this->assertSame('PCT', $years[2]['due_date_case']);
        $this->assertFalse($years[2]['due_date_base_fallback'], 'PCT case prefers pct_date itself');
        $this->assertSame('2026-02-01', $years[2]['due_date']);
        $this->assertSame('2026-05-01', $years[2]['grace_period_end']);

        $this->assertFalse($years[4]['found']);
        $this->assertSame('no_rule', $years[4]['due_date_source']);
        $this->assertSame(1, $json['totals']['years_missing']);
    }

    public function test_api_reports_calculation_error_without_inventing_a_date(): void
    {
        $this->rule('corporate', 7, 700, ['base_date' => 'grant_date', 'base_date_fallbacks' => [], 'years_formula' => 'fee_year']);

        $json = $this->api([
            'country_id' => $this->countryId, 'applicant_type' => 'corporate', 'fee_year' => 7,
            'country_detail_id' => $this->mainId,
        ]);

        $rule = $json['rules'][0];
        $this->assertSame('error', $rule['due_date_source']);
        $this->assertNull($rule['due_date']);
        $this->assertNotEmpty($rule['due_date_warnings']);
    }

    public function test_api_request_dates_are_ignored_when_designation_is_given(): void
    {
        $json = $this->api([
            'country_id' => $this->countryId, 'applicant_type' => 'individual', 'fee_year' => 1,
            'country_detail_id' => $this->mainId, 'filing_date' => '2000-01-01',
        ]);

        $this->assertSame('2027-01-20', $json['rules'][0]['due_date'], 'saved designation dates are the source of truth');
    }

    // ------------------------------------------------------------------ store endpoints

    private function storeQuick(string $due, array $extra = []): array
    {
        $this->actingUser()
            ->postJson(route('patent.annual-fees-management.store'), array_merge([
                'patent_id' => $this->patentId,
                'country_id' => $this->countryId,
                'country_detail_id' => $this->mainId,
                'fee_year' => 2,
                'due_date' => $due,
                'official_fee' => 502,
                'currency' => 'SAR',
            ], $extra))
            ->assertOk()
            ->assertJson(['success' => true]);

        return (array) DB::table('pt_annual_fee_deadlines')
            ->where('country_detail_id', $this->mainId)->where('fee_year', 2)->first();
    }

    public function test_quick_store_records_case_and_rule_grace_when_date_matches_calculation(): void
    {
        $row = $this->storeQuick('2026-02-01');

        $this->assertSame('2026-02-01', $row['due_date']);
        $this->assertSame('2026-05-01', $row['grace_period_end']);
        $this->assertSame('SAR', $row['currency']);

        $details = json_decode($row['calculation_details'], true);
        $this->assertSame('pct', $details['due_date_case']['key']);
        $this->assertSame('2026-02-01', $details['calculated_due_date']);
        $this->assertFalse($details['manual_override']);
    }

    public function test_quick_store_flags_manual_override_and_drops_rule_grace(): void
    {
        $row = $this->storeQuick('2026-03-15');

        $this->assertNull($row['grace_period_end'], 'grace belongs to the calculated date only');
        $details = json_decode($row['calculation_details'], true);
        $this->assertTrue($details['manual_override']);
        $this->assertSame('2026-02-01', $details['calculated_due_date']);
        $this->assertSame('2026-03-15', $details['saved_due_date']);
    }

    public function test_quick_store_rejects_duplicate_year_for_same_designation(): void
    {
        $this->storeQuick('2026-02-01');

        $this->actingUser()
            ->postJson(route('patent.annual-fees-management.store'), [
                'patent_id' => $this->patentId, 'country_id' => $this->countryId,
                'country_detail_id' => $this->mainId, 'fee_year' => 2,
                'due_date' => '2026-02-01', 'currency' => 'SAR',
            ])
            ->assertStatus(409);
    }

    public function test_bulk_store_never_saves_estimated_dates(): void
    {
        DB::table('pt_patent_tkts')->where('id', $this->patentId)->update(['pct_date' => null, 'priority_date' => null]);
        $this->updateDetail($this->mainId, ['filing_date' => null]);

        $json = $this->actingUser()
            ->postJson(route('patent.annual-fees-management.bulk-store'), [
                'patent_id' => $this->patentId, 'country_id' => $this->countryId,
                'country_detail_id' => $this->mainId, 'start_year' => 1, 'count' => 3,
                'currency' => 'SAR',
            ])
            ->assertOk()
            ->json();

        $this->assertSame(0, DB::table('pt_annual_fee_deadlines')->where('country_detail_id', $this->mainId)->count());
        $this->assertStringContainsString('could not compute due date', $json['message']);
    }

    public function test_bulk_store_auto_calculates_each_year_with_its_case(): void
    {
        $this->actingUser()
            ->postJson(route('patent.annual-fees-management.bulk-store'), [
                'patent_id' => $this->patentId, 'country_id' => $this->countryId,
                'country_detail_id' => $this->mainId, 'start_year' => 1, 'count' => 3,
                'currency' => 'USD',
            ])
            ->assertOk()
            ->assertJson(['success' => true]);

        $rows = DB::table('pt_annual_fee_deadlines')->where('country_detail_id', $this->mainId)
            ->orderBy('fee_year')->get()->keyBy('fee_year');

        $this->assertCount(3, $rows);
        $this->assertSame('2027-01-20', $rows[1]->due_date);
        $this->assertSame('2026-02-01', $rows[2]->due_date);
        $this->assertSame('2026-05-01', $rows[2]->grace_period_end);
        $this->assertSame('2029-01-20', $rows[3]->due_date);
        $this->assertSame('SAR', $rows[2]->currency, 'currency comes from the rule, not the request');
        $this->assertSame('PCT', json_decode($rows[2]->calculation_details, true)['due_date_case']['label']);
        $this->assertSame('Default', json_decode($rows[3]->calculation_details, true)['due_date_case']['label']);
    }

    public function test_bulk_store_with_edited_rows_keeps_audit_trail(): void
    {
        $this->actingUser()
            ->postJson(route('patent.annual-fees-management.bulk-store'), [
                'patent_id' => $this->patentId, 'country_id' => $this->countryId,
                'country_detail_id' => $this->mainId, 'start_year' => 2, 'count' => 2,
                'currency' => 'SAR',
                'fees' => [
                    ['fee_year' => 2, 'official_fee' => 502, 'service_fee' => 0, 'late_fees' => 0, 'due_date' => '2026-02-01'],
                    ['fee_year' => 3, 'official_fee' => 503, 'service_fee' => 0, 'late_fees' => 0, 'due_date' => '2029-06-01'],
                ],
            ])
            ->assertOk()
            ->assertJson(['success' => true]);

        $rows = DB::table('pt_annual_fee_deadlines')->where('country_detail_id', $this->mainId)
            ->get()->keyBy('fee_year');

        $y2 = json_decode($rows[2]->calculation_details, true);
        $this->assertFalse($y2['manual_override']);
        $this->assertSame('2026-05-01', $rows[2]->grace_period_end);

        $y3 = json_decode($rows[3]->calculation_details, true);
        $this->assertTrue($y3['manual_override']);
        $this->assertSame('2029-01-20', $y3['calculated_due_date']);
        $this->assertSame('2029-06-01', $rows[3]->due_date);
    }

    public function test_bulk_store_skips_existing_years(): void
    {
        $this->storeQuick('2026-02-01');

        $json = $this->actingUser()
            ->postJson(route('patent.annual-fees-management.bulk-store'), [
                'patent_id' => $this->patentId, 'country_id' => $this->countryId,
                'country_detail_id' => $this->mainId, 'start_year' => 1, 'count' => 3,
                'currency' => 'SAR',
            ])
            ->assertOk()
            ->json();

        $this->assertSame(1, $json['skipped_count']);
        $this->assertSame(3, DB::table('pt_annual_fee_deadlines')->where('country_detail_id', $this->mainId)->count());
    }
}
