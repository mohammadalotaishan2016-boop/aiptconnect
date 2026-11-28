<?php

namespace Modules\Patent\Tests\Unit;

use Carbon\Carbon;
use InvalidArgumentException;
use Modules\Patent\Support\OfficialFeeDueDateCalculator as Calc;
use Modules\Patent\Support\OfficialFeePenaltyCalculator as Penalty;
use PHPUnit\Framework\TestCase;

/**
 * Edge cases of the per-year cases engine: condition boundaries, input coercion,
 * combine + grace interplay, normalization limits and dead-case analysis corners.
 */
class OfficialFeeDueDateCasesDeepTest extends TestCase
{
    private function tpl(array $extra = []): array
    {
        return array_merge([
            'base_date' => 'filing_date',
            'base_date_fallbacks' => [],
            'years_formula' => 'fee_year',
            'day_rule' => 'same_day',
        ], $extra);
    }

    private function withCases(array $cases, array $default = []): array
    {
        return $this->tpl($default) + ['cases' => $cases];
    }

    private function caseDef(string $label, array $conditions, array $tpl = []): array
    {
        return array_merge($this->tpl($tpl), ['label' => $label, 'conditions' => $conditions]);
    }

    // ------------------------------------------------------------ condition boundaries

    public function test_date_range_bounds_are_inclusive(): void
    {
        $rules = $this->withCases([
            $this->caseDef('Window', ['date_range' => ['field' => 'filing_date', 'from' => '2020-01-01', 'to' => '2020-12-31']], ['force_month' => 6]),
        ]);

        foreach (['2020-01-01' => 'Window', '2020-12-31' => 'Window', '2019-12-31' => 'Default', '2021-01-01' => 'Default'] as $filing => $expected) {
            $this->assertSame($expected, Calc::calculate(1, $rules, ['filing_date' => $filing])['case']['label'], $filing);
        }
    }

    public function test_open_ended_ranges(): void
    {
        $onlyFrom = $this->withCases([$this->caseDef('New law', ['date_range' => ['field' => 'filing_date', 'from' => '2021-07-01']])]);
        $this->assertSame('New law', Calc::calculate(1, $onlyFrom, ['filing_date' => '2030-01-01'])['case']['label']);
        $this->assertSame('Default', Calc::calculate(1, $onlyFrom, ['filing_date' => '2021-06-30'])['case']['label']);

        $onlyTo = $this->withCases([$this->caseDef('Old law', ['date_range' => ['field' => 'filing_date', 'to' => '2021-06-30']])]);
        $this->assertSame('Old law', Calc::calculate(1, $onlyTo, ['filing_date' => '1999-01-01'])['case']['label']);
    }

    public function test_range_on_missing_field_does_not_match(): void
    {
        $rules = $this->withCases([
            $this->caseDef('Granted early', ['date_range' => ['field' => 'grant_date', 'to' => '2025-01-01']]),
        ]);
        $this->assertSame('Default', Calc::calculate(1, $rules, ['filing_date' => '2020-01-01'])['case']['label']);
    }

    public function test_range_accepts_day_first_dates_and_drops_ambiguous_ones(): void
    {
        $cfg = Calc::normalizeConfig($this->withCases([
            $this->caseDef('A', ['date_range' => ['field' => 'filing_date', 'from' => '01/07/2021', 'to' => '31.12.2022']]),
            $this->caseDef('B', ['date_range' => ['field' => 'filing_date', 'from' => '2021']]),
        ]));

        $this->assertSame(['field' => 'filing_date', 'from' => '2021-07-01', 'to' => '2022-12-31'], $cfg['cases'][0]['conditions']['date_range']);
        $this->assertSame(['field' => null, 'from' => null, 'to' => null], $cfg['cases'][1]['conditions']['date_range'], '"2021" is ambiguous → no range');

        // …and the analyzer warns that B is now a catch-all instead of silently matching everything
        $issues = Calc::analyzeCases($cfg);
        $this->assertTrue(collect($issues)->contains(fn ($i) => $i['case_index'] === 1 && $i['level'] === 'warning'));
    }

