<?php

namespace Modules\Patent\Tests\Unit;

use InvalidArgumentException;
use Modules\Patent\Support\OfficialFeeDueDateCalculator as Calc;
use PHPUnit\Framework\TestCase;

/**
 * Ordered due-date cases per fee year: conditions, first-match, later/earlier combine, dead-case analysis.
 */
class OfficialFeeDueDateCasesTest extends TestCase
{
    /** Default = filing anniversary; PCT granted = later of PCT anniversary and grant + 3 months; PCT = PCT anniversary. */
    private function rules(): array
    {
        return [
            'base_date' => 'filing_date',
            'base_date_fallbacks' => [],
            'years_formula' => 'fee_year',
            'day_rule' => 'same_day',
            'cases' => [
                [
                    'key' => 'old_law',
                    'label' => 'Old law',
                    'conditions' => ['date_range' => ['field' => 'filing_date', 'to' => '2019-12-31']],
                    'base_date' => 'filing_date',
                    'years_formula' => 'fee_year',
                    'day_rule' => 'same_day',
                    'force_month' => 4,
                ],
                [
                    'key' => 'pct_granted',
                    'label' => 'PCT granted',
                    'conditions' => ['routes' => ['PCT'], 'dates_present' => ['grant_date']],
                    'base_date' => 'pct_date',
                    'base_date_fallbacks' => [],
                    'years_formula' => 'fee_year',
                    'day_rule' => 'same_day',
                    'combine' => [
                        'mode' => 'later',
                        'base_date' => 'grant_date',
                        'years_formula' => 'fixed_offset',
                        'years_offset' => 0,
                        'months_offset' => 3,
                    ],
                ],
                [
                    'key' => 'pct',
                    'label' => 'PCT',
                    'conditions' => ['routes' => ['PCT']],
                    'base_date' => 'pct_date',
                    'base_date_fallbacks' => ['filing_date'],
                    'years_formula' => 'fee_year',
                    'day_rule' => 'same_day',
                    'grace_period' => ['enabled' => true, 'unit' => 'months', 'amount' => 6],
                ],
                [
                    'key' => 'divisional',
                    'label' => 'Divisional',
                    'conditions' => ['application_kind' => 'divisional'],
                    'base_date' => 'filing_date',
                    'years_formula' => 'fee_year_minus_one',
                    'day_rule' => 'end_of_month',
                ],
            ],
        ];
    }

    public function test_legacy_rules_without_cases_are_unchanged(): void
    {
        $result = Calc::calculate(3, ['base_date' => 'filing_date', 'years_formula' => 'fee_year'], [
            'filing_date' => '2020-03-15',
            'route' => 'PCT',
        ]);

        $this->assertSame('2023-03-15', $result['due_date']->toDateString());
        $this->assertNull($result['case']['index']);
        $this->assertSame('Default', $result['case']['label']);
        $this->assertStringNotContainsString('[', $result['explanation']);
    }

    public function test_default_used_when_no_case_matches(): void
    {
        $result = Calc::calculate(2, $this->rules(), [
            'filing_date' => '2021-05-10',
            'route' => 'Regular',
            'is_divisional' => false,
        ]);

        $this->assertSame('2023-05-10', $result['due_date']->toDateString());
        $this->assertNull($result['case']['index']);
    }

    public function test_route_condition_selects_pct_case_with_its_own_grace(): void
    {
        $result = Calc::calculate(2, $this->rules(), [
            'filing_date' => '2021-05-10',
            'pct_date' => '2020-02-01',
            'route' => 'pct',
        ]);

        $this->assertSame(2, $result['case']['index']);
        $this->assertSame('2022-02-01', $result['due_date']->toDateString());
        $this->assertSame('2022-08-01', $result['grace_period_end']->toDateString());
        $this->assertStringStartsWith('[PCT]', $result['explanation']);
    }

    public function test_first_match_wins_and_combine_takes_later_date(): void
    {
        // PCT anniversary Y2 = 2022-02-01; grant + 3 months = 2022-09-15 → later wins
        $result = Calc::calculate(2, $this->rules(), [
            'filing_date' => '2021-05-10',
            'pct_date' => '2020-02-01',
            'grant_date' => '2022-06-15',
            'route' => 'PCT',
        ]);

        $this->assertSame(1, $result['case']['index']);
        $this->assertSame('2022-09-15', $result['due_date']->toDateString());
        $this->assertSame('secondary', $result['combine']['used']);
        $this->assertSame('2022-02-01', $result['combine']['primary_due_date']);
    }

