<?php

namespace Modules\HR\Tests\Unit;

use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Modules\HR\Entities\Employee;
use Modules\HR\Entities\Leave;
use Modules\HR\Entities\LeaveBalance;
use Modules\HR\Entities\LeaveType;
use Modules\HR\Services\LeavePolicyService;
use Modules\HR\Support\HrRole;
use Tests\TestCase;

/**
 * Per-type leave rules and the approval / cancel balance sync, against the testing DB.
 * Everything runs inside a transaction that is rolled back.
 */
class LeavePolicyServiceTest extends TestCase
{
    use DatabaseTransactions;

    private int $departmentId;
    private int $positionId;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-10-29 10:00:00'));
        config(['hr.business_rules.leave.annual.balance_start_year' => 2026]); // default accrual: earned month by month

        $this->departmentId = DB::table('hr_departments')->insertGetId([
            'name' => 'Leave Test Dept', 'code' => 'LVT-' . uniqid(), 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->positionId = DB::table('hr_positions')->insertGetId([
            'title' => 'Leave Tester', 'code' => 'LVT-' . uniqid(), 'department_id' => $this->departmentId, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function employee(array $attributes = []): Employee
    {
        $id = DB::table('hr_employees')->insertGetId(array_merge([
            'employee_id' => 'LVT-' . uniqid(),
            'first_name' => 'Leave',
            'last_name' => 'Tester',
            'email' => uniqid('lvt') . '@example.test',
            'department_id' => $this->departmentId,
            'position_id' => $this->positionId,
            'hire_date' => '2024-01-01',
            'social_insurance_status' => 'insured_full_year', // 21 days a year
            'gender' => 'male',
            'base_salary' => 1000,
            'hr_role' => HrRole::EMPLOYEE,
            'created_at' => now(),
            'updated_at' => now(),
        ], $attributes));

        return Employee::findOrFail($id);
    }

    private function leave(Employee $employee, string $type, string $start, string $end, float $days, string $status = 'hr_approved'): int
    {
        return DB::table('hr_leaves')->insertGetId([
            'employee_id' => $employee->id,
            'leave_type' => $type,
            'start_date' => $start,
            'end_date' => $end,
            'total_days' => $days,
            'status' => $status,
            'reason' => 'test',
            'created_by' => $employee->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function check(Employee $employee, string $type, string $start, string $end, bool $attachment = false, ?int $exclude = null): array
    {
        return app(LeavePolicyService::class)->check($employee, $type, Carbon::parse($start), Carbon::parse($end), false, $attachment, $exclude);
    }

    public function test_annual_leave_is_limited_by_the_accrued_balance(): void
    {
        $employee = $this->employee();
        $this->leave($employee, 'vacation', '2026-03-01', '2026-03-18', 16);

        // Earned by Oct 29 at 1.75/month: 9 months + 29/31 of October = 17.39 (no rounding). 17.39 - 16 = 1.39 left.
        // Annual leave counts calendar days: Nov 1-7 is 7 days, Friday included.
        $result = $this->check($employee, 'vacation', '2026-11-01', '2026-11-07');
        $this->assertSame(7.0, $result['days']);
        $this->assertStringContainsString('Insufficient annual leave balance: 1.39', implode(' ', $result['errors']));

        $friday = $this->check($employee, 'vacation', '2026-11-06', '2026-11-06');
        $this->assertSame(1.0, $friday['days'], 'a Friday inside annual leave counts');
        $this->assertSame([], $friday['errors']);
    }

    public function test_casual_leave_has_its_own_seven_day_cap_inside_the_annual_balance(): void
    {
        $employee = $this->employee();
        $this->leave($employee, 'casual_leave', '2026-02-01', '2026-02-05', 5);

        $errors = $this->check($employee, 'casual_leave', '2026-11-01', '2026-11-03')['errors'];
        $this->assertStringContainsString('limited to 7 days a year: 2 day(s) left', implode(' ', $errors));

        // Casual days also reduce the annual balance: 17.39 earned so far - 5 = 12.39.
        $summary = app(\Modules\HR\Services\LeaveEntitlementService::class)->annualSummary($employee, 2026);
        $this->assertSame(12.39, $summary['available']);
        $this->assertSame(2.0, $summary['casual_available']);
    }

    public function test_maternity_is_four_consecutive_months_for_female_employees(): void
    {
        $male = $this->employee();
        $this->assertStringContainsString('only available to female', implode(' ', $this->check($male, 'maternity_leave', '2026-11-01', '2027-02-28')['errors']));

        $female = $this->employee(['gender' => 'female']);
        $ok = $this->check($female, 'maternity_leave', '2026-11-01', '2027-02-28');
        $this->assertSame([], $ok['errors']);
        $this->assertSame(120.0, $ok['days'], 'calendar days, Fridays included');

        $this->assertStringContainsString('limited to 4 month(s)', implode(' ', $this->check($female, 'maternity_leave', '2026-11-01', '2027-03-01')['errors']));
    }

    public function test_hajj_needs_five_years_and_is_once_per_service(): void
    {
        $junior = $this->employee(['hire_date' => '2023-01-01']);
        $this->assertStringContainsString('requires 5 years of service', implode(' ', $this->check($junior, 'hajj_leave', '2026-11-01', '2026-11-30')['errors']));

        $senior = $this->employee(['hire_date' => '2015-01-01']);
        $this->assertSame([], $this->check($senior, 'hajj_leave', '2026-11-01', '2026-11-30')['errors']);
        $this->assertStringContainsString('limited to 30 day(s)', implode(' ', $this->check($senior, 'hajj_leave', '2026-11-01', '2026-12-01')['errors']));

        // A rejected or cancelled request does not use up the once-per-service limit.
        $this->leave($senior, 'hajj_leave', '2019-07-01', '2019-07-30', 30, 'rejected');
        $this->leave($senior, 'hajj_leave', '2019-08-01', '2019-08-30', 30, 'cancelled');
        $this->assertSame([], $this->check($senior, 'hajj_leave', '2026-11-01', '2026-11-30')['errors']);

        $pending = $this->leave($senior, 'hajj_leave', '2027-07-01', '2027-07-30', 30, 'pending');
        $this->assertStringContainsString('only be taken once', implode(' ', $this->check($senior, 'hajj_leave', '2026-11-01', '2026-11-30')['errors']), 'a pending request holds it');
        DB::table('hr_leaves')->where('id', $pending)->delete();

        $this->leave($senior, 'hajj_leave', '2020-07-01', '2020-07-30', 30);
        $this->assertStringContainsString('only be taken once', implode(' ', $this->check($senior, 'hajj_leave', '2026-11-01', '2026-11-30')['errors']));
    }

    public function test_marriage_is_six_days_excluding_fridays(): void
    {
        $employee = $this->employee();

        // Nov 1-7: 7 calendar days, 6 working days (Friday 6th excluded).
        $this->assertSame([], $this->check($employee, 'marriage_leave', '2026-11-01', '2026-11-07')['errors']);
        $this->assertStringContainsString('limited to 6 day(s)', implode(' ', $this->check($employee, 'marriage_leave', '2026-11-01', '2026-11-08')['errors']));
    }

    public function test_official_holidays_and_fridays_are_skipped_only_for_marriage_leave(): void
    {
        $employee = $this->employee();
        DB::table('hr_official_holidays')->insert([
            'name_en' => 'Test Holiday', 'name_ar' => 'عطلة', 'start_date' => '2026-11-02', 'end_date' => '2026-11-03',
            'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);

        // Nov 1-7: Friday 6th and the 2-day holiday are skipped for marriage leave...
        $this->assertSame(4.0, $this->check($employee, 'marriage_leave', '2026-11-01', '2026-11-07')['days']);
        // ...and counted for every other type.
        foreach (['vacation', 'casual_leave', 'bereavement_leave', 'unpaid_leave', 'military_leave'] as $type) {
            $this->assertSame(7.0, $this->check($employee, $type, '2026-11-01', '2026-11-07')['days'], $type);
        }
    }

    public function test_paternity_is_one_day_for_male_employees(): void
    {
        $father = $this->employee();
        $this->assertSame([], $this->check($father, 'paternity_leave', '2026-11-02', '2026-11-02')['errors']);
        $this->assertStringContainsString('limited to 1 day(s)', implode(' ', $this->check($father, 'paternity_leave', '2026-11-02', '2026-11-03')['errors']));

        $mother = $this->employee(['gender' => 'female']);
        $this->assertStringContainsString('only available to male', implode(' ', $this->check($mother, 'paternity_leave', '2026-11-02', '2026-11-02')['errors']));
    }

    public function test_bereavement_is_three_calendar_days(): void
    {
        $employee = $this->employee();

        // Nov 5-7 includes Friday 6th, which counts.
        $this->assertSame([], $this->check($employee, 'bereavement_leave', '2026-11-05', '2026-11-07')['errors']);
        $this->assertStringContainsString('limited to 3 day(s)', implode(' ', $this->check($employee, 'bereavement_leave', '2026-11-05', '2026-11-08')['errors']));
    }

    public function test_umrah_unpaid_and_military_have_no_balance_or_day_limit(): void
    {
        $employee = $this->employee();
        $this->leave($employee, 'vacation', '2026-03-01', '2026-03-17', 17); // annual balance used up

        foreach (['umrah_leave' => 15, 'unpaid_leave' => 30, 'military_leave' => 365] as $type => $days) {
            $end = Carbon::parse('2026-11-01')->addDays($days - 1)->toDateString();
            $result = $this->check($employee, $type, '2026-11-01', $end);
            $this->assertSame([], $result['errors'], $type);
            $this->assertSame((float) $days, $result['days'], $type);
        }

        $this->assertFalse(LeaveType::findByCode('unpaid_leave')->is_paid);
    }

    public function test_medical_and_study_leave_need_an_attachment(): void
    {
        $employee = $this->employee();

        $this->assertStringContainsString('requires a supporting document', implode(' ', $this->check($employee, 'sick_leave', '2026-10-27', '2026-10-28')['errors']));
        $this->assertSame([], $this->check($employee, 'sick_leave', '2026-10-27', '2026-10-28', true)['errors']);
        $this->assertStringContainsString('requires a supporting document', implode(' ', $this->check($employee, 'study_leave', '2026-11-01', '2026-11-01')['errors']));
        $this->assertStringContainsString('requires a supporting document', implode(' ', $this->check($employee, 'quarantine_leave', '2026-10-27', '2026-10-28')['errors']));
        $this->assertSame([], $this->check($employee, 'quarantine_leave', '2026-10-27', '2026-10-28', true)['errors']);
    }

    public function test_comp_off_uses_days_granted_by_hr(): void
    {
        $employee = $this->employee();
        $this->assertStringContainsString('Insufficient', implode(' ', $this->check($employee, 'compensatory_leave', '2026-11-01', '2026-11-01')['errors']));

        LeaveBalance::create([
            'employee_id' => $employee->id, 'leave_type' => 'compensatory_leave', 'year' => 2026,
            'total_days' => 2, 'used_days' => 0, 'carried_over_days' => 0, 'reset_date' => '2026-01-01',
        ]);

        $this->assertSame([], $this->check($employee, 'compensatory_leave', '2026-11-01', '2026-11-02')['errors']);
        $this->assertNotSame([], $this->check($employee, 'compensatory_leave', '2026-11-01', '2026-11-03')['errors']);
    }

    public function test_overlapping_requests_are_rejected(): void
    {
        $employee = $this->employee();
        $existing = $this->leave($employee, 'vacation', '2026-11-02', '2026-11-03', 2, 'pending');

        $this->assertStringContainsString('already have a leave request', implode(' ', $this->check($employee, 'vacation', '2026-11-03', '2026-11-04')['errors']));
        $this->assertSame([], $this->check($employee, 'vacation', '2026-11-03', '2026-11-04', false, $existing)['errors'], 'editing the same request');
    }

    public function test_hr_approval_and_cancellation_sync_the_annual_balance(): void
    {
        $employee = $this->employee();
        $leave = Leave::findOrFail($this->leave($employee, 'vacation', '2026-11-01', '2026-11-04', 4, 'manager_approved'));

        $this->assertTrue($leave->approve($employee->id, 'ok', HrRole::HR_TEAM));
        $this->assertSame('hr_approved', $leave->fresh()->status);

        // 17.39 days earned by Oct 29.
        $balance = LeaveBalance::where('employee_id', $employee->id)->where('leave_type', LeaveType::ANNUAL)->where('year', 2026)->firstOrFail();
        $this->assertEquals(17.39, (float) $balance->total_days);
        $this->assertEquals(4, (float) $balance->used_days);
        $this->assertEquals(13.39, (float) $balance->remaining_days);

        $this->assertTrue($leave->fresh()->cancel($employee->id, 'plans changed'));
        $this->assertEquals(0, (float) $balance->fresh()->used_days);
        $this->assertEquals(17.39, (float) $balance->fresh()->remaining_days);
    }

    public function test_balance_counts_from_the_first_employment_contract_with_carry_over(): void
    {
        config(['hr.business_rules.leave.annual.balance_start_year' => null]);

        // Imported with a 2025 hire date; the real start is the 2024 contract. Not insured.
        $employee = $this->employee(['hire_date' => '2025-08-21', 'social_insurance_status' => 'not_insured']);
        DB::table('hr_contracts')->insert([
            'contract_number' => 'LVT-' . uniqid(), 'title' => 'Employment', 'type' => 'employment', 'status' => 'active',
            'employee_id' => $employee->id, 'start_date' => '2024-01-01', 'created_by' => \App\Models\User::create([
                'name' => 'Contract Author', 'email' => uniqid('lvt') . '@example.test', 'username' => uniqid('lvt_'),
                'gender' => 'male', 'password' => 'x', 'status' => 1, 'login_status' => 0,
            ])->id,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->leave($employee, 'vacation', '2025-09-01', '2025-09-10', 10);

        $service = app(\Modules\HR\Services\LeaveEntitlementService::class);
        $this->assertSame('2024-01-01', $service->startDate($employee)->toDateString());

        // 2024 (first year, 1.25): 15, 10 of them used in 2025 (oldest first) -> 5 left.
        // 2025 (after a year of work, 1.75 even though not insured): 21. 2026 earned by Oct 29: 17.39.
        $summary = $service->annualSummary($employee, 2026);
        $this->assertSame(17.39, $summary['entitlement']);
        $this->assertSame(26.0, $summary['carried_over']);
        $this->assertSame(43.39, $summary['available']);
        $this->assertSame(0.0, $summary['expiring_at_year_end'], 'carried-over days do not expire');
    }

    public function test_approval_is_blocked_when_the_balance_ran_out(): void
    {
        $employee = $this->employee();
        $this->leave($employee, 'vacation', '2026-03-01', '2026-03-24', 20);
        $leave = Leave::findOrFail($this->leave($employee, 'vacation', '2026-11-01', '2026-11-03', 3, 'manager_approved'));

        $this->assertNotSame([], $leave->policyErrors());
        $this->assertFalse($leave->approve($employee->id, null, HrRole::HR_TEAM));
        $this->assertSame('manager_approved', $leave->fresh()->status);
    }
}
