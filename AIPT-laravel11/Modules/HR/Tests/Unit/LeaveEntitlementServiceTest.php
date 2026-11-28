<?php

namespace Modules\HR\Tests\Unit;

use Carbon\Carbon;
use Modules\HR\Entities\Employee;
use Modules\HR\Services\LeaveEntitlementService;
use Tests\TestCase;

/**
 * Annual-leave accrual, carry-over and day counting (Leave Types & Allowance Guide).
 * Pure calculations on unsaved employees: no rows are written.
 */
class LeaveEntitlementServiceTest extends TestCase
{
    private const CONFIG = [
        'accrual' => 'full_year',
        'first_year_monthly_rate' => 1.25,
        'standard_monthly_rate' => 1.75,
        'senior_monthly_rate' => 2.5,
        'insured_years_for_standard' => 1,
        'senior_service_years' => 10,
        'senior_age' => 50,
        'carry_over_years' => 2,
        'balance_start_year' => 2026,
        'round_to_whole_days' => false,
    ];

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function service(array $overrides = []): LeaveEntitlementService
    {
        return new LeaveEntitlementService(array_merge(self::CONFIG, $overrides));
    }

    private function employee(string $hireDate, ?string $insurance = null, ?string $birthDate = null): Employee
    {
        return new Employee([
            'hire_date' => $hireDate,
            'social_insurance_status' => $insurance,
            'date_of_birth' => $birthDate ?? '1995-01-01',
        ]);
    }

    public function test_tier_follows_insurance_service_and_age(): void
    {
        $service = $this->service();
        $on = Carbon::parse('2026-10-29');

        $this->assertSame(1.25, $service->tierOn($this->employee('2026-01-01'), $on)['rate'], 'new and uninsured');
        $this->assertSame(1.75, $service->tierOn($this->employee('2024-01-01'), $on)['rate'], 'two years of work, never insured');
        $this->assertSame(1.25, $service->tierOn($this->employee('2025-11-01', Employee::NOT_INSURED), $on)['rate'], 'not insured, still in the first year');
        $this->assertSame(1.25, $service->tierOn($this->employee('2026-01-01', Employee::INSURED_LESS_THAN_YEAR), $on)['rate'], 'insured less than a year, first year here');
        $this->assertSame(1.75, $service->tierOn($this->employee('2024-01-01', Employee::INSURED_LESS_THAN_YEAR), $on)['rate'], 'insured less than a year, after a year here');
        $this->assertSame(1.75, $service->tierOn($this->employee('2024-01-01', Employee::NOT_INSURED), $on)['rate'], 'not insured, after a year of work');
        $this->assertSame(1.75, $service->tierOn($this->employee('2026-09-01', Employee::INSURED_FULL_YEAR), $on)['rate'], 'joined insured for a year elsewhere');
        $this->assertSame(2.5, $service->tierOn($this->employee('2016-10-29', Employee::NOT_INSURED), $on)['rate'], '10 years of service, whatever the insurance');
        $this->assertSame(2.5, $service->tierOn($this->employee('2026-09-01', Employee::INSURED_TEN_YEARS), $on)['rate'], 'insured for more than 10 years');
        $this->assertSame(2.5, $service->tierOn($this->employee('2026-01-01', null, '1976-10-29'), $on)['rate'], 'age 50');
    }

    public function test_the_module_default_earns_days_month_by_month(): void
    {
        $this->assertSame('earned', config('hr.business_rules.leave.annual.accrual'));

        // Hired Jan 1st 2026, first year: on Jan 1st only 1/31 of January is earned, not the whole year. No rounding.
        $service = new LeaveEntitlementService();
        $this->assertSame(0.04, $service->entitlementForYear($this->employee('2026-01-01'), 2026, Carbon::parse('2026-01-01')));
        $this->assertSame(3.75, $service->entitlementForYear($this->employee('2026-01-01'), 2026, Carbon::parse('2026-03-31')));
    }