    public function test_combine_keeps_primary_when_it_is_later(): void
    {
        $result = Calc::calculate(5, $this->rules(), [
            'filing_date' => '2021-05-10',
            'pct_date' => '2020-02-01',
            'grant_date' => '2022-06-15',
            'route' => 'PCT',
        ]);

        $this->assertSame('2025-02-01', $result['due_date']->toDateString());
        $this->assertSame('primary', $result['combine']['used']);
    }

    public function test_earlier_combine(): void
    {
        $rules = [
            'base_date' => 'filing_date',
            'years_formula' => 'fee_year',
            'combine' => ['mode' => 'earlier', 'base_date' => 'priority_date', 'years_formula' => 'fee_year'],
        ];
        $result = Calc::calculate(1, $rules, ['filing_date' => '2021-05-10', 'priority_date' => '2020-05-10']);

        $this->assertSame('2021-05-10', $result['due_date']->toDateString());
    }

    public function test_combine_skipped_when_second_base_missing(): void
    {
        $rules = [
            'base_date' => 'filing_date',
            'years_formula' => 'fee_year',
            'combine' => ['mode' => 'later', 'base_date' => 'grant_date', 'years_formula' => 'fixed_offset', 'months_offset' => 3],
        ];
        $result = Calc::calculate(1, $rules, ['filing_date' => '2021-05-10']);

        $this->assertSame('2022-05-10', $result['due_date']->toDateString());
        $this->assertTrue($result['combine']['skipped']);
        $this->assertNotEmpty($result['warnings']);
    }

    public function test_date_range_condition(): void
    {
        $result = Calc::calculate(2, $this->rules(), [
            'filing_date' => '2019-08-20',
            'route' => 'PCT',
            'pct_date' => '2018-08-01',
        ]);

        $this->assertSame(0, $result['case']['index']);
        $this->assertSame('2021-04-20', $result['due_date']->toDateString());
    }

    public function test_divisional_condition(): void
    {
        $result = Calc::calculate(3, $this->rules(), [
            'filing_date' => '2021-05-10',
            'route' => 'Regular',
            'is_divisional' => true,
        ]);

        $this->assertSame(3, $result['case']['index']);
        $this->assertSame('2023-05-31', $result['due_date']->toDateString());
    }

    public function test_disabled_case_is_skipped(): void
    {
        $rules = $this->rules();
        $rules['cases'][2]['enabled'] = false;

        $result = Calc::calculate(2, $rules, [
            'filing_date' => '2021-05-10',
            'pct_date' => '2020-02-01',
            'route' => 'PCT',
        ]);

        $this->assertNull($result['case']['index']);
        $this->assertSame('2023-05-10', $result['due_date']->toDateString());
    }

    public function test_dates_absent_condition(): void
    {
        $rules = [
            'base_date' => 'filing_date',
            'years_formula' => 'fee_year',
            'cases' => [[
                'label' => 'Not granted yet',
                'conditions' => ['dates_absent' => ['grant_date']],
                'base_date' => 'filing_date',
                'years_formula' => 'fee_year_minus_one',
            ]],
        ];

        $notGranted = Calc::calculate(3, $rules, ['filing_date' => '2020-01-10']);
        $granted = Calc::calculate(3, $rules, ['filing_date' => '2020-01-10', 'grant_date' => '2022-01-01']);

        $this->assertSame('2022-01-10', $notGranted['due_date']->toDateString());
        $this->assertSame('2023-01-10', $granted['due_date']->toDateString());
    }

    public function test_analyze_flags_shadowed_case(): void
    {
        $config = Calc::normalizeConfig([
            'cases' => [
                ['label' => 'PCT', 'conditions' => ['routes' => ['PCT']]],
                ['label' => 'PCT granted', 'conditions' => ['routes' => ['PCT'], 'dates_present' => ['grant_date']]],
            ],
        ]);

        $errors = array_values(array_filter(Calc::analyzeCases($config), fn ($i) => $i['level'] === 'error'));

        $this->assertCount(1, $errors);
        $this->assertSame(1, $errors[0]['case_index']);
    }

