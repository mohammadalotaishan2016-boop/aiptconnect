<?php

namespace Modules\HR\Tests\Feature;

use App\Http\Middleware\VerifyCsrfToken;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Modules\HR\Support\HrRole;
use Tests\TestCase;

/**
 * The hr.role gate is on every /hr route, and it rejects anyone without an active employee.
 */
class HrRoleGateTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        config(['access_control.enabled' => false]);
        $this->withoutMiddleware(VerifyCsrfToken::class);
    }

    private function user(): User
    {
        return User::create([
            'name' => 'Role Gate',
            'email' => uniqid('gate') . '@example.test',
            'username' => uniqid('gate_'),
            'gender' => 'male',
            'password' => Hash::make('secret123'),
            'status' => 1,
            'login_status' => 0,
        ]);
    }

    private function employee(string $role, array $extra = []): array
    {
        $user = $this->user();
        $departmentId = DB::table('hr_departments')->insertGetId([
            'name' => 'Gate Dept', 'code' => 'GATE-' . uniqid(), 'created_at' => now(), 'updated_at' => now(),
        ]);
        $positionId = DB::table('hr_positions')->insertGetId([
            'title' => 'Gate Role', 'code' => 'GATE-' . uniqid(), 'department_id' => $departmentId, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $id = DB::table('hr_employees')->insertGetId(array_merge([
            'user_id' => $user->id,
            'employee_id' => 'GATE-' . uniqid(),
            'first_name' => 'Gate',
            'last_name' => ucfirst($role),
            'email' => uniqid('gate') . '@example.test',
            'department_id' => $departmentId,
            'position_id' => $positionId,
            'hire_date' => '2024-01-01',
            'gender' => 'male',
            'base_salary' => 1000,
            'hr_role' => $role,
            'employment_status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ], $extra));

        return [$user, $id];
    }

    /** @return \Illuminate\Routing\Route[] */
    private function hrRoutes(): array
    {
        return collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($route) => $route->uri() === 'hr' || str_starts_with($route->uri(), 'hr/'))
            ->values()
            ->all();
    }

    public function test_every_hr_route_declares_the_role_gate(): void
    {
        $routes = $this->hrRoutes();
        $this->assertNotEmpty($routes);

        foreach ($routes as $route) {
            $middleware = $route->gatherMiddleware();
            $gated = collect($middleware)->contains(function ($name) {
                return is_string($name) && (
                    str_starts_with($name, 'hr.role:')
                    || str_contains($name, 'EnsureHrRole:')
                );
            });

            $this->assertTrue($gated, $route->uri() . ' has no hr.role middleware');
        }
    }

    public function test_a_user_with_no_hr_record_is_forbidden_on_every_hr_route(): void
    {
        $this->actingAs($this->user());

        foreach ($this->hrRoutes() as $route) {
            $method = collect($route->methods())->first(fn ($name) => ! in_array($name, ['HEAD', 'OPTIONS'], true));
            $uri = '/' . preg_replace('/\{[^}]+\}/', '1', $route->uri());

            $this->call($method, $uri)->assertForbidden();
        }
    }

    public function test_soft_deleted_and_terminated_employees_are_forbidden(): void
    {
        [$deletedUser, $deletedId] = $this->employee(HrRole::HR_TEAM);
        DB::table('hr_employees')->where('id', $deletedId)->update(['deleted_at' => now()]);
        $this->actingAs($deletedUser)->get(route('hr.dashboard'))->assertForbidden();

        [$endedUser, $endedId] = $this->employee(HrRole::MANAGER);
        DB::table('hr_employees')->where('id', $endedId)->update(['termination_date' => '2026-01-01']);
        $this->actingAs($endedUser)->get(route('hr.branches.index'))->assertForbidden();

        [$statusUser, $statusId] = $this->employee(HrRole::DIRECTOR, ['employment_status' => 'terminated']);
        $this->actingAs($statusUser)->get(route('hr.branches.index'))->assertForbidden();
    }

    public function test_the_minimum_role_keeps_existing_access(): void
    {
        [$employee] = $this->employee(HrRole::EMPLOYEE);
        $this->actingAs($employee);
        $this->get(route('hr.branches.index'))->assertOk();
        $this->get(route('hr.dashboard.hr-team'))->assertForbidden();
        $this->get(route('hr.employees.index'))->assertForbidden();
        $this->get(route('hr.employees.create'))->assertForbidden();
        $this->get(route('hr.audit-logs.dashboard'))->assertForbidden();

        [$manager] = $this->employee(HrRole::MANAGER);
        $this->actingAs($manager);
        $this->get(route('hr.employees.index'))->assertOk();
        $this->get(route('hr.manager.approvals'))->assertOk();
        $this->get(route('hr.dashboard.hr-team'))->assertForbidden();
        $this->get(route('hr.employees.create'))->assertForbidden();
        $this->get(route('hr.departments.index'))->assertForbidden();

        [$director] = $this->employee(HrRole::DIRECTOR);
        $this->actingAs($director);
        $this->get(route('hr.employees.export'))->assertOk();
        $this->get(route('hr.dashboard.hr-team'))->assertForbidden();
        $this->get(route('hr.departments.index'))->assertForbidden();

        [$hr] = $this->employee(HrRole::HR_TEAM);
        $this->actingAs($hr);
        $this->get(route('hr.dashboard.hr-team'))->assertOk();
        $this->get(route('hr.employees.create'))->assertOk();
        $this->get(route('hr.departments.index'))->assertOk();
    }
}