    public function test_multiple_routes_and_context_route_spelling(): void
    {
        $rules = $this->withCases([$this->caseDef('Direct', ['routes' => ['Regular', 'Local']], ['force_month' => 3])]);

        foreach (['regular' => 'Direct', 'Paris' => 'Direct', 'national' => 'Direct', 'LOCAL' => 'Direct', 'PCT' => 'Default', 'Oth...' => 'Default', 'garbage' => 'Default', '' => 'Default'] as $route => $expected) {
            $this->assertSame($expected, Calc::calculate(1, $rules, ['filing_date' => '2020-01-15', 'route' => $route])['case']['label'], "route '{$route}'");
        }
        $this->assertSame('Default', Calc::calculate(1, $rules, ['filing_date' => '2020-01-15'])['case']['label'], 'no route key');
    }

    public function test_is_divisional_accepts_string_and_int_flags(): void
    {
        $rules = $this->withCases([
            $this->caseDef('Div', ['application_kind' => 'divisional']),
            $this->caseDef('Main', ['application_kind' => 'main']),
        ]);

        foreach ([true, 1, '1', 'true', 'yes'] as $flag) {
            $this->assertSame('Div', Calc::calculate(1, $rules, ['filing_date' => '2020-01-01', 'is_divisional' => $flag])['case']['label'], var_export($flag, true));
        }
        foreach ([false, 0, '0', 'false', null] as $flag) {
            $this->assertSame('Main', Calc::calculate(1, $rules, ['filing_date' => '2020-01-01', 'is_divisional' => $flag])['case']['label'], var_export($flag, true));
        }
        $this->assertSame('Main', Calc::calculate(1, $rules, ['filing_date' => '2020-01-01'])['case']['label'], 'missing flag = main');
    }

    public function test_all_conditions_must_hold(): void
    {
        $rules = $this->withCases([
            $this->caseDef('PCT granted main', [
                'routes' => ['PCT'], 'application_kind' => 'main', 'dates_present' => ['grant_date'], 'dates_absent' => ['priority_date'],
            ], ['base_date' => 'grant_date']),
        ]);
        $ok = ['filing_date' => '2020-01-01', 'grant_date' => '2022-05-05', 'route' => 'PCT', 'is_divisional' => false];

        $this->assertSame('PCT granted main', Calc::calculate(3, $rules, $ok)['case']['label']);
        $this->assertSame('Default', Calc::calculate(3, $rules, ['route' => 'Regular'] + $ok)['case']['label']);
        $this->assertSame('Default', Calc::calculate(3, $rules, ['is_divisional' => true] + $ok)['case']['label']);
        $this->assertSame('Default', Calc::calculate(3, $rules, array_diff_key($ok, ['grant_date' => 1]))['case']['label']);
        $this->assertSame('Default', Calc::calculate(3, $rules, $ok + ['priority_date' => '2019-01-01'])['case']['label']);
        $this->assertSame('Default', Calc::calculate(3, $rules, ['grant_date' => ''] + $ok)['case']['label'], 'empty string is not present');
    }

    public function test_reasons_describe_why_a_case_matched(): void
    {
        $rules = $this->withCases([$this->caseDef('X', ['routes' => ['PCT'], 'dates_present' => ['grant_date']])]);
        $case = Calc::calculate(1, $rules, ['filing_date' => '2020-01-01', 'grant_date' => '2021-01-01', 'route' => 'pct'])['case'];

        $this->assertSame(0, $case['index']);
        $this->assertSame(['route PCT', 'has grant_date'], $case['reasons']);
        $this->assertSame(['No case matched'], Calc::calculate(1, $rules, ['filing_date' => '2020-01-01'])['case']['reasons']);
        $this->assertSame([], Calc::calculate(1, $this->tpl(), ['filing_date' => '2020-01-01'])['case']['reasons'], 'no cases → no reason noise');
    }

    // ------------------------------------------------------------ templates inside cases

    public function test_case_uses_its_own_fallback_chain_and_throws_when_exhausted(): void
    {
        $rules = $this->withCases([
            $this->caseDef('PCT', ['routes' => ['PCT']], ['base_date' => 'pct_date', 'base_date_fallbacks' => ['priority_date']]),
        ], ['base_date_fallbacks' => ['pct_date']]);

        $r = Calc::calculate(2, $rules, ['priority_date' => '2021-04-04', 'filing_date' => '2022-01-01', 'route' => 'PCT']);
        $this->assertSame('priority_date', $r['base_date_used']);
        $this->assertSame('2023-04-04', $r['due_date']->toDateString());
        $this->assertNotEmpty($r['warnings'], 'fallback use is warned');

        $this->expectException(InvalidArgumentException::class);
        Calc::calculate(2, $rules, ['filing_date' => '2022-01-01', 'route' => 'PCT']);
    }

