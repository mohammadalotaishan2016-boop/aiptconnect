<?php

namespace Modules\Patent\Tests\Unit;

use Carbon\Carbon;
use InvalidArgumentException;
use Modules\Patent\Support\OfficialFeeDueDateCalculator;
use Tests\TestCase;

/**
 * Deep coverage for OfficialFeeDueDateCalculator — bases, formulas, day rules,
 * grace, fallbacks, leap years, force-month, presets, request validation, ranges.
 */
class OfficialFeeDueDateCalculatorDeepTest extends TestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    // ─── Base date resolution & fallbacks ───────────────────────────────────

    public function test_prefers_primary_base_over_fallbacks(): void
    {
        $result = OfficialFeeDueDateCalculator::calculate(1, [
            'base_date' => 'grant_date',
            'base_date_fallbacks' => ['filing_date', 'pct_date'],
            'years_formula' => 'fee_year',
            'day_rule' => 'same_day',
        ], [
            'grant_date' => '2022-06-01',
            'filing_date' => '2018-01-01',
            'pct_date' => '2017-01-01',
        ]);

        $this->assertSame('grant_date', $result['base_date_used']);
        $this->assertSame('2023-06-01', $result['due_date']->toDateString());
        $this->assertEmpty($result['warnings']);
    }

    public function test_fallback_chain_pct_then_priority_when_filing_missing(): void
    {
        // Mirrors Saudi-style rules used on country-details (filing → pct → priority)
        $result = OfficialFeeDueDateCalculator::calculate(1, [
            'base_date' => 'filing_date',
            'base_date_fallbacks' => ['pct_date', 'priority_date'],
            'years_formula' => 'fee_year',
            'day_rule' => 'same_day',
            'force_month' => 1,
        ], [
            'pct_date' => '2024-05-27',
            'priority_date' => '2023-05-26',
        ]);

        $this->assertSame('pct_date', $result['base_date_used']);
        $this->assertSame('2025-01-27', $result['due_date']->toDateString());
        $this->assertNotEmpty($result['warnings']);
    }

    public function test_priority_used_when_filing_and_pct_missing(): void
    {
        $result = OfficialFeeDueDateCalculator::calculate(2, [
            'base_date' => 'filing_date',
            'base_date_fallbacks' => ['pct_date', 'priority_date'],
            'years_formula' => 'fee_year',
            'day_rule' => 'same_day',
        ], [
            'priority_date' => '2020-08-15',
        ]);

        $this->assertSame('priority_date', $result['base_date_used']);
        $this->assertSame('2022-08-15', $result['due_date']->toDateString());
    }

    public function test_national_phase_entry_base(): void
    {
        $result = OfficialFeeDueDateCalculator::calculate(1, [
            'base_date' => 'national_phase_entry_date',
            'years_formula' => 'fee_year',
            'day_rule' => 'same_day',
        ], [
            'national_phase_entry_date' => '2021-11-30',
        ]);

        $this->assertSame('2022-11-30', $result['due_date']->toDateString());
    }

    public function test_publication_base(): void
    {
        $result = OfficialFeeDueDateCalculator::calculate(3, [
            'base_date' => 'publication_date',
            'years_formula' => 'fee_year',
            'day_rule' => 'same_day',
        ], [
            'publication_date' => '2019-02-14',
        ]);

        $this->assertSame('2022-02-14', $result['due_date']->toDateString());
    }

    public function test_custom_date_base(): void
    {
        $result = OfficialFeeDueDateCalculator::calculate(1, [
            'base_date' => 'custom_date',
            'years_formula' => 'fee_year',
            'day_rule' => 'same_day',
        ], [
            'custom_date' => '2015-12-31',
        ]);

        $this->assertSame('2016-12-31', $result['due_date']->toDateString());
    }

    public function test_empty_base_dates_throw(): void
    {
        $this->expectException(InvalidArgumentException::class);
        OfficialFeeDueDateCalculator::calculate(1, [
            'base_date' => 'filing_date',
            'base_date_fallbacks' => ['pct_date'],
        ], [
            'filing_date' => '',
            'pct_date' => null,
        ]);
    }

    public function test_unparseable_garbage_date_falls_through_and_throws(): void
    {
        $this->expectException(InvalidArgumentException::class);
        OfficialFeeDueDateCalculator::calculate(1, [
            'base_date' => 'filing_date',
        ], [
            'filing_date' => 'not-a-date',
        ]);
    }

    // ─── Year formulas ──────────────────────────────────────────────────────

    public function test_fee_year_formula_years_1_through_5(): void
    {
        $ctx = ['filing_date' => '2020-01-10'];
        $cfg = [
            'base_date' => 'filing_date',
            'years_formula' => 'fee_year',
            'day_rule' => 'same_day',
        ];

        $this->assertSame('2021-01-10', OfficialFeeDueDateCalculator::calculate(1, $cfg, $ctx)['due_date']->toDateString());
        $this->assertSame('2022-01-10', OfficialFeeDueDateCalculator::calculate(2, $cfg, $ctx)['due_date']->toDateString());
        $this->assertSame('2023-01-10', OfficialFeeDueDateCalculator::calculate(3, $cfg, $ctx)['due_date']->toDateString());
        $this->assertSame('2024-01-10', OfficialFeeDueDateCalculator::calculate(4, $cfg, $ctx)['due_date']->toDateString());
        $this->assertSame('2025-01-10', OfficialFeeDueDateCalculator::calculate(5, $cfg, $ctx)['due_date']->toDateString());
    }

    public function test_fee_year_minus_one_year_1_is_same_anniversary_year(): void
    {
        // Year 1 → +0 years = filing anniversary year itself (same day)
        $result = OfficialFeeDueDateCalculator::calculate(1, [
            'base_date' => 'filing_date',
            'years_formula' => 'fee_year_minus_one',
            'day_rule' => 'same_day',
        ], [
            'filing_date' => '2020-03-15',
        ]);

        $this->assertSame(0, $result['years_added']);
        $this->assertSame('2020-03-15', $result['due_date']->toDateString());
    }

    public function test_fixed_offset_ignores_fee_year_for_year_component(): void
    {
        $cfg = [
            'base_date' => 'filing_date',
            'years_formula' => 'fixed_offset',
            'years_offset' => 2,
            'day_rule' => 'same_day',
        ];
        $ctx = ['filing_date' => '2018-05-01'];

        $y1 = OfficialFeeDueDateCalculator::calculate(1, $cfg, $ctx);
        $y10 = OfficialFeeDueDateCalculator::calculate(10, $cfg, $ctx);

        $this->assertSame(2, $y1['years_added']);
        $this->assertSame(2, $y10['years_added']);
        $this->assertSame('2020-05-01', $y1['due_date']->toDateString());
        $this->assertSame('2020-05-01', $y10['due_date']->toDateString());
    }

    public function test_fee_year_plus_offset_saudi_pct_plus_style(): void
    {
        // Year N → PCT + (N + 1) when offset=1 → Y1=PCT+2
        $cfg = [
            'base_date' => 'pct_date',
            'years_formula' => 'fee_year_plus_offset',
            'years_offset' => 1,
            'day_rule' => 'same_day',
        ];
        $ctx = ['pct_date' => '2019-06-10'];

        $this->assertSame('2021-06-10', OfficialFeeDueDateCalculator::calculate(1, $cfg, $ctx)['due_date']->toDateString());
        $this->assertSame('2022-06-10', OfficialFeeDueDateCalculator::calculate(2, $cfg, $ctx)['due_date']->toDateString());
        $this->assertSame('2023-06-10', OfficialFeeDueDateCalculator::calculate(3, $cfg, $ctx)['due_date']->toDateString());
    }

    public function test_months_offset_applies_before_same_day_clamp(): void
    {
        // day_rule=same_day re-applies the base calendar day after year/month math,
        // so days_offset is overwritten by same-day alignment (documented behaviour).
        $result = OfficialFeeDueDateCalculator::calculate(1, [
            'base_date' => 'filing_date',
            'years_formula' => 'fee_year',
            'months_offset' => 2,
            'days_offset' => 5,
            'day_rule' => 'same_day',
        ], [
            'filing_date' => '2020-01-10',
        ]);

        $this->assertSame('2021-03-10', $result['due_date']->toDateString());
        $this->assertSame(2, $result['months_added']);
        $this->assertSame(5, $result['days_added']);
    }

    public function test_days_offset_survives_with_end_of_month_rule(): void
    {
        $result = OfficialFeeDueDateCalculator::calculate(1, [
            'base_date' => 'filing_date',
            'years_formula' => 'fee_year',
            'days_offset' => 10,
            'day_rule' => 'end_of_month',
        ], [
            'filing_date' => '2020-01-15',
        ]);

        // +1y +10d → Jan 25 2021 → end of month
        $this->assertSame('2021-01-31', $result['due_date']->toDateString());
    }

    // ─── Day rules ──────────────────────────────────────────────────────────

    public function test_end_of_month_day_rule(): void
    {
        $result = OfficialFeeDueDateCalculator::calculate(1, [
            'base_date' => 'filing_date',
            'years_formula' => 'fee_year',
            'day_rule' => 'end_of_month',
        ], [
            'filing_date' => '2020-02-15',
        ]);

        $this->assertSame('2021-02-28', $result['due_date']->toDateString());
    }

    public function test_end_of_month_leap_year_february(): void
    {
        $result = OfficialFeeDueDateCalculator::calculate(4, [
            'base_date' => 'filing_date',
            'years_formula' => 'fee_year',
            'day_rule' => 'end_of_month',
        ], [
            'filing_date' => '2020-02-29', // leap day
        ]);

        // 2020+4 = 2024 (leap) end of Feb
        $this->assertSame('2024-02-29', $result['due_date']->toDateString());
    }

    public function test_start_of_month_day_rule(): void
    {
        $result = OfficialFeeDueDateCalculator::calculate(2, [
            'base_date' => 'filing_date',
            'years_formula' => 'fee_year',
            'day_rule' => 'start_of_month',
        ], [
            'filing_date' => '2019-07-18',
        ]);

        $this->assertSame('2021-07-01', $result['due_date']->toDateString());
    }

    public function test_fixed_day_of_month(): void
    {
        $result = OfficialFeeDueDateCalculator::calculate(1, [
            'base_date' => 'filing_date',
            'years_formula' => 'fee_year',
            'day_rule' => 'fixed_day',
            'fixed_day' => 15,
        ], [
            'filing_date' => '2020-03-28',
        ]);

        $this->assertSame('2021-03-15', $result['due_date']->toDateString());
    }

    public function test_fixed_day_clamped_to_month_length(): void
    {
        $result = OfficialFeeDueDateCalculator::calculate(1, [
            'base_date' => 'filing_date',
            'years_formula' => 'fee_year',
            'day_rule' => 'fixed_day',
            'fixed_day' => 31,
        ], [
            'filing_date' => '2020-04-01',
        ]);

        // April has 30 days
        $this->assertSame('2021-04-30', $result['due_date']->toDateString());
    }

    public function test_end_of_year_day_rule(): void
    {
        $result = OfficialFeeDueDateCalculator::calculate(2, [
            'base_date' => 'filing_date',
            'years_formula' => 'fee_year',
            'day_rule' => 'end_of_year',
        ], [
            'filing_date' => '2018-06-01',
        ]);

        $this->assertSame('2020-12-31', $result['due_date']->toDateString());
    }

    public function test_same_day_from_leap_day_to_non_leap_year(): void
    {
        $result = OfficialFeeDueDateCalculator::calculate(1, [
            'base_date' => 'filing_date',
            'years_formula' => 'fee_year',
            'day_rule' => 'same_day',
        ], [
            'filing_date' => '2020-02-29',
        ]);

        // No overflow: leap-day anniversaries fall on 28 Feb in common years, not in March
        $this->assertSame('2021-02-28', $result['due_date']->toDateString());

        $monthEnd = OfficialFeeDueDateCalculator::calculate(1, [
            'base_date' => 'filing_date',
            'years_formula' => 'fee_year',
            'months_offset' => 1,
            'day_rule' => 'same_day',
        ], ['filing_date' => '2023-01-31']);
        $this->assertSame('2024-02-29', $monthEnd['due_date']->toDateString(), '31 Jan + 1y + 1m stays in February');

        $endOfMonth = OfficialFeeDueDateCalculator::calculate(1, [
            'base_date' => 'filing_date',
            'years_formula' => 'fixed_offset',
            'months_offset' => 1,
            'day_rule' => 'end_of_month',
        ], ['filing_date' => '2023-01-31']);
        $this->assertSame('2023-02-28', $endOfMonth['due_date']->toDateString());
    }

    // ─── Force month (legacy Saudi-style) ───────────────────────────────────

    public function test_force_month_january_with_pct_fallback_scenario_7635(): void
    {
        // Real scenario: country-details/7635 Saudi Y1 rule
        $result = OfficialFeeDueDateCalculator::calculate(1, [
            'base_date' => 'filing_date',
            'base_date_fallbacks' => ['pct_date', 'priority_date'],
            'years_formula' => 'fee_year',
            'day_rule' => 'same_day',
            'force_month' => 1,
        ], [
            'pct_date' => '2024-05-27',
            'priority_date' => '2023-05-26',
        ]);

        $this->assertSame('2025-01-27', $result['due_date']->toDateString());
    }

    public function test_force_month_july_year_2_scenario_7635(): void
    {
        $result = OfficialFeeDueDateCalculator::calculate(2, [
            'base_date' => 'filing_date',
            'base_date_fallbacks' => ['pct_date', 'priority_date'],
            'years_formula' => 'fee_year',
            'day_rule' => 'same_day',
            'force_month' => 7,
        ], [
            'pct_date' => '2024-05-27',
        ]);

        $this->assertSame('2026-07-27', $result['due_date']->toDateString());
    }

    public function test_force_month_clamps_day_when_target_month_shorter(): void
    {
        $result = OfficialFeeDueDateCalculator::calculate(1, [
            'base_date' => 'filing_date',
            'years_formula' => 'fee_year',
            'day_rule' => 'same_day',
            'force_month' => 2, // Feb
        ], [
            'filing_date' => '2019-01-31',
        ]);

        // 2020 is leap → Feb 29
        $this->assertSame('2020-02-29', $result['due_date']->toDateString());
    }

    public function test_legacy_due_date_month_without_json_rules(): void
    {
        $result = OfficialFeeDueDateCalculator::calculate(3, null, [
            'filing_date' => '2018-09-12',
        ], 6);

        $this->assertSame(6, $result['config']['force_month']);
        $this->assertSame('2021-06-12', $result['due_date']->toDateString());
    }

    // ─── Grace period ───────────────────────────────────────────────────────

    public function test_grace_months_same_day(): void
    {
        $result = OfficialFeeDueDateCalculator::calculate(1, [
            'base_date' => 'filing_date',
            'years_formula' => 'fee_year',
            'day_rule' => 'same_day',
            'grace_period' => [
                'enabled' => true,
                'unit' => 'months',
                'amount' => 6,
                'end_rule' => 'same_day',
            ],
        ], [
            'filing_date' => '2020-01-15',
        ]);

        $this->assertSame('2021-01-15', $result['due_date']->toDateString());
        $this->assertSame('2021-07-15', $result['grace_period_end']->toDateString());
    }

    public function test_grace_days(): void
    {
        $result = OfficialFeeDueDateCalculator::calculate(1, [
            'base_date' => 'filing_date',
            'years_formula' => 'fee_year',
            'day_rule' => 'same_day',
            'grace_period' => [
                'enabled' => true,
                'unit' => 'days',
                'amount' => 30,
                'end_rule' => 'same_day',
            ],
        ], [
            'filing_date' => '2020-01-01',
        ]);

        $this->assertSame('2021-01-31', $result['grace_period_end']->toDateString());
    }

    public function test_grace_disabled_yields_null_end(): void
    {
        $result = OfficialFeeDueDateCalculator::calculate(1, [
            'base_date' => 'filing_date',
            'years_formula' => 'fee_year',
            'day_rule' => 'same_day',
            'grace_period' => [
                'enabled' => false,
                'unit' => 'months',
                'amount' => 6,
                'end_rule' => 'same_day',
            ],
        ], [
            'filing_date' => '2020-01-01',
        ]);

        $this->assertNull($result['grace_period_end']);
    }

    // ─── Normalization & validation ─────────────────────────────────────────

    public function test_normalize_rejects_unknown_base_and_falls_back_to_filing(): void
    {
        $cfg = OfficialFeeDueDateCalculator::normalizeConfig([
            'base_date' => 'not_a_real_base',
            'years_formula' => 'fee_year',
        ]);

        $this->assertSame('filing_date', $cfg['base_date']);
    }

    public function test_normalize_strips_primary_base_from_fallbacks(): void
    {
        $cfg = OfficialFeeDueDateCalculator::normalizeConfig([
            'base_date' => 'pct_date',
            'base_date_fallbacks' => ['pct_date', 'filing_date', 'bogus'],
        ]);

        $this->assertSame(['filing_date'], $cfg['base_date_fallbacks']);
    }

    public function test_validate_and_build_requires_fixed_day_when_fixed_rule(): void
    {
        $this->expectException(InvalidArgumentException::class);
        OfficialFeeDueDateCalculator::validateAndBuildFromRequest([
            'due_base_date' => 'filing_date',
            'due_day_rule' => 'fixed_day',
            'due_fixed_day' => null,
        ]);
    }

    public function test_validate_and_build_from_request_maps_form_fields(): void
    {
        $cfg = OfficialFeeDueDateCalculator::validateAndBuildFromRequest([
            'due_base_date' => 'grant_date',
            'due_base_fallbacks' => ['filing_date', 'pct_date'],
            'due_years_formula' => 'fee_year_minus_one',
            'due_day_rule' => 'end_of_month',
            'due_force_month' => 3,
            'due_grace_enabled' => '1',
            'due_grace_unit' => 'months',
            'due_grace_amount' => 3,
            'due_grace_end_rule' => 'end_of_month',
        ]);

        $this->assertSame('grant_date', $cfg['base_date']);
        $this->assertSame('fee_year_minus_one', $cfg['years_formula']);
        $this->assertSame('end_of_month', $cfg['day_rule']);
        $this->assertSame(3, $cfg['force_month']);
        $this->assertTrue($cfg['grace_period']['enabled']);
        $this->assertSame(3, $cfg['grace_period']['amount']);
    }

    public function test_fee_year_clamped_between_1_and_50(): void
    {
        $ctx = ['filing_date' => '2000-01-01'];
        $cfg = ['base_date' => 'filing_date', 'years_formula' => 'fee_year', 'day_rule' => 'same_day'];

        $low = OfficialFeeDueDateCalculator::calculate(0, $cfg, $ctx);
        $high = OfficialFeeDueDateCalculator::calculate(999, $cfg, $ctx);

        $this->assertSame(1, $low['years_added']);
        $this->assertSame(50, $high['years_added']);
    }

    // ─── Preview range & describe & presets ─────────────────────────────────

    public function test_preview_range_returns_contiguous_years(): void
    {
        $rows = OfficialFeeDueDateCalculator::previewRange(1, 4, [
            'base_date' => 'filing_date',
            'years_formula' => 'fee_year',
            'day_rule' => 'same_day',
        ], [
            'filing_date' => '2020-01-01',
        ]);

        $this->assertCount(4, $rows);
        $this->assertArrayHasKey(1, $rows);
        $this->assertArrayHasKey(4, $rows);
        $this->assertSame('2021-01-01', $rows[1]['due_date']->toDateString());
        $this->assertSame('2024-01-01', $rows[4]['due_date']->toDateString());
    }

    public function test_preview_range_captures_per_year_errors(): void
    {
        $rows = OfficialFeeDueDateCalculator::previewRange(1, 2, [
            'base_date' => 'grant_date',
            'years_formula' => 'fee_year',
        ], []);

        $this->assertArrayHasKey('error', $rows[1]);
        $this->assertNull($rows[1]['due_date']);
    }

    public function test_describe_includes_force_month_and_fallbacks(): void
    {
        $text = OfficialFeeDueDateCalculator::describe([
            'base_date' => 'filing_date',
            'base_date_fallbacks' => ['pct_date'],
            'years_formula' => 'fee_year',
            'force_month' => 7,
            'day_rule' => 'same_day',
        ]);

        $this->assertStringContainsString('filing', strtolower($text));
        $this->assertStringContainsString('July', $text);
        $this->assertStringContainsString('fallback', strtolower($text));
    }

    public function test_presets_contain_expected_keys_and_valid_configs(): void
    {
        $presets = OfficialFeeDueDateCalculator::presets();
        $expected = [
            'filing_anniversary',
            'epo_style',
            'pct_anniversary',
            'pct_plus_two',
            'grant_anniversary',
            'publication_anniversary',
        ];

        foreach ($expected as $key) {
            $this->assertArrayHasKey($key, $presets, "Missing preset {$key}");
            $this->assertArrayHasKey('config', $presets[$key]);
            $normalized = OfficialFeeDueDateCalculator::normalizeConfig($presets[$key]['config']);
            $this->assertArrayHasKey('base_date', $normalized);
        }
    }

    public function test_epo_preset_produces_expected_year_3_due_date(): void
    {
        $preset = OfficialFeeDueDateCalculator::presets()['epo_style']['config'];
        $result = OfficialFeeDueDateCalculator::calculate(3, $preset, [
            'filing_date' => '2020-03-15',
        ]);

        $this->assertSame('2022-03-31', $result['due_date']->toDateString());
        $this->assertNotNull($result['grace_period_end']);
    }

    public function test_explanation_is_non_empty_human_string(): void
    {
        $result = OfficialFeeDueDateCalculator::calculate(2, [
            'base_date' => 'pct_date',
            'years_formula' => 'fee_year',
            'day_rule' => 'same_day',
            'force_month' => 7,
        ], [
            'pct_date' => '2024-05-27',
        ]);

        $this->assertIsString($result['explanation']);
        $this->assertNotSame('', $result['explanation']);
        $this->assertStringContainsString('2026-07-27', $result['explanation']);
    }

    public function test_per_year_independence_different_force_months(): void
    {
        // Simulates official-fees where each fee_year row has its own due_date_rules
        $ctx = ['pct_date' => '2024-05-27'];
        $y1 = OfficialFeeDueDateCalculator::calculate(1, [
            'base_date' => 'filing_date',
            'base_date_fallbacks' => ['pct_date'],
            'years_formula' => 'fee_year',
            'day_rule' => 'same_day',
            'force_month' => 1,
        ], $ctx);
        $y2 = OfficialFeeDueDateCalculator::calculate(2, [
            'base_date' => 'filing_date',
            'base_date_fallbacks' => ['pct_date'],
            'years_formula' => 'fee_year',
            'day_rule' => 'same_day',
            'force_month' => 7,
        ], $ctx);

        $this->assertSame('2025-01-27', $y1['due_date']->toDateString());
        $this->assertSame('2026-07-27', $y2['due_date']->toDateString());
        $this->assertNotEquals($y1['due_date']->month, $y2['due_date']->month);
    }
}
