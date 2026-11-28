<?php

namespace Modules\HR\Tests\Feature;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Modules\HR\Entities\Leave;
use Modules\HR\Entities\LeaveBalance;
use Modules\HR\Support\HrRole;
use Tests\TestCase;

/**
 * Manager → HR approval of leave requests over HTTP, the way the screens call it (fetch + JSON).
 * Everything runs inside a transaction that is rolled back.
 */
class LeaveApprovalFlowTest extends TestCase
{
    use DatabaseTransactions;

    private int $departmentId;
    private int $positionId;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-10-29 10:00:00'));
        config(['access_control.enabled' => false]);
        config(['hr.business_rules.leave.annual.balance_start_year' => 2026]); // default accrual: earned month by month

        $this->departmentId = DB::table('hr_departments')->insertGetId([
            'name' => 'Approval Dept', 'code' => 'APR-' . uniqid(), 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->positionId = DB::table('hr_positions')->insertGetId([
            'title' => 'Approval Tester', 'code' => 'APR-' . uniqid(), 'department_id' => $this->departmentId, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /** @return array{0: User, 1: int} */
    private function employee(string $role): array
    {
        $user = User::create([
            'name' => 'Approval ' . $role, 'email' => uniqid('apr') . '@example.test', 'username' => uniqid('apr_'),
            'gender' => 'male', 'password' => Hash::make('secret123'), 'status' => 1, 'login_status' => 0,
        ]);
        $id = DB::table('hr_employees')->insertGetId([
            'user_id' => $user->id, 'employee_id' => 'APR-' . uniqid(), 'first_name' => 'Approval', 'last_name' => ucfirst($role),
            'email' => uniqid('apr') . '@example.test', 'department_id' => $this->departmentId, 'position_id' => $this->positionId,
            'hire_date' => '2024-01-01', 'social_insurance_status' => 'insured_full_year', 'gender' => 'male', 'base_salary' => 1000,
            'hr_role' => $role, 'employment_status' => 'active', 'created_at' => now(), 'updated_at' => now(),
        ]);

        return [$user, $id];
    }

    private function request(int $employeeId): Leave
    {
        return Leave::findOrFail(DB::table('hr_leaves')->insertGetId([
            'employee_id' => $employeeId, 'leave_type' => 'vacation', 'start_date' => '2026-11-01', 'end_date' => '2026-11-04',
            'total_days' => 4, 'status' => 'pending', 'reason' => 'trip', 'created_by' => $employeeId,
            'created_at' => now(), 'updated_at' => now(),
        ]));
    }

    private function decide(User $user, Leave $leave, string $action, array $body = [])
    {
        return $this->actingAs($user)->postJson(route("hr.leaves.$action", $leave), $body);
    }

    public function test_employee_request_goes_through_manager_then_hr(): void
    {
        [$staffUser, $staff] = $this->employee(HrRole::EMPLOYEE);
        [$managerUser] = $this->employee(HrRole::MANAGER);
        [$hrUser] = $this->employee(HrRole::HR_TEAM);
        $leave = $this->request($staff);

        $this->decide($staffUser, $leave, 'approve')->assertForbidden();
        $this->decide($hrUser, $leave, 'approve')->assertForbidden()->assertJsonFragment(['message' => 'Leave request must be approved by the manager first.']);

        $this->actingAs($managerUser)->get(route('hr.manager.approvals'))->assertOk()->assertSee('Approval Employee');
        $this->actingAs($managerUser)->get(route('hr.leaves.show', $leave))->assertOk()->assertSee('approveLeave(' . $leave->id . ')', false);
        $this->decide($managerUser, $leave, 'approve', ['approval_notes' => 'ok'])->assertOk()->assertJson(['success' => true]);
        $this->assertSame('manager_approved', $leave->fresh()->status);

        // HR now sees it in its queue and on the request page.
        $this->actingAs($hrUser)->get(route('hr.manager.approvals'))->assertOk()->assertSee('Approval Employee');
        $this->actingAs($hrUser)->get(route('hr.leaves.show', $leave))->assertOk()->assertSee('approveLeave(' . $leave->id . ')', false);
        $this->decide($managerUser, $leave, 'approve')->assertForbidden();
        $this->decide($hrUser, $leave, 'approve')->assertOk()->assertJson(['success' => true]);
        $this->assertSame('hr_approved', $leave->fresh()->status);

        $balance = LeaveBalance::where('employee_id', $staff)->where('leave_type', 'vacation')->where('year', 2026)->firstOrFail();
        $this->assertEquals(4, (float) $balance->used_days);

        $this->decide($hrUser, $leave, 'reject', ['rejection_reason' => 'late'])->assertForbidden()
            ->assertJsonFragment(['message' => 'Leave request has already been processed.']);
    }

    public function test_manager_approves_their_own_request_then_hr_gives_final_approval(): void
    {
        [$managerUser, $manager] = $this->employee(HrRole::MANAGER);
        [$hrUser, $hr] = $this->employee(HrRole::HR_TEAM);
        [$otherHrUser] = $this->employee(HrRole::HR_TEAM);
        $leave = $this->request($manager);

        $this->actingAs($managerUser)->get(route('hr.manager.approvals'))->assertOk()->assertSee('Approval Manager');
        $this->actingAs($managerUser)->get(route('hr.leaves.show', $leave))->assertOk()->assertSee('approveLeave(' . $leave->id . ')', false);
        $this->decide($managerUser, $leave, 'approve')->assertOk()->assertJson(['success' => true]);
        $this->assertSame('manager_approved', $leave->fresh()->status);

        $this->decide($hrUser, $leave, 'approve')->assertOk()->assertJson(['success' => true]);
        $this->assertSame('hr_approved', $leave->fresh()->status);

        // An HR member's own request needs another HR member.
        $own = $this->request($hr);
        $this->decide($hrUser, $own, 'approve')->assertForbidden()
            ->assertJsonFragment(['message' => 'Another HR team member has to decide on your own leave request.']);
        $this->decide($otherHrUser, $own, 'approve')->assertOk()->assertJson(['success' => true]);
        $this->assertSame('hr_approved', $own->fresh()->status);
    }

    public function test_admin_can_do_anything_including_approving_their_own_request(): void
    {
        [$adminUser, $admin] = $this->employee(HrRole::EMPLOYEE);
        \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'SuperAdmin', 'guard_name' => 'web']);
        $adminUser->assignRole('SuperAdmin');
        $own = $this->request($admin);

        $this->actingAs($adminUser)->get(route('hr.employees.create'))->assertOk();
        $this->actingAs($adminUser)->get(route('hr.audit-logs.dashboard'))->assertOk();
        $this->actingAs($adminUser)->get(route('hr.manager.approvals'))->assertOk()->assertSee('Approval Employee');

        // Straight to final approval, on their own request.
        $this->decide($adminUser, $own, 'approve')->assertOk()->assertJson(['success' => true]);
        $this->assertSame('hr_approved', $own->fresh()->status);

        // Acting as HR is per request only: the stored role is untouched, even after saving the record.
        $this->actingAs($adminUser)->put(route('hr.employees.update', $admin), ['phone' => '0123'] + (array) (DB::table('hr_employees')->where('id', $admin)->first(['employee_id', 'first_name', 'last_name', 'department_id', 'position_id', 'hire_date', 'base_salary']))
            + ['hr_role' => HrRole::EMPLOYEE, 'employment_status' => 'active', 'employment_type' => 'full_time']);
        $this->assertSame(HrRole::EMPLOYEE, DB::table('hr_employees')->where('id', $admin)->value('hr_role'));
        $this->assertSame('0123', DB::table('hr_employees')->where('id', $admin)->value('phone'));
    }

    public function test_hr_and_admin_can_edit_other_peoples_requests(): void
    {
        [, $staff] = $this->employee(HrRole::EMPLOYEE);
        [$managerUser] = $this->employee(HrRole::MANAGER);
        [$hrUser] = $this->employee(HrRole::HR_TEAM);
        [$adminUser] = $this->employee(HrRole::EMPLOYEE);
        \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'SuperAdmin', 'guard_name' => 'web']);
        $adminUser->assignRole('SuperAdmin');

        $leave = $this->request($staff);
        DB::table('hr_leaves')->where('id', $leave->id)->update(['leave_type' => '']); // legacy row without a type

        $this->actingAs($managerUser)->get(route('hr.leaves.edit', $leave))->assertForbidden();
        $this->actingAs($hrUser)->get(route('hr.leaves.edit', $leave))->assertOk();
        $this->actingAs($adminUser)->get(route('hr.leaves.edit', $leave))->assertOk();

        $form = ['leave_type' => 'vacation', 'start_date' => '2026-11-01', 'end_date' => '2026-11-02', 'reason' => 'fixed by HR', 'priority' => 'normal'];
        $this->actingAs($hrUser)->put(route('hr.leaves.update', $leave), $form)->assertSessionHasNoErrors();
        $this->assertSame('vacation', $leave->fresh()->leave_type);
        $this->assertEquals(2, (float) $leave->fresh()->total_days);

        // Approved requests: locked for HR, open to an admin (and the balance follows).
        DB::table('hr_leaves')->where('id', $leave->id)->update(['status' => 'hr_approved']);
        $this->actingAs($hrUser)->get(route('hr.leaves.edit', $leave))->assertRedirect(route('hr.leaves.show', $leave));
        $this->actingAs($adminUser)->get(route('hr.leaves.edit', $leave))->assertOk();
        $this->actingAs($adminUser)->put(route('hr.leaves.update', $leave), ['end_date' => '2026-11-03'] + $form)->assertSessionHasNoErrors();
        $balance = LeaveBalance::where('employee_id', $staff)->where('leave_type', 'vacation')->where('year', 2026)->firstOrFail();
        $this->assertEquals(3, (float) $balance->used_days);
    }

