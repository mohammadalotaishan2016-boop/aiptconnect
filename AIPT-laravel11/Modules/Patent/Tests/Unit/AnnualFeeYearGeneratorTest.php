<?php

namespace Modules\Patent\Tests\Unit;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\Patent\Services\AnnualFeeManagementService;
use Modules\Patent\Services\AnnualFeeYearGenerator;
use Tests\TestCase;

/**
 * "Create the annual fee requests due in a calendar year" for all designations, against the testing DB.
 * Everything runs inside a transaction that is rolled back.
 */
class AnnualFeeYearGeneratorTest extends TestCase
{
    private const YEAR = 2026;

    private int $countryId;

    private int $noRuleCountryId;

    /** @var array<string, int> designation ids by fixture key */
    private array $d = [];

    /** @var array<string, int> patent ids by fixture key */
    private array $p = [];

    private ?int $userId = null;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-09-27 10:00:00'));

        foreach (['pt_patent_tkts', 'pt_country_details_tkts', 'pt_official_fee_rules', 'pt_annual_fee_deadlines', 'pt_countries', 'users'] as $table) {
            if (! Schema::hasTable($table)) {
                $this->markTestSkipped("{$table} missing — the testing DB needs the Patent schema.");
            }
        }
        if (! Schema::hasColumn('pt_annual_fee_deadlines', 'country_detail_id')
            || ! Schema::hasColumn('pt_country_details_tkts', 'applicant_type')) {
            $this->markTestSkipped('Testing DB schema is older than production.');
        }