    public function test_grace_is_applied_after_combine_picks_the_later_date(): void
    {
        $rules = $this->withCases([
            $this->caseDef('Granted', ['dates_present' => ['grant_date']], [
                'grace_period' => ['enabled' => true, 'unit' => 'months', 'amount' => 6, 'end_rule' => 'same_day'],
                'combine' => ['mode' => 'later', 'base_date' => 'grant_date', 'years_formula' => 'fixed_offset', 'months_offset' => 3],
            ]),
        ]);

        $r = Calc::calculate(3, $rules, ['filing_date' => '2020-01-10', 'grant_date' => '2023-06-20']);
        $this->assertSame('2023-09-20', $r['due_date']->toDateString(), 'grant + 3 months is later than filing + 3y');
        $this->assertSame('2024-03-20', $r['grace_period_end']->toDateString(), 'grace counts from the combined date');
        $this->assertSame('secondary', $r['combine']['used']);

        // Penalty windows follow the same matched template
        $grace = Calc::gracePeriodEndFromDueDate($r['due_date'], $rules, ['filing_date' => '2020-01-10', 'grant_date' => '2023-06-20']);
        $this->assertSame('2024-03-20', $grace->toDateString());
        $this->assertNull(Calc::gracePeriodEndFromDueDate($r['due_date'], $rules, ['filing_date' => '2020-01-10']), 'default has no grace');
    }

    public function test_combine_on_default_template_without_cases(): void
    {
        $rules = $this->tpl(['combine' => ['mode' => 'earlier', 'base_date' => 'pct_date', 'years_formula' => 'fee_year']]);
        $r = Calc::calculate(2, $rules, ['filing_date' => '2021-05-01', 'pct_date' => '2020-11-11']);

        $this->assertSame('2022-11-11', $r['due_date']->toDateString());
        $this->assertSame('Default', $r['case']['label']);
    }

    public function test_case_leap_day_and_fixed_day_clamping(): void
    {
        $rules = $this->withCases([
            $this->caseDef('Feb', ['routes' => ['PCT']], ['base_date' => 'pct_date', 'day_rule' => 'fixed_day', 'fixed_day' => 31, 'force_month' => 2]),
        ]);

        $this->assertSame('2025-02-28', Calc::calculate(1, $rules, ['pct_date' => '2024-02-29', 'route' => 'PCT'])['due_date']->toDateString());
        $this->assertSame('2028-02-29', Calc::calculate(4, $rules, ['pct_date' => '2024-02-29', 'route' => 'PCT'])['due_date']->toDateString());
        $this->assertSame('2025-02-28', Calc::calculate(1, $this->tpl(), ['filing_date' => '2024-02-29'])['due_date']->toDateString());
    }

    public function test_explanation_prefixes_matched_case_label(): void
    {
        $rules = $this->withCases([$this->caseDef('PCT route', ['routes' => ['PCT']])]);
        $this->assertStringStartsWith('[PCT route] ', Calc::calculate(1, $rules, ['filing_date' => '2020-01-01', 'route' => 'PCT'])['explanation']);
        $this->assertStringNotContainsString('[', Calc::calculate(1, $rules, ['filing_date' => '2020-01-01'])['explanation']);
    }

    // ------------------------------------------------------------ normalization

    public function test_normalize_caps_cases_sanitizes_keys_and_labels(): void
    {
        $cases = [];
        for ($i = 0; $i < Calc::MAX_CASES + 5; $i++) {
            $cases[] = $this->caseDef('', ['routes' => ['PCT']]) + ['key' => $i === 0 ? 'bad key!' : 'k' . $i];
        }
        $cases[] = 'not-an-array';

        $cfg = Calc::normalizeConfig($this->withCases($cases));

        $this->assertCount(Calc::MAX_CASES, $cfg['cases']);
        $this->assertSame('case_1', $cfg['cases'][0]['key'], 'invalid key replaced');
        $this->assertSame('Case 1', $cfg['cases'][0]['label'], 'blank label replaced');
        $this->assertSame('k1', $cfg['cases'][1]['key']);
        $this->assertTrue($cfg['cases'][0]['enabled']);
    }