    public function test_director_is_the_first_step_for_any_department_and_for_their_own_request(): void
    {
        [, $staff] = $this->employee(HrRole::EMPLOYEE);
        [$directorUser, $director] = $this->employee(HrRole::DIRECTOR);
        [$hrUser] = $this->employee(HrRole::HR_TEAM);

        // The employee works in another department: directors see the whole organisation.
        $otherDepartment = DB::table('hr_departments')->insertGetId([
            'name' => 'Other Dept', 'code' => 'APR-' . uniqid(), 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('hr_employees')->where('id', $staff)->update(['department_id' => $otherDepartment]);
        $leave = $this->request($staff);

        $this->actingAs($directorUser)->get(route('hr.manager.approvals'))->assertOk()->assertSee('Approval Employee');
        $this->decide($directorUser, $leave, 'approve')->assertOk()->assertJson(['success' => true]);
        $this->assertSame('manager_approved', $leave->fresh()->status);
        $this->decide($directorUser, $leave, 'approve')->assertForbidden();
        $this->decide($hrUser, $leave, 'approve')->assertOk()->assertJson(['success' => true]);
        $this->assertSame('hr_approved', $leave->fresh()->status);

        $own = $this->request($director);
        $this->decide($directorUser, $own, 'approve')->assertOk()->assertJson(['success' => true]);
        $this->assertSame('manager_approved', $own->fresh()->status, 'HR still gives the final approval');
    }

    public function test_rejection_needs_a_reason_and_hr_can_reject_at_either_step(): void
    {
        [, $staff] = $this->employee(HrRole::EMPLOYEE);
        [$hrUser] = $this->employee(HrRole::HR_TEAM);
        $leave = $this->request($staff);

        $this->decide($hrUser, $leave, 'reject')->assertOk()->assertJson(['success' => false]);
        $this->decide($hrUser, $leave, 'reject', ['rejection_reason' => 'busy season'])->assertOk()->assertJson(['success' => true]);
        $this->assertSame('rejected', $leave->fresh()->status);
    }
}