    public function test_by_default_unused_days_carry_over_and_never_expire(): void
    {
        $this->assertNull(config('hr.business_rules.leave.annual.carry_over_years'));

        $service = $this->service(['carry_over_years' => null]);
        $employee = $this->employee('2020-01-01', Employee::INSURED_FULL_YEAR); // 21 days a year

        $result = $service->runBuckets($employee, 2022, 2026, [2022 => ['approved' => 1, 'pending' => 0]], 0, Carbon::parse('2026-01-01'));
        $this->assertSame(83.0, $result['carried_over'], '20 (2022) + 21 x 3 (2023-2025), nothing expired');
        $this->assertSame(104.0, $result['available'], '83 carried + 21 for 2026');
        $this->assertSame(0.0, $result['expiring']);
    }

    public function test_sick_leave_pay_is_split_by_month_of_the_request(): void
    {
        $service = $this->service();
        $start = Carbon::parse('2026-11-01');

        // 45 days: November at full pay, then 15 days at half pay.
        $parts = $service->sickPayBreakdown('sick_leave', $start, Carbon::parse('2026-12-15'));
        $this->assertSame([[100, 30.0], [50, 15.0]], array_map(fn ($p) => [$p['percent'], $p['days']], $parts));

        // 100 days: 30 full, 31 half (December), the remaining 39 unpaid in one line.
        $parts = $service->sickPayBreakdown('sick_leave', $start, Carbon::parse('2027-02-08'));
        $this->assertSame([[100, 30.0], [50, 31.0], [0, 39.0]], array_map(fn ($p) => [$p['percent'], $p['days']], $parts));
        $this->assertSame('2027-01-01', $parts[2]['from']->toDateString());

        // A short sick leave is fully paid; other leave types have no split.
        $this->assertSame([[100, 3.0]], array_map(fn ($p) => [$p['percent'], $p['days']], $service->sickPayBreakdown('sick_leave', $start, Carbon::parse('2026-11-03'))));
        $this->assertNull($service->sickPayBreakdown('vacation', $start, Carbon::parse('2026-12-15')));
    }

    public function test_full_year_entitlement_by_tier(): void
    {
        $service = $this->service();

        $this->assertSame(15.0, $service->entitlementForYear($this->employee('2026-01-01'), 2026));
        $this->assertSame(21.0, $service->entitlementForYear($this->employee('2026-01-01', Employee::INSURED_FULL_YEAR), 2026));
        $this->assertSame(30.0, $service->entitlementForYear($this->employee('2026-01-01', Employee::INSURED_TEN_YEARS), 2026));
        $this->assertSame(30.0, $service->entitlementForYear($this->employee('2010-01-01', Employee::INSURED_FULL_YEAR), 2026));
    }

    public function test_joiner_gets_the_remaining_months_of_the_year(): void
    {
        $service = $this->service();

        // Insured for a full year before joining in July: 6 months x 1.75.
        $this->assertSame(10.5, $service->entitlementForYear($this->employee('2026-07-01', Employee::INSURED_FULL_YEAR), 2026));
        // Uninsured, joined on June 16th: half of June + 6 months, at 1.25.
        $this->assertSame(8.13, $service->entitlementForYear($this->employee('2026-06-16'), 2026));
        // Nothing before the hire year.
        $this->assertSame(0.0, $service->entitlementForYear($this->employee('2026-06-16'), 2025));
    }

    public function test_accrued_days_round_to_the_nearest_whole_day(): void
    {
        $service = $this->service(['round_to_whole_days' => true]);

        $this->assertSame(3.0, $service->entitlementForYear($this->employee('2026-10-29'), 2026), '2.62');
        $this->assertSame(8.0, $service->entitlementForYear($this->employee('2026-06-16'), 2026), '8.13');
        $this->assertSame(11.0, $service->entitlementForYear($this->employee('2026-07-01', Employee::INSURED_FULL_YEAR), 2026), '10.5 rounds up');
        $this->assertSame(15.0, $service->entitlementForYear($this->employee('2026-01-01'), 2026));
    }