    public function test_normalize_conditions_drops_unknown_values(): void
    {
        $c = Calc::normalizeConditions([
            'routes' => ['PCT', 'pct', 'Mars', 5],
            'application_kind' => 'spinoff',
            'dates_present' => ['grant_date', 'grant_date', 'bogus', null],
            'dates_absent' => 'grant_date',
            'date_range' => ['field' => 'bogus', 'from' => '2020-01-01'],
        ]);

        $this->assertSame(['PCT'], $c['routes']);
        $this->assertSame('any', $c['application_kind']);
        $this->assertSame(['grant_date'], $c['dates_present']);
        $this->assertSame([], $c['dates_absent']);
        $this->assertNull($c['date_range']['field']);
        $this->assertSame(Calc::defaultConditions(), Calc::normalizeConditions('nope'));
    }

    public function test_garbage_json_config_degrades_to_default(): void
    {
        foreach ([null, [], ['cases' => 'x'], ['cases' => [null, 1, 'a']], ['combine' => ['mode' => 'sideways']]] as $raw) {
            $cfg = Calc::normalizeConfig($raw);
            $this->assertSame([], $cfg['cases']);
            $this->assertSame('none', $cfg['combine']['mode']);
            $this->assertSame('2021-01-01', Calc::calculate(1, $raw, ['filing_date' => '2020-01-01'])['due_date']->toDateString());
        }
    }

    public function test_form_rows_keep_disabled_state_and_order(): void
    {
        $cases = Calc::casesFromInput(['due_cases' => [
            5 => ['label' => 'Second', 'enabled' => '0', 'routes' => ['PCT'], 'base_date' => 'pct_date'],
            2 => ['label' => 'First', 'enabled' => '1', 'routes' => 'Regular', 'range_field' => 'filing_date', 'range_to' => '2020-12-31'],
        ]]);

        $cfg = Calc::normalizeConfig($this->withCases($cases));
        $this->assertSame(['Second', 'First'], array_column($cfg['cases'], 'label'), 'submitted order is kept');
        $this->assertFalse($cfg['cases'][0]['enabled']);
        $this->assertSame(['Regular'], $cfg['cases'][1]['conditions']['routes'], 'single string route coerced to list');

        // Disabled case never matches
        $this->assertSame('Default', Calc::calculate(1, $cfg, ['filing_date' => '2021-01-01', 'pct_date' => '2020-01-01', 'route' => 'PCT'])['case']['label']);
    }

    public function test_json_cases_input_string_is_decoded(): void
    {
        $cases = Calc::casesFromInput(['due_cases' => json_encode([['label' => 'J', 'routes' => ['PCT']]])]);
        $this->assertSame('J', $cases[0]['label']);
        $this->assertSame([], Calc::casesFromInput(['due_cases' => '{broken']));
        $this->assertSame([], Calc::casesFromInput([]));
    }

    // ------------------------------------------------------------ analyzer corners

    public function test_disabled_catch_all_does_not_shadow_later_cases(): void
    {
        $cfg = Calc::normalizeConfig($this->withCases([
            $this->caseDef('Everything', []) + ['enabled' => false],
            $this->caseDef('PCT', ['routes' => ['PCT']]),
        ]));

        $this->assertSame([], array_values(array_filter(Calc::analyzeCases($cfg), fn ($i) => $i['level'] === 'error')));
    }

    public function test_cover_rules_for_kind_ranges_and_present_dates(): void
    {
        $shadowed = function (array $first, array $second): bool {
            $cfg = Calc::normalizeConfig($this->withCases([$this->caseDef('A', $first), $this->caseDef('B', $second)]));

            return collect(Calc::analyzeCases($cfg))->contains(fn ($i) => $i['case_index'] === 1 && $i['level'] === 'error');
        };

        $this->assertTrue($shadowed(['application_kind' => 'divisional'], ['application_kind' => 'divisional', 'routes' => ['PCT']]));
        $this->assertFalse($shadowed(['application_kind' => 'main'], ['routes' => ['PCT']]));
        $this->assertTrue($shadowed(['routes' => ['PCT', 'Regular']], ['routes' => ['PCT']]));
        $this->assertFalse($shadowed(['routes' => ['PCT']], ['routes' => ['PCT', 'Regular']]));
        $this->assertTrue($shadowed(['dates_present' => ['grant_date']], ['date_range' => ['field' => 'grant_date', 'from' => '2020-01-01']]), 'range implies presence');
        $this->assertTrue($shadowed(
            ['date_range' => ['field' => 'filing_date', 'from' => '2020-01-01', 'to' => '2022-12-31']],
            ['date_range' => ['field' => 'filing_date', 'from' => '2020-06-01', 'to' => '2021-12-31']]
        ));
        $this->assertFalse($shadowed(
            ['date_range' => ['field' => 'filing_date', 'from' => '2020-01-01', 'to' => '2022-12-31']],
            ['date_range' => ['field' => 'filing_date', 'from' => '2020-06-01']]
        ), 'open-ended range is wider');
        $this->assertFalse($shadowed(['dates_absent' => ['grant_date']], ['routes' => ['PCT']]));
    }