        DB::beginTransaction();
        $this->seedFixture();
    }

    protected function tearDown(): void
    {
        while (DB::transactionLevel() > 0) {
            DB::rollBack();
        }
        Carbon::setTestNow();
        parent::tearDown();
    }

    // ------------------------------------------------------------------ fixture

    private function seedFixture(): void
    {
        $this->countryId = (int) DB::table('pt_countries')->insertGetId(['name' => 'Yearland', 'code' => 'YL']);
        $this->noRuleCountryId = (int) DB::table('pt_countries')->insertGetId(['name' => 'Norule', 'code' => 'NR']);

        $cases = [
            [
                'key' => 'divisional', 'label' => 'Divisional',
                'conditions' => ['application_kind' => 'divisional'],
                'base_date' => 'filing_date', 'base_date_fallbacks' => [],
                'years_formula' => 'fee_year', 'day_rule' => 'same_day',
            ],
            [
                'key' => 'pct', 'label' => 'PCT',
                'conditions' => ['routes' => ['PCT']],
                'base_date' => 'pct_date', 'base_date_fallbacks' => [],
                'years_formula' => 'fee_year', 'day_rule' => 'same_day',
                'grace_period' => ['enabled' => true, 'unit' => 'months', 'amount' => 6, 'end_rule' => 'same_day'],
            ],
        ];
        $rules = [
            'version' => 2,
            'base_date' => 'filing_date',
            'base_date_fallbacks' => [],
            'years_formula' => 'fee_year',
            'day_rule' => 'same_day',
            'cases' => $cases,
        ];
        foreach (['corporate' => 1000, 'individual' => 400] as $type => $fee) {
            for ($year = 1; $year <= 10; $year++) {
                DB::table('pt_official_fee_rules')->insert([
                    'country_id' => $this->countryId,
                    'applicant_type' => $type,
                    'fee_year' => $year,
                    'due_date_month' => 1,
                    'due_date_rules' => json_encode($rules),
                    'official_fee' => $fee + $year,
                    'currency' => 'SAR',
                    'status' => 'active',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        // Regular main: default template forces the rule's month (due_date_month = 1) → fee year 3 due 2026-01-10 (past)
        $this->main('regular', ['filing_date' => '2023-05-10', 'route' => 'Regular']);
        // PCT main (PCT date from the patent) → PCT case, fee year 4 due 2026-11-15, grace 2027-05-15
        $this->main('pct', ['filing_date' => '2025-01-01', 'route' => 'PCT'], ['pct_date' => '2022-11-15', 'route' => 'PCT']);
        // Divisional of the PCT main: inherits PCT route, Divisional case, own filing → fee year 2 due 2026-12-20
        $this->d['divisional'] = $this->detail([
            'table_id' => $this->d['pct'], 'table_type' => 'pt_country_details_tkts', 'filing_date' => '2024-12-20',
        ]);
        // Individual applicant → individual schedule
        $this->main('individual', ['filing_date' => '2021-07-01', 'route' => 'Regular', 'applicant_type' => 'individual']);
        // Leap day through the PCT case (no forced month): 2024-02-29 + 2y → 2026-02-28
        $this->main('leap', ['filing_date' => '2025-05-01', 'route' => 'PCT'], ['pct_date' => '2024-02-29', 'route' => 'PCT']);
        // Calendar boundaries: 2026-01-01 and 2026-12-31 are in; the neighbours are not
        $this->main('jan1', ['filing_date' => '2023-01-01', 'route' => 'Regular']);
        $this->main('dec31', ['filing_date' => '2025-05-01', 'route' => 'PCT'], ['pct_date' => '2022-12-31', 'route' => 'PCT']);

        $this->main('no_dates', ['route' => 'Regular']);
        $this->main('not_due', ['filing_date' => '2026-03-01', 'route' => 'Regular']);
        $this->main('expired', ['filing_date' => '2010-01-01', 'route' => 'Regular']);
        $this->main('exists', ['filing_date' => '2023-06-01', 'route' => 'Regular']);
        $this->main('legacy', ['filing_date' => '2023-06-02', 'route' => 'Regular']);
        $this->main('other_due', ['filing_date' => '2023-06-03', 'route' => 'Regular']);

        $this->deadline($this->d['exists'], $this->p['exists'], 3, '2026-06-01');
        $this->deadline(null, $this->p['legacy'], 3, '2026-06-02');
        $this->deadline($this->d['other_due'], $this->p['other_due'], 5, '2026-03-03');

        // Never scanned
        $this->main('inactive_patent', ['filing_date' => '2023-05-10'], ['application_status' => 'Inactive']);
        $this->main('abandoned_designation', ['filing_date' => '2023-05-10', 'application_status' => 'Abandon']);
        $this->d['design'] = $this->detail(['table_id' => 999999, 'table_type' => 'pt_design_tkts', 'filing_date' => '2023-05-10']);

        // Different country without rules
        $this->main('no_rule', ['filing_date' => '2023-05-10', 'country_id' => $this->noRuleCountryId]);
    }

    private function main(string $key, array $detail, array $patent = []): void
    {
        $this->p[$key] = (int) DB::table('pt_patent_tkts')->insertGetId(array_merge([
            'application_title' => "Year gen {$key}",
            'aipt_ref' => "YG-{$key}",
            'application_status' => 'Active',
            'route' => 'Regular',
            'created_at' => '2020-01-01 00:00:00',
            'updated_at' => now(),
        ], $patent));

        $this->d[$key] = $this->detail(array_merge([
            'table_id' => $this->p[$key],
            'table_type' => 'pt_patent_tkts',
            'aipt_ref' => "YG-{$key}",
            'filing_no' => "F-{$key}",
        ], $detail));
    }

    private function detail(array $attrs): int
    {
        return (int) DB::table('pt_country_details_tkts')->insertGetId(array_merge([
            'country_id' => $this->countryId,
            'client_ref' => '',
            'aipt_ref' => '',
            'created_at' => now(),
            'updated_at' => now(),
        ], $attrs));
    }

    private function deadline(?int $detailId, int $patentId, int $feeYear, string $due): int
    {
        return (int) DB::table('pt_annual_fee_deadlines')->insertGetId([
            'patent_id' => $patentId,
            'country_id' => $this->countryId,
            'country_detail_id' => $detailId,
            'fee_year' => $feeYear,
            'due_date' => $due,
            'base_fee_amount' => 0,
            'total_amount_due' => 0,
            'amount_usd' => 0,
            'status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function generator(): AnnualFeeYearGenerator
    {
        return app(AnnualFeeYearGenerator::class);
    }

    /** Full plan (all pages) restricted to the fixture country. */
    private function fullPlan(array $filters = [], int $limit = 300, int $year = self::YEAR): array
    {
        $filters += ['country_id' => $this->countryId];
        $all = ['items' => [], 'skipped' => [], 'samples' => [], 'designations' => 0, 'pages' => 0];
        $after = 0;
        do {
            $page = $this->generator()->plan($year, $filters, $after, $limit);
            $all['items'] = array_merge($all['items'], $page['items']);
            $all['samples'] = array_merge($all['samples'], $page['skipped_samples']);
            foreach ($page['skipped'] as $k => $v) {
                $all['skipped'][$k] = ($all['skipped'][$k] ?? 0) + $v;
            }
            $all['designations'] += $page['designations'];
            $all['pages']++;
            $after = (int) $page['last_id'];
        } while ($page['has_more']);

        return $all;
    }

    private function itemsByKey(array $items): array
    {
        $flip = array_flip($this->d);
        $out = [];
        foreach ($items as $item) {
            $out[$flip[$item['country_detail_id']] . ':' . $item['fee_year']] = $item;
        }
        ksort($out);

        return $out;
    }

    private function actingUser(): static
    {
        $this->userId = (int) DB::table('users')->insertGetId([
            'name' => 'Year Gen Tester', 'username' => 'yg_' . uniqid(), 'gender' => 'male',
            'email' => 'yg_' . uniqid() . '@example.test', 'password' => bcrypt('secret'),
            'status' => 1, 'login_status' => 0, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $user = new User();
        $user->id = $this->userId;
        $user->exists = true;

        return $this->actingAs($user);
    }

    private function createdRows(): \Illuminate\Support\Collection
    {
        return DB::table('pt_annual_fee_deadlines')
            ->where('country_id', $this->countryId)
            ->where('notes', 'like', 'Generated by bulk annual fee run%')
            ->get()
            ->keyBy(fn ($r) => array_flip($this->d)[$r->country_detail_id] . ':' . $r->fee_year);
    }

    // ------------------------------------------------------------------ planning

    public function test_plan_picks_exactly_the_fee_years_due_in_the_year(): void
    {
        $plan = $this->fullPlan();
        $items = $this->itemsByKey($plan['items']);

        $this->assertSame([
            'dec31:4', 'divisional:2', 'individual:5', 'jan1:3', 'leap:2', 'pct:4', 'regular:3',
        ], array_keys($items));

        $this->assertSame('2026-01-10', $items['regular:3']['due_date'], 'default template forces the rule month (January)');
        $this->assertSame('Default', $items['regular:3']['case']);
        $this->assertTrue($items['regular:3']['past_due']);

        $this->assertSame('2026-11-15', $items['pct:4']['due_date'], 'PCT case uses the patent PCT date');
        $this->assertSame('2027-05-15', $items['pct:4']['grace_period_end']);
        $this->assertSame('PCT', $items['pct:4']['case']);
        $this->assertFalse($items['pct:4']['past_due']);

        $this->assertSame('2026-12-20', $items['divisional:2']['due_date']);
        $this->assertSame('Divisional', $items['divisional:2']['case']);
        $this->assertTrue($items['divisional:2']['is_divisional']);
        $this->assertSame('PCT', $items['divisional:2']['route'], 'route inherited from the parent designation');
        $this->assertSame($this->p['pct'], $items['divisional:2']['patent_id'], 'divisional belongs to the main patent');

        $this->assertSame('2026-02-28', $items['leap:2']['due_date']);
        $this->assertSame('2026-01-01', $items['jan1:3']['due_date']);
        $this->assertSame('2026-12-31', $items['dec31:4']['due_date']);
    }

    public function test_calendar_neighbours_are_excluded(): void
    {
        $items2025 = $this->itemsByKey($this->fullPlan([], 300, 2025)['items']);
        $items2027 = $this->itemsByKey($this->fullPlan([], 300, 2027)['items']);

        $this->assertSame('2025-12-31', $items2025['dec31:3']['due_date']);
        $this->assertArrayNotHasKey('jan1:3', $items2025);
        $this->assertSame('2027-01-01', $items2027['jan1:4']['due_date']);
        $this->assertArrayNotHasKey('dec31:4', $items2027);
    }

    public function test_applicant_type_selects_the_matching_schedule(): void
    {
        $items = $this->itemsByKey($this->fullPlan()['items']);

        $this->assertSame(405.0, $items['individual:5']['official_fee']);
        $this->assertSame('individual', $items['individual:5']['rule_applicant_type']);
        $this->assertSame(1003.0, $items['regular:3']['official_fee'], 'no applicant type → corporate first');
        $this->assertSame('SAR', $items['regular:3']['currency']);
    }

    public function test_skip_reasons_are_reported(): void
    {
        $plan = $this->fullPlan();

        $this->assertSame([
            'already_exists' => 2,
            'beyond_last_rule_year' => 1,
            'no_dates' => 1,
            'not_due_in_year' => 1,
            'other_fee_due_in_year' => 1,
        ], collect($plan['skipped'])->sortKeys()->all());

        $samples = collect($plan['samples'])->keyBy(fn ($s) => array_flip($this->d)[$s['country_detail_id']]);
        $this->assertSame('already_exists', $samples['exists']['reason']);
        $this->assertSame('already_exists', $samples['legacy']['reason'], 'legacy rows without country_detail_id count for the main designation');
        $this->assertSame('other_fee_due_in_year', $samples['other_due']['reason']);
        $this->assertSame(3, $samples['other_due']['fee_year']);
    }

    public function test_country_without_rules_is_reported_as_no_rule(): void
    {
        $plan = $this->fullPlan(['country_id' => $this->noRuleCountryId]);

        $this->assertSame([], $plan['items']);
        $this->assertSame(['no_rule' => 1], $plan['skipped']);
    }

    public function test_inactive_abandoned_and_design_designations_are_not_scanned(): void
    {
        $plan = $this->fullPlan();
        $scanned = 16 - 3; // 16 fixture designations in Yearland minus inactive patent, abandoned, design

        $this->assertSame($scanned, $plan['designations']);
        $this->assertSame($scanned, $this->generator()->totalDesignations(['country_id' => $this->countryId]));

        $ids = array_column($plan['items'], 'country_detail_id');
        foreach (['inactive_patent', 'abandoned_designation', 'design'] as $key) {
            $this->assertNotContains($this->d[$key], $ids);
        }
    }

    public function test_divisional_of_an_inactive_patent_is_not_scanned(): void
    {
        DB::table('pt_patent_tkts')->where('id', $this->p['pct'])->update(['application_status' => 'Closed']);

        $keys = array_keys($this->itemsByKey($this->fullPlan()['items']));

        $this->assertNotContains('pct:4', $keys);
        $this->assertNotContains('divisional:2', $keys);
    }

    public function test_exclude_past_due_option(): void
    {
        $plan = $this->fullPlan(['include_past_due' => false]);

        $this->assertSame(['dec31:4', 'divisional:2', 'pct:4'], array_keys($this->itemsByKey($plan['items'])));
        $this->assertSame(4, $plan['skipped']['past_due']); // regular, individual, leap, jan1
    }

    public function test_route_filter_uses_the_effective_route(): void
    {
        $keys = array_keys($this->itemsByKey($this->fullPlan(['route' => 'PCT'])['items']));

        $this->assertSame(['dec31:4', 'divisional:2', 'leap:2', 'pct:4'], $keys);
    }

    public function test_paging_is_complete_and_has_no_duplicates(): void
    {
        $single = $this->fullPlan([], 300);
        $paged = $this->fullPlan([], 2);

        $this->assertGreaterThan(5, $paged['pages']);
        $this->assertSame(array_keys($this->itemsByKey($single['items'])), array_keys($this->itemsByKey($paged['items'])));
        $this->assertEquals(collect($single['skipped'])->sortKeys()->all(), collect($paged['skipped'])->sortKeys()->all());
        $this->assertSame($single['designations'], $paged['designations']);
    }

    public function test_plan_matches_the_authoritative_calculate_fees(): void
    {
        $service = app(AnnualFeeManagementService::class);

        foreach ($this->fullPlan()['items'] as $item) {
            $auto = $service->calculateFees($item['patent_id'], $item['country_id'], $item['fee_year'], null, $item['country_detail_id']);
            $this->assertSame($item['due_date'], $auto['due_date'], "due date for detail {$item['country_detail_id']} year {$item['fee_year']}");
            $this->assertSame($item['grace_period_end'], $auto['grace_period_end']);
            $this->assertSame($item['official_fee_rule_id'], (int) $auto['official_fee_rule_id']);
            $this->assertTrue($auto['due_date_reliable']);
        }
    }

    public function test_year_outside_the_allowed_range_is_rejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->generator()->plan(1999);
    }

    // ------------------------------------------------------------------ execution

    public function test_execute_creates_complete_requests(): void
    {
        $this->actingUser();
        $result = $this->generator()->execute(self::YEAR, [
            'country_id' => $this->countryId, 'service_fee' => 75.5, 'notes' => 'Q3 batch',
        ], 0, 100, $this->userId);

        $this->assertCount(7, $result['created']);
        $this->assertSame([], $result['errors']);
        $this->assertFalse($result['has_more']);

        $rows = $this->createdRows();
        $this->assertCount(7, $rows);

        $pct = $rows['pct:4'];
        $this->assertSame('2026-11-15', $pct->due_date);
        $this->assertSame('2027-05-15', $pct->grace_period_end);
        $this->assertEquals(1004, $pct->official_fee);
        $this->assertEquals(75.5, $pct->service_fee);
        $this->assertEquals(0, $pct->late_fees, 'not overdue yet');
        $this->assertEquals(1079.5, $pct->total_amount_due);
        $this->assertSame('SAR', $pct->currency);
        $this->assertSame('pending', $pct->status);
        $this->assertSame($this->userId, (int) $pct->created_by);
        $this->assertSame($this->p['pct'], (int) $pct->patent_id);
        $this->assertSame('F-pct', $pct->filing_no);
        $this->assertSame('Generated by bulk annual fee run for 2026 — Q3 batch', $pct->notes);

        $details = json_decode($pct->calculation_details, true);
        $this->assertSame('PCT', $details['due_date_case']['label']);
        $this->assertSame('official_fee_rule', $details['due_date_source']);
        $this->assertSame(2026, $details['bulk_year_run']['year']);
        $this->assertFalse($details['manual_override']);

        $div = $rows['divisional:2'];
        $this->assertSame($this->d['divisional'], (int) $div->country_detail_id);
        $this->assertSame($this->p['pct'], (int) $div->patent_id);
        $this->assertSame('Divisional', json_decode($div->calculation_details, true)['due_date_case']['label']);

        $this->assertSame(405.0 + 75.5, (float) $rows['individual:5']->total_amount_due);
        $this->assertSame('2026-02-28', $rows['leap:2']->due_date);

        if (Schema::hasTable('pt_annual_fee_history')) {
            $this->assertSame(7, DB::table('pt_annual_fee_history')->whereIn('deadline_id', $rows->pluck('id'))->where('action', 'created')->count());
        }
    }

    public function test_execute_applies_penalties_for_past_due_fees(): void
    {
        $penalty = ['enabled' => true, 'period_unit' => 'months', 'tiers' => [
            ['from' => 1, 'to' => 1, 'type' => 'multiplier', 'value' => 1.0, 'label' => 'Normal'],
            ['from' => 2, 'to' => null, 'type' => 'surcharge_percent', 'value' => 10, 'label' => 'Late'],
        ]];
        DB::table('pt_official_fee_rules')->where('country_id', $this->countryId)->update(['penalty_rules' => json_encode($penalty)]);

        $this->actingUser();
        $this->generator()->execute(self::YEAR, ['country_id' => $this->countryId], 0, 100, $this->userId);
        $rows = $this->createdRows();

        $service = app(AnnualFeeManagementService::class);
        $auto = $service->calculateFees($this->p['regular'], $this->countryId, 3, null, $this->d['regular']);
        $this->assertGreaterThan(0, $auto['late_fees']);
        $this->assertEquals($auto['late_fees'], $rows['regular:3']->late_fees, 'past-due fee carries the rule penalty');
        $this->assertEquals(0, $rows['pct:4']->late_fees);
    }

    public function test_execute_is_idempotent(): void
    {
        $this->actingUser();
        $this->generator()->execute(self::YEAR, ['country_id' => $this->countryId], 0, 100, $this->userId);
        $second = $this->generator()->execute(self::YEAR, ['country_id' => $this->countryId], 0, 100, $this->userId);

        $this->assertSame([], $second['created']);
        $this->assertSame(2 + 7, $second['skipped']['already_exists']);
        $this->assertCount(7, $this->createdRows());
    }

    public function test_execute_in_small_chunks_equals_one_pass(): void
    {
        $this->actingUser();
        $after = 0;
        $created = 0;
        $pages = 0;
        do {
            $r = $this->generator()->execute(self::YEAR, ['country_id' => $this->countryId], $after, 3, $this->userId);
            $created += count($r['created']);
            $after = (int) $r['last_id'];
            $pages++;
        } while ($r['has_more']);

        $this->assertGreaterThan(3, $pages);
        $this->assertSame(7, $created);
        $this->assertCount(7, $this->createdRows());
    }

    public function test_execute_rechecks_inside_the_transaction(): void
    {
        $this->actingUser();
        $stalePlan = $this->generator()->plan(self::YEAR, ['country_id' => $this->countryId]);
        $items = $this->itemsByKey($stalePlan['items']);

        // A request was added for "regular" and the PCT date of "pct" changed after the plan was made.
        $this->deadline($this->d['regular'], $this->p['regular'], 3, '2026-05-10');
        DB::table('pt_patent_tkts')->where('id', $this->p['pct'])->update(['pct_date' => '2022-12-01']);

        $generator = new class(app(AnnualFeeManagementService::class), $stalePlan) extends AnnualFeeYearGenerator {
            public function __construct(AnnualFeeManagementService $fees, private array $stale)
            {
                parent::__construct($fees);
            }

            public function plan(int $year, array $filters = [], int $afterId = 0, int $limit = 300): array
            {
                return $this->stale;
            }
        };

        $result = $generator->execute(self::YEAR, ['country_id' => $this->countryId], 0, 100, $this->userId);

        $this->assertSame(1, $result['skipped']['changed'] ?? 0, 'PCT date moved → calculated date differs from the preview');
        $this->assertSame(2 + 1, $result['skipped']['already_exists']);
        $this->assertCount(count($items) - 2, $result['created']);
        $this->assertArrayNotHasKey('pct:4', $this->createdRows()->all());
    }

    public function test_one_failing_row_does_not_stop_the_others(): void
    {
        $this->actingUser();
        $failId = $this->d['leap'];
        $service = new class extends AnnualFeeManagementService {
            public ?int $failDetailId = null;

            public function createDeadline(array $data): int
            {
                if ((int) ($data['country_detail_id'] ?? 0) === $this->failDetailId) {
                    throw new \RuntimeException('simulated insert failure');
                }

                return parent::createDeadline($data);
            }
        };
        $service->failDetailId = $failId;

        $result = (new AnnualFeeYearGenerator($service))->execute(self::YEAR, ['country_id' => $this->countryId], 0, 100, $this->userId);

        $this->assertCount(6, $result['created']);
        $this->assertCount(1, $result['errors']);
        $this->assertSame($failId, $result['errors'][0]['country_detail_id']);
        $this->assertSame('simulated insert failure', $result['errors'][0]['message']);
        $this->assertArrayNotHasKey('leap:2', $this->createdRows()->all(), 'failed row rolled back');
    }

    public function test_negative_service_fee_is_clamped(): void
    {
        $this->actingUser();
        $this->generator()->execute(self::YEAR, ['country_id' => $this->countryId, 'service_fee' => -50], 0, 100, $this->userId);

        $this->assertEquals(0, $this->createdRows()['regular:3']->service_fee);
    }

    // ------------------------------------------------------------------ HTTP

    public function test_preview_endpoint(): void
    {
        $json = $this->actingUser()
            ->getJson(route('patent.annual-fees-management.year-generation.preview', [
                'year' => self::YEAR, 'country_id' => $this->countryId,
            ]))
            ->assertOk()
            ->json();

        $this->assertTrue($json['success']);
        $this->assertSame(13, $json['total_designations']);
        $this->assertCount(7, $json['items']);
        $this->assertFalse($json['has_more']);

        $paged = $this->getJson(route('patent.annual-fees-management.year-generation.preview', [
            'year' => self::YEAR, 'country_id' => $this->countryId, 'after_id' => $this->d['regular'], 'limit' => 2,
        ]))->assertOk()->json();
        $this->assertNull($paged['total_designations'], 'total only on the first page');
        $this->assertSame(2, $paged['designations']);
        $this->assertTrue($paged['has_more']);

        $noPast = $this->getJson(route('patent.annual-fees-management.year-generation.preview', [
            'year' => self::YEAR, 'country_id' => $this->countryId, 'include_past_due' => 0,
        ]))->assertOk()->json();
        $this->assertCount(3, $noPast['items']);

        $this->assertSame(0, DB::table('pt_annual_fee_deadlines')->where('country_id', $this->countryId)->where('notes', 'like', 'Generated%')->count(), 'preview never writes');
    }

    public function test_preview_validation(): void
    {
        $this->actingUser();
        $url = fn (array $q) => route('patent.annual-fees-management.year-generation.preview', $q);

        $this->getJson($url(['year' => 1999]))->assertStatus(422);
        $this->getJson($url([]))->assertStatus(422);
        $this->getJson($url(['year' => 'abc']))->assertStatus(422);
        $this->getJson($url(['year' => 2026, 'route' => 'Bogus']))->assertStatus(422);
        $this->getJson($url(['year' => 2026, 'country_id' => 99999999]))->assertStatus(422);
        $this->getJson($url(['year' => 2026, 'limit' => 5000]))->assertStatus(422);
    }

    public function test_execute_endpoint_creates_and_is_repeatable(): void
    {
        $this->actingUser();
        $payload = ['year' => self::YEAR, 'country_id' => $this->countryId, 'service_fee' => 10, 'include_past_due' => 1];

        $json = $this->postJson(route('patent.annual-fees-management.year-generation.execute'), $payload)->assertOk()->json();
        $this->assertTrue($json['success']);
        $this->assertCount(7, $json['created']);
        $this->assertSame($this->userId, (int) DB::table('pt_annual_fee_deadlines')->find($json['created'][0]['id'])->created_by);

        $again = $this->postJson(route('patent.annual-fees-management.year-generation.execute'), $payload)->assertOk()->json();
        $this->assertSame([], $again['created']);
    }

    public function test_execute_endpoint_validation(): void
    {
        $this->actingUser();
        $url = route('patent.annual-fees-management.year-generation.execute');

        $this->postJson($url, ['year' => 2026, 'service_fee' => -1])->assertStatus(422);
        $this->postJson($url, ['year' => 2026, 'notes' => str_repeat('x', 501)])->assertStatus(422);
        $this->postJson($url, ['year' => 2101])->assertStatus(422);
        $this->assertCount(0, $this->createdRows());
    }

    public function test_execute_endpoint_refuses_a_concurrent_run(): void
    {
        $this->actingUser();
        $lock = Cache::lock('patent:annual-fee-year-run:' . self::YEAR, 300);
        $this->assertTrue($lock->get());

        try {
            $this->postJson(route('patent.annual-fees-management.year-generation.execute'), [
                'year' => self::YEAR, 'country_id' => $this->countryId,
            ])->assertStatus(423);
            $this->assertCount(0, $this->createdRows());

            // Another year is not blocked
            $this->postJson(route('patent.annual-fees-management.year-generation.execute'), [
                'year' => 2027, 'country_id' => $this->countryId,
            ])->assertOk();
        } finally {
            $lock->release();
        }

        $this->postJson(route('patent.annual-fees-management.year-generation.execute'), [
            'year' => self::YEAR, 'country_id' => $this->countryId,
        ])->assertOk();
    }

    public function test_endpoints_require_authentication(): void
    {
        $this->getJson(route('patent.annual-fees-management.year-generation.preview', ['year' => 2026]))->assertStatus(401);
        $this->postJson(route('patent.annual-fees-management.year-generation.execute'), ['year' => 2026])->assertStatus(401);
    }

    public function test_list_page_renders_the_generate_button_and_modal(): void
    {
        $html = $this->actingUser()->get(route('patent.annual-fees-management.index'))->assertOk()->getContent();

        $this->assertStringContainsString('id="ygOpenBtn"', $html);
        $this->assertStringContainsString('id="yearGenModal"', $html);
        $this->assertStringContainsString('year-generation\/preview', $html);
        $this->assertStringContainsString('<option value="2026" selected>2026</option>', $html);
    }
}