    public function test_analyze_accepts_specific_before_general(): void
    {
        $config = Calc::normalizeConfig($this->rules());

        $this->assertSame([], array_filter(Calc::analyzeCases($config), fn ($i) => $i['level'] === 'error'));
    }

    public function test_analyze_flags_contradiction_and_catch_all(): void
    {
        $config = Calc::normalizeConfig([
            'cases' => [
                ['label' => 'Broken', 'conditions' => ['dates_present' => ['grant_date'], 'dates_absent' => ['grant_date']]],
                ['label' => 'Everything'],
            ],
        ]);
        $issues = Calc::analyzeCases($config);

        $this->assertSame('error', $issues[0]['level']);
        $this->assertContains('warning', array_column($issues, 'level'));
    }

    public function test_range_shadowing_respects_bounds(): void
    {
        $config = Calc::normalizeConfig([
            'cases' => [
                ['label' => 'Before 2020', 'conditions' => ['date_range' => ['field' => 'filing_date', 'to' => '2019-12-31']]],
                ['label' => 'Before 2015', 'conditions' => ['date_range' => ['field' => 'filing_date', 'to' => '2014-12-31']]],
                ['label' => 'Before 2025', 'conditions' => ['date_range' => ['field' => 'filing_date', 'to' => '2024-12-31']]],
            ],
        ]);
        $errors = array_values(array_filter(Calc::analyzeCases($config), fn ($i) => $i['level'] === 'error'));

        $this->assertCount(1, $errors);
        $this->assertSame(1, $errors[0]['case_index']);
    }

    public function test_request_rows_build_cases_and_reject_shadowed(): void
    {
        $config = Calc::validateAndBuildFromRequest([
            'due_base_date' => 'filing_date',
            'due_years_formula' => 'fee_year',
            'due_day_rule' => 'same_day',
            'due_cases' => [
                [
                    'key' => 'c1',
                    'label' => 'PCT granted',
                    'enabled' => '1',
                    'routes' => ['PCT'],
                    'dates_present' => ['grant_date'],
                    'base_date' => 'pct_date',
                    'years_formula' => 'fee_year',
                    'day_rule' => 'same_day',
                    'grace_enabled' => '1',
                    'grace_amount' => '6',
                    'combine_mode' => 'later',
                    'combine_base_date' => 'grant_date',
                    'combine_years_formula' => 'fixed_offset',
                    'combine_months_offset' => '3',
                ],
            ],
        ]);

        $this->assertCount(1, $config['cases']);
        $case = $config['cases'][0];
        $this->assertSame(['PCT'], $case['conditions']['routes']);
        $this->assertSame(['grant_date'], $case['conditions']['dates_present']);
        $this->assertTrue($case['grace_period']['enabled']);
        $this->assertSame('later', $case['combine']['mode']);
        $this->assertSame(3, $case['combine']['months_offset']);

        $this->expectException(InvalidArgumentException::class);
        Calc::validateAndBuildFromRequest([
            'due_base_date' => 'filing_date',
            'due_cases' => [
                ['label' => 'PCT', 'routes' => ['PCT']],
                ['label' => 'PCT granted', 'routes' => ['PCT'], 'dates_present' => ['grant_date']],
            ],
        ]);
    }

    public function test_grace_end_uses_matched_case(): void
    {
        $due = \Carbon\Carbon::parse('2022-02-01');
        $pct = Calc::gracePeriodEndFromDueDate($due, $this->rules(), ['route' => 'PCT', 'pct_date' => '2020-02-01']);
        $regular = Calc::gracePeriodEndFromDueDate($due, $this->rules(), ['route' => 'Regular']);

        $this->assertSame('2022-08-01', $pct?->toDateString());
        $this->assertNull($regular);
    }

    public function test_route_normalization(): void
    {
        $this->assertSame('Regular', Calc::normalizeRoute('Paris'));
        $this->assertSame('Other', Calc::normalizeRoute('Oth...'));
        $this->assertSame('PCT', Calc::normalizeRoute(' pct '));
        $this->assertNull(Calc::normalizeRoute(''));
    }
}
