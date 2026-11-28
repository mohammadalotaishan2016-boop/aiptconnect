<?php

namespace Modules\Patent\Tests\Unit;

use Carbon\Carbon;
use Modules\Patent\Support\OfficialFeeDueDateCalculator;
use Tests\TestCase;

class OfficialFeeDueDateCalculatorTest extends TestCase
{
    public function test_filing_anniversary_same_day(): void
    {
        $result = OfficialFeeDueDateCalculator::calculate(3, [
            'base_date' => 'filing_date',
            'years_formula' => 'fee_year',
            'day_rule' => 'same_day',
        ], [
            'filing_date' => '2020-03-15',
        ]);

        $this->assertSame('2023-03-15', $result['due_date']->toDateString());
        $this->assertSame(3, $result['years_added']);
    }

    public function test_epo_style_end_of_month_minus_one(): void
    {
        // Year 3 fee due last day of month of 2nd anniversary
        $result = OfficialFeeDueDateCalculator::calculate(3, [
            'base_date' => 'filing_date',
            'years_formula' => 'fee_year_minus_one',
            'day_rule' => 'end_of_month',
            'grace_period' => [
                'enabled' => true,
                'unit' => 'months',
                'amount' => 6,
                'end_rule' => 'end_of_month',
            ],
        ], [
            'filing_date' => '2020-03-15',
        ]);

        $this->assertSame('2022-03-31', $result['due_date']->toDateString());
        $this->assertSame('2022-09-30', $result['grace_period_end']->toDateString());
    }

    public function test_pct_plus_two_offset(): void
    {
        // Year 1 → PCT + 2 years
        $result = OfficialFeeDueDateCalculator::calculate(1, [
            'base_date' => 'pct_date',
            'years_formula' => 'fee_year_plus_offset',
            'years_offset' => 1,
            'day_rule' => 'same_day',
        ], [
            'pct_date' => '2019-06-10',
        ]);

        $this->assertSame('2021-06-10', $result['due_date']->toDateString());
    }

    public function test_grant_base_with_filing_fallback(): void
    {
        $result = OfficialFeeDueDateCalculator::calculate(1, [
            'base_date' => 'grant_date',
            'base_date_fallbacks' => ['filing_date'],
            'years_formula' => 'fee_year',
            'day_rule' => 'same_day',
        ], [
            'filing_date' => '2018-01-20',
        ]);

        $this->assertSame('filing_date', $result['base_date_used']);
        $this->assertSame('2019-01-20', $result['due_date']->toDateString());
        $this->assertNotEmpty($result['warnings']);
    }

    public function test_legacy_force_month(): void
    {
        $result = OfficialFeeDueDateCalculator::calculate(2, [
            'base_date' => 'filing_date',
            'years_formula' => 'fee_year',
            'day_rule' => 'same_day',
            'force_month' => 4,
        ], [
            'filing_date' => '2020-11-28',
        ]);

        $this->assertSame('2022-04-28', $result['due_date']->toDateString());
    }
        public function test_explicit_null_force_month_ignores_legacy_due_date_month(): void
    {
        // المستخدم اختار None، والخانة القديمة فيها 1 (يناير)
        $result = OfficialFeeDueDateCalculator::calculate(2, [
            'base_date' => 'filing_date',
            'years_formula' => 'fee_year',
            'day_rule' => 'same_day',
            'force_month' => null,
        ], [
            'filing_date' => '2020-11-28',
        ], 1);

        $this->assertNull($result['config']['force_month']);
        $this->assertSame('2022-11-28', $result['due_date']->toDateString());
    }

    public function test_form_none_force_month_is_saved_as_null(): void
    {
        // الفورم بيبعت الشهر فاضي + الخانة القديمة hidden = 1
        $config = OfficialFeeDueDateCalculator::validateAndBuildFromRequest([
            'due_base_date' => 'filing_date',
            'due_years_formula' => 'fee_year',
            'due_day_rule' => 'same_day',
            'due_force_month' => null,
            'due_date_month' => 1,
        ], 1);

        $this->assertNull($config['force_month']);
    }


    public function test_throws_when_no_base_date(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        OfficialFeeDueDateCalculator::calculate(1, [
            'base_date' => 'grant_date',
        ], []);
    }
}