    public function test_validate_rejects_contradictions_and_bad_ranges(): void
    {
        foreach ([
            ['dates_present' => ['grant_date'], 'dates_absent' => ['grant_date']],
            ['date_range' => ['field' => 'grant_date', 'from' => '2020-01-01'], 'dates_absent' => ['grant_date']],
            ['date_range' => ['field' => 'filing_date', 'from' => '2022-01-01', 'to' => '2020-01-01']],
        ] as $conditions) {
            try {
                Calc::validateAndBuildFromRequest([
                    'due_base_date' => 'filing_date',
                    'cases' => [$this->caseDef('Bad', $conditions)],
                ]);
                $this->fail('expected rejection for ' . json_encode($conditions));
            } catch (InvalidArgumentException $e) {
                $this->assertStringContainsString('Bad', $e->getMessage());
            }
        }
    }

    // ------------------------------------------------------------ penalty windows with context

    public function test_displayed_normal_period_end_matches_the_penalty_actually_charged(): void
    {
        $due = Carbon::parse('2038-11-15');
        $modes = [
            'thirty_day_buckets' => ['period_unit' => 'months', 'period_calculation' => 'thirty_day_buckets', 'normal_to' => 2],
            'calendar_months_inclusive' => ['period_unit' => 'months', 'period_calculation' => 'calendar_months_inclusive', 'normal_to' => 3],
            'calendar_months' => ['period_unit' => 'months', 'period_calculation' => 'calendar_months', 'normal_to' => 3],
            'days' => ['period_unit' => 'days', 'period_calculation' => 'thirty_day_buckets', 'normal_to' => 10],
        ];

        $grace = Carbon::parse('2039-02-15');
        foreach ([null, $grace] as $graceEnd) {
        foreach ($modes as $name => $mode) {
            $name .= $graceEnd ? ' (from grace end)' : '';
            $config = [
                'enabled' => true,
                'period_unit' => $mode['period_unit'],
                'period_calculation' => $mode['period_calculation'],
                'count_from' => $graceEnd ? 'grace_period_end' : 'due_date',
                'tiers' => [
                    ['from' => 1, 'to' => $mode['normal_to'], 'type' => 'multiplier', 'value' => 1, 'label' => 'Normal'],
                    ['from' => $mode['normal_to'] + 1, 'to' => null, 'type' => 'surcharge_percent', 'value' => 25, 'label' => 'Late'],
                ],
            ];

            $end = Penalty::paymentWindows($due, null, $config, $graceEnd)['normal_period_end'];
            $this->assertNotNull($end, $name);
            if ($graceEnd) {
                $this->assertTrue($end->gt($graceEnd), "{$name}: normal window extends past the grace end");
            }

            $onLastDay = Penalty::calculate(1000, $due, $config, $end->copy(), $graceEnd);
            $dayAfter = Penalty::calculate(1000, $due, $config, $end->copy()->addDay(), $graceEnd);

            $this->assertSame(0.0, (float) $onLastDay['penalty_amount'], "{$name}: last displayed normal day must be free");
            $this->assertSame(250.0, (float) $dayAfter['penalty_amount'], "{$name}: the next day must be charged");
        }
        }
    }

    public function test_payment_windows_use_matched_case_grace(): void
    {
        $rules = $this->withCases([
            $this->caseDef('PCT', ['routes' => ['PCT']], ['grace_period' => ['enabled' => true, 'unit' => 'months', 'amount' => 3, 'end_rule' => 'same_day']]),
        ]);
        $due = Carbon::parse('2026-01-01');

        $pct = Penalty::paymentWindows($due, $rules, null, null, ['route' => 'PCT']);
        $this->assertSame('2026-04-01', $pct['grace_period_end']->toDateString());

        $regular = Penalty::paymentWindows($due, $rules, null, null, ['route' => 'Regular']);
        $this->assertNull($regular['grace_period_end']);

        $stored = Penalty::paymentWindows($due, $rules, null, Carbon::parse('2026-02-15'), ['route' => 'PCT']);
        $this->assertSame('2026-02-15', $stored['grace_period_end']->toDateString(), 'stored grace wins');
    }
}