    public function test_rate_switches_after_the_first_year_when_insured_less_than_a_year(): void
    {
        // Joined 2025-07-01, insured less than a year: Jan-Jun 2026 at 1.25, Jul-Dec at 1.75.
        $this->assertSame(18.0, $this->service()->entitlementForYear($this->employee('2025-07-01', Employee::INSURED_LESS_THAN_YEAR), 2026));
    }

    public function test_earned_mode_only_counts_up_to_today(): void
    {
        $service = $this->service(['accrual' => 'earned']);

        $this->assertSame(3.75, $service->entitlementForYear($this->employee('2026-01-01'), 2026, Carbon::parse('2026-03-31')));
        $this->assertSame(15.0, $service->entitlementForYear($this->employee('2025-01-01'), 2025, Carbon::parse('2026-03-31')));
    }

    public function test_working_days_skip_fridays_and_official_holidays(): void
    {
        $service = $this->service();
        $start = Carbon::parse('2026-10-29'); // Thursday
        $end = Carbon::parse('2026-11-04');   // Wednesday, Friday 30th in between

        $this->assertSame(6.0, $service->countDays($start, $end, true, false, []));
        $this->assertSame(5.0, $service->countDays($start, $end, true, false, ['2026-11-01' => true]));
        $this->assertSame(7.0, $service->countDays($start, $end, false));
        $this->assertSame(0.5, $service->countDays($start, $start, true, true, []));
        $this->assertSame(0.0, $service->countDays(Carbon::parse('2026-10-30'), Carbon::parse('2026-10-30'), true, false, []));
    }

    public function test_unused_days_carry_over_for_two_years_then_expire(): void
    {
        $service = $this->service();
        $employee = $this->employee('2024-01-01', Employee::INSURED_FULL_YEAR); // 21 days a year
        $asOf = Carbon::parse('2026-01-01');
        $usage = [2026 => ['approved' => 10, 'pending' => 0]];

        $y2028 = $service->runBuckets($employee, 2026, 2028, $usage, 0, $asOf);
        $this->assertSame(53.0, $y2028['available'], '11 (2026) + 21 (2027) + 21 (2028)');
        $this->assertSame(32.0, $y2028['carried_over']);
        $this->assertSame(11.0, $y2028['expiring'], 'the 2026 days expire at the end of 2028');

        $y2029 = $service->runBuckets($employee, 2026, 2029, $usage, 0, $asOf);
        $this->assertSame(63.0, $y2029['available'], '2026 days are gone');
        $this->assertSame(42.0, $y2029['carried_over']);
    }

    public function test_oldest_days_are_used_first(): void
    {
        $service = $this->service();
        $employee = $this->employee('2024-01-01', Employee::INSURED_FULL_YEAR);
        $usage = [
            2026 => ['approved' => 10, 'pending' => 0],
            2027 => ['approved' => 15, 'pending' => 0], // 11 from 2026, 4 from 2027
        ];

        $y2028 = $service->runBuckets($employee, 2026, 2028, $usage, 0, Carbon::parse('2026-01-01'));

        $this->assertSame(38.0, $y2028['available'], '17 (2027) + 21 (2028)');
        $this->assertSame(0.0, $y2028['expiring']);
    }

    public function test_opening_balance_and_adjustments(): void
    {
        $service = $this->service();
        $employee = $this->employee('2024-01-01', Employee::INSURED_FULL_YEAR);

        $result = $service->runBuckets($employee, 2026, 2026, [], 5, Carbon::parse('2026-01-01'), [2026 => 2]);

        $this->assertSame(23.0, $result['entitlement'], '21 accrued + 2 added by HR');
        $this->assertSame(5.0, $result['carried_over']);
        $this->assertSame(28.0, $result['available']);
    }
}
