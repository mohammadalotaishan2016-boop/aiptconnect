<?php

namespace Modules\HR\Tests\Feature;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Modules\HR\Entities\Employee;
use Modules\HR\Entities\Leave;
use Modules\HR\Entities\LeaveType;
use Modules\HR\Entities\OfficialHoliday;
use Modules\HR\Support\HrRole;
use Tests\TestCase;

/**
 * Leave request, leave guide and holiday screens over HTTP, against the testing DB.
 * Everything runs inside a transaction that is rolled back.
 */
class LeavePolicyScreensTest extends TestCase
{
    use DatabaseTransactions;

    private User $user;
    private Employee $employee;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-10-29 10:00:00'));
        Storage::fake('local');
        // RestrictAccess (IP allow-list) is not part of what these tests check.
        config(['access_control.enabled' => false]);
        config(['hr.business_rules.leave.annual.balance_start_year' => 2026]); // default accrual: earned month by month

        $departmentId = DB::table('hr_departments')->insertGetId([
            'name' => 'Leave Screens Dept', 'code' => 'LVS-' . uniqid(), 'created_at' => now(), 'updated_at' => now(),
        ]);
        $positionId = DB::table('hr_positions')->insertGetId([
            'title' => 'HR Officer', 'code' => 'LVS-' . uniqid(), 'department_id' => $departmentId, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->user = User::create([
            'name' => 'Leave Screens',
            'email' => uniqid('lvs') . '@example.test',
            'username' => uniqid('lvs_'),
            'gender' => 'female',
            'password' => Hash::make('secret123'),
            'status' => 1,
            'login_status' => 0,
        ]);

        $employeeId = DB::table('hr_employees')->insertGetId([
            'user_id' => $this->user->id,
            'employee_id' => 'LVS-' . uniqid(),
            'first_name' => 'Leave',
            'last_name' => 'Screens',
            'email' => uniqid('lvs') . '@example.test',
            'department_id' => $departmentId,
            'position_id' => $positionId,
            'hire_date' => '2024-01-01',
            'social_insurance_status' => 'insured_full_year',
            'gender' => 'female',
            'base_salary' => 1000,
            'hr_role' => HrRole::HR_TEAM,
            'employment_status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->employee = Employee::findOrFail($employeeId);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_leave_screens_render(): void
    {
        $this->actingAs($this->user);

        $this->get(route('hr.leaves.create'))->assertOk()->assertSee('Casual Leave')->assertSee('إجازة وضع / أمومة', false);
        $this->get(route('hr.leaves.balance'))->assertOk()->assertSee('Annual days available');
        $this->get(route('hr.leave-types.index'))->assertOk()->assertSee('Hajj Leave');
        $this->get(route('hr.leave-types.edit', LeaveType::findByCode('casual_leave')))->assertOk();
        $this->get(route('hr.official-holidays.index'))->assertOk();
        $this->get(route('hr.leave-balances.create'))->assertOk();
        $this->get(route('hr.leave-balances.index'))->assertOk();
        $this->get(route('hr.leaves.index'))->assertOk();
        $this->get(route('hr.leaves.calendar'))->assertOk();
        $this->get(route('hr.employees.create'))->assertOk()->assertSee('social_insurance_status', false);
        $this->get(route('hr.employees.edit', $this->employee))->assertOk()->assertSee('social_insurance_status', false);
    }

    public function test_employee_submits_and_edits_a_leave_request(): void
    {
        $this->actingAs($this->user);

        // Sick leave without the medical report is refused.
        $this->post(route('hr.leaves.store'), [
            'leave_type' => 'sick_leave', 'start_date' => '2026-10-27', 'end_date' => '2026-10-28', 'reason' => 'flu', 'priority' => 'normal',
        ])->assertSessionHasErrors('policy');

        // Medical leave may be in the past, with the report attached.
        $this->post(route('hr.leaves.store'), [
            'leave_type' => 'sick_leave', 'start_date' => '2026-10-27', 'end_date' => '2026-10-28', 'reason' => 'flu', 'priority' => 'normal',
            'attachment' => UploadedFile::fake()->create('report.pdf', 100, 'application/pdf'),
        ])->assertSessionHasNoErrors()->assertSessionMissing('error');

        $sick = Leave::where('employee_id', $this->employee->id)->where('leave_type', 'sick_leave')->firstOrFail();
        $this->assertEquals(2, (float) $sick->total_days);
        Storage::disk('local')->assertExists($sick->attachments[0]['path']);
        $this->get(route('hr.leaves.attachment', [$sick, 0]))->assertOk();

        // Annual leave counts calendar days: Nov 1-7 is 7 days, Friday and the official holiday included.
        OfficialHoliday::create(['name_en' => 'Test Day', 'name_ar' => 'يوم', 'start_date' => '2026-11-02', 'end_date' => '2026-11-02', 'is_active' => true]);
        $this->post(route('hr.leaves.store'), [
            'leave_type' => 'vacation', 'start_date' => '2026-11-01', 'end_date' => '2026-11-07', 'reason' => 'trip', 'priority' => 'normal',
        ])->assertSessionHasNoErrors();

        $vacation = Leave::where('employee_id', $this->employee->id)->where('leave_type', 'vacation')->firstOrFail();
        $this->assertEquals(7, (float) $vacation->total_days);
        $this->assertSame('pending', $vacation->status);

        $this->get(route('hr.leaves.show', $vacation))->assertOk()->assertSee('Annual Leave');
        $this->get(route('hr.leaves.edit', $vacation))->assertOk();

        $this->put(route('hr.leaves.update', $vacation), [
            'leave_type' => 'vacation', 'start_date' => '2026-11-01', 'end_date' => '2026-11-04', 'reason' => 'shorter trip', 'priority' => 'normal',
        ])->assertSessionHasNoErrors();
        $this->assertEquals(4, (float) $vacation->fresh()->total_days);
    }

    public function test_hr_manages_holidays_and_leave_types(): void
    {
        $this->actingAs($this->user);

        $this->post(route('hr.official-holidays.store'), [
            'name_en' => 'Labor Day', 'name_ar' => 'عيد العمال', 'start_date' => '2026-05-01', 'is_active' => 1,
        ])->assertSessionHasNoErrors();
        $holiday = OfficialHoliday::where('name_en', 'Labor Day')->firstOrFail();
        $this->assertSame('2026-05-01', $holiday->end_date->toDateString());

        $this->put(route('hr.official-holidays.update', $holiday), [
            'name_en' => 'Labor Day', 'name_ar' => 'عيد العمال', 'start_date' => '2026-05-01', 'end_date' => '2026-05-02', 'is_active' => 0,
        ])->assertSessionHasNoErrors();
        $this->assertFalse($holiday->fresh()->is_active);

        $casual = LeaveType::findByCode('casual_leave');
        $this->put(route('hr.leave-types.update', $casual), array_merge($casual->only([
            'name_en', 'name_ar', 'category', 'balance_mode', 'max_per_request_unit', 'day_count',
        ]), ['yearly_cap' => 6, 'is_paid' => 1, 'is_active' => 1]))->assertSessionHasNoErrors();
        $this->assertEquals(6, (float) $casual->fresh()->yearly_cap);
    }

    public function test_annual_balance_form_follows_the_policy_unless_hr_types_a_new_total(): void
    {
        $this->actingAs($this->user);

        // Blank total = accrued by policy: 1.75/month earned up to Oct 29 = 17.39.
        $this->post(route('hr.leave-balances.store'), [
            'employee_id' => $this->employee->id, 'leave_type' => 'vacation', 'year' => 2026, 'used_days' => 0,
        ])->assertSessionHasNoErrors();
        $balance = \Modules\HR\Entities\LeaveBalance::where('employee_id', $this->employee->id)->where('leave_type', 'vacation')->where('year', 2026)->firstOrFail();
        $this->assertEquals(17.39, (float) $balance->total_days);
        $this->assertArrayNotHasKey('adjustment_days', $balance->custom_fields ?? []);

        // Saving the edit form with the shown total does not freeze it as an override.
        $form = ['employee_id' => $this->employee->id, 'leave_type' => 'vacation', 'year' => 2026, 'used_days' => 0, 'carried_over_days' => 0, 'notes' => 'checked'];
        $this->put(route('hr.leave-balances.update', $balance), $form + ['total_days' => 17.39])->assertSessionHasNoErrors();
        $this->assertEquals(0, (float) ($balance->fresh()->custom_fields['adjustment_days'] ?? 0));

        // A changed total is an HR adjustment on top of the policy.
        $this->put(route('hr.leave-balances.update', $balance), $form + ['total_days' => 25])->assertSessionHasNoErrors();
        $this->assertEquals(7.61, (float) $balance->fresh()->custom_fields['adjustment_days']);
        $this->assertEquals(25, (float) $balance->fresh()->total_days);
    }

    public function test_plain_employees_cannot_manage_the_policy(): void
    {
        $this->employee->update(['hr_role' => HrRole::EMPLOYEE]);
        $this->actingAs($this->user);

        $this->get(route('hr.leave-types.index'))->assertOk();
        $this->get(route('hr.leave-types.edit', LeaveType::findByCode('casual_leave')))->assertForbidden();
        $this->post(route('hr.official-holidays.store'), ['name_en' => 'x', 'name_ar' => 'x', 'start_date' => '2026-05-01'])->assertForbidden();
    }
}
