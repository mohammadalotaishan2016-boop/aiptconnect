<?php

namespace Modules\HR\Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Modules\HR\Support\HrRole;
use Tests\TestCase;

/**
 * Who may manage employees, branches and imports, and who may open another employee's pages.
 * Everything runs inside a transaction that is rolled back.
 */
class HrAccessControlTest extends TestCase
{
    use DatabaseTransactions;

    private int $departmentId;
    private int $otherDepartmentId;
    private int $positionId;

    protected function setUp(): void
    {
        parent::setUp();
        config(['access_control.enabled' => false]);

        $this->departmentId = DB::table('hr_departments')->insertGetId([
            'name' => 'Access Dept', 'code' => 'ACC-' . uniqid(), 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->otherDepartmentId = DB::table('hr_departments')->insertGetId([
            'name' => 'Other Dept', 'code' => 'ACC-' . uniqid(), 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->positionId = DB::table('hr_positions')->insertGetId([
            'title' => 'Access Tester', 'code' => 'ACC-' . uniqid(), 'department_id' => $this->departmentId, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function user(): User
    {
        return User::create([
            'name' => 'Access Tester',
            'email' => uniqid('acc') . '@example.test',
            'username' => uniqid('acc_'),
            'gender' => 'male',
            'password' => Hash::make('secret123'),
            'status' => 1,
            'login_status' => 0,
        ]);
    }

    /** @return array{0: ?User, 1: int} */
    private function employee(string $role, ?int $departmentId = null, bool $withUser = true): array
    {
        $user = $withUser ? $this->user() : null;
        $id = DB::table('hr_employees')->insertGetId([
            'user_id' => $user?->id,
            'employee_id' => 'ACC-' . uniqid(),
            'first_name' => 'Access',
            'last_name' => ucfirst($role),
            'email' => uniqid('acc') . '@example.test',
            'department_id' => $departmentId ?? $this->departmentId,
            'position_id' => $this->positionId,
            'hire_date' => '2024-01-01',
            'gender' => 'male',
            'base_salary' => 1000,
            'hr_role' => $role,
            'employment_status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return [$user, $id];
    }

    private function newEmployeePayload(string $role): array
    {
        return [
            'employee_id' => 'ACC-NEW-' . uniqid(),
            'first_name' => 'New',
            'last_name' => 'Hire',
            'department_id' => $this->departmentId,
            'position_id' => $this->positionId,
            'hr_role' => $role,
            'employment_type' => 'full_time',
            'hire_date' => '2026-01-01',
            'base_salary' => 5000,
        ];
    }

    public function test_users_without_an_hr_record_are_kept_out(): void
    {
        $this->actingAs($this->user());

        $this->get(route('hr.dashboard'))->assertForbidden();
        $this->get(route('hr.payrolls.index'))->assertForbidden();
        $this->get(route('hr.leaves.index'))->assertForbidden();
    }

    public function test_plain_employee_cannot_manage_employees(): void
    {
        [$user, $me] = $this->employee(HrRole::EMPLOYEE);
        [, $colleague] = $this->employee(HrRole::EMPLOYEE, $this->otherDepartmentId, false);
        $this->actingAs($user);

        $this->get(route('hr.employees.create'))->assertForbidden();
        $this->post(route('hr.employees.store'), $this->newEmployeePayload(HrRole::HR_TEAM))->assertForbidden();
        $this->assertFalse(DB::table('hr_employees')->where('first_name', 'New')->exists());

        $this->delete(route('hr.employees.destroy', $colleague))->assertForbidden();
        $this->assertNull(DB::table('hr_employees')->where('id', $colleague)->value('deleted_at'));

        $this->get(route('hr.employees.import'))->assertForbidden();
        $this->post(route('hr.employees.importStore'), [
            'import_file' => UploadedFile::fake()->create('employees.csv', 1, 'text/csv'),
        ])->assertForbidden();
        $this->post(route('hr.attendances.import.process'), [
            'attendance_file' => UploadedFile::fake()->create('attendance.csv', 1, 'text/csv'), 'import_mode' => 'replace',
        ])->assertForbidden();
    }

    public function test_employee_pages_are_limited_to_self_and_the_department_manager(): void
    {
        [$user, $me] = $this->employee(HrRole::EMPLOYEE);
        [, $colleague] = $this->employee(HrRole::EMPLOYEE, $this->otherDepartmentId, false);
        [$manager] = $this->employee(HrRole::MANAGER, $this->otherDepartmentId);

        $this->actingAs($user);
        foreach (['show', 'edit', 'profile', 'documents', 'attendance', 'leaves', 'training'] as $page) {
            $this->get(route("hr.employees.$page", $colleague))->assertForbidden();
        }
        $this->put(route('hr.employees.update', $colleague), ['phone' => '000'])->assertForbidden();
        $this->get(route('hr.employees.leaves', $me))->assertOk();

        $this->actingAs($manager);
        $this->get(route('hr.employees.leaves', $colleague))->assertOk();
        $this->get(route('hr.employees.leaves', $me))->assertForbidden();
    }

    public function test_only_hr_changes_the_hire_date(): void
    {
        [$user, $me] = $this->employee(HrRole::EMPLOYEE);
        $this->actingAs($user);

        $this->put(route('hr.employees.update', $me), ['hire_date' => '2000-01-01', 'phone' => '0100'])->assertSessionHasNoErrors();

        $row = DB::table('hr_employees')->where('id', $me)->first();
        $this->assertSame('2024-01-01', substr($row->hire_date, 0, 10), 'hire date drives the leave tier');
        $this->assertSame('0100', $row->phone);
    }

    public function test_hr_team_still_manages_employees_and_branches(): void
    {
        [$user] = $this->employee(HrRole::HR_TEAM);
        [, $leaver] = $this->employee(HrRole::EMPLOYEE, null, false);
        $this->actingAs($user);

        $this->post(route('hr.employees.store'), $this->newEmployeePayload(HrRole::DIRECTOR))->assertSessionHasNoErrors();
        $this->assertSame(HrRole::DIRECTOR, DB::table('hr_employees')->where('first_name', 'New')->value('hr_role'));

        $this->delete(route('hr.employees.destroy', $leaver))->assertRedirect(route('hr.employees.index'));
        $this->assertNotNull(DB::table('hr_employees')->where('id', $leaver)->value('deleted_at'));

        $this->post(route('hr.branches.store'), ['name' => 'Access Branch', 'code' => 'AB' . rand(1000, 9999), 'is_active' => 1])
            ->assertSessionHasNoErrors();
        $this->assertTrue(DB::table('hr_branches')->where('name', 'Access Branch')->exists());
    }

    public function test_branches_and_audit_logs_are_not_managed_by_employees(): void
    {
        [$user] = $this->employee(HrRole::EMPLOYEE);
        $this->actingAs($user);

        $this->get(route('hr.branches.index'))->assertOk();
        $this->get(route('hr.branches.create'))->assertForbidden();
        $this->post(route('hr.branches.store'), ['name' => 'Rogue Branch', 'code' => 'RB' . rand(1000, 9999)])->assertForbidden();
        $this->assertFalse(DB::table('hr_branches')->where('name', 'Rogue Branch')->exists());

        $this->get(route('hr.audit-logs.dashboard'))->assertForbidden();
    }
}
