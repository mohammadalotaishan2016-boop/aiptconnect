<?php

namespace Modules\HR\Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Modules\HR\Support\HrRole;
use Tests\TestCase;

/**
 * HR audit logs: hr_team only, whitelisted model aliases, and no deletion from the web.
 */
class AuditLogAccessTest extends TestCase
{
    use DatabaseTransactions;

    private int $departmentId;
    private int $positionId;

    protected function setUp(): void
    {
        parent::setUp();
        config(['access_control.enabled' => false, 'audit.retention_days' => 365]);
        $this->withoutMiddleware([
            \App\Http\Middleware\VerifyCsrfToken::class,
            \App\Http\Middleware\RestrictAccess::class,
        ]);

        $this->departmentId = DB::table('hr_departments')->insertGetId([
            'name' => 'Audit Dept', 'code' => 'AUD-' . uniqid(), 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->positionId = DB::table('hr_positions')->insertGetId([
            'title' => 'Audit Tester', 'code' => 'AUD-' . uniqid(), 'department_id' => $this->departmentId, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function employee(string $role): User
    {
        $user = User::create([
            'name' => 'Audit Tester',
            'email' => uniqid('aud') . '@example.test',
            'username' => uniqid('aud_'),
            'gender' => 'male',
            'password' => Hash::make('secret123'),
            'status' => 1,
            'login_status' => 0,
        ]);
        DB::table('hr_employees')->insert([
            'user_id' => $user->id,
            'employee_id' => 'AUD-' . uniqid(),
            'first_name' => 'Audit',
            'last_name' => ucfirst($role),
            'email' => uniqid('aud') . '@example.test',
            'department_id' => $this->departmentId,
            'position_id' => $this->positionId,
            'hire_date' => '2024-01-01',
            'gender' => 'male',
            'base_salary' => 1000,
            'hr_role' => $role,
            'employment_status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $user;
    }

    private function log(User $user, string $createdAt): int
    {
        return DB::table('audit_logs')->insertGetId([
            'auditable_type' => User::class,
            'auditable_id' => $user->id,
            'user_id' => $user->id,
            'event' => 'updated',
            'old_values' => json_encode(['base_salary' => 1000]),
            'new_values' => json_encode(['base_salary' => 2000]),
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ]);
    }

    /** @return list<RoutingRoute> */
    private function auditRoutes(): array
    {
        return array_values(array_filter(
            Route::getRoutes()->getRoutes(),
            fn (RoutingRoute $route) => str_starts_with($route->uri(), 'hr/audit-logs'),
        ));
    }

    public function test_non_hr_team_users_get_403_on_every_audit_log_route(): void
    {
        $hr = $this->employee(HrRole::HR_TEAM);
        $logId = $this->log($hr, now()->toDateTimeString());

        foreach ([HrRole::EMPLOYEE, HrRole::MANAGER, HrRole::DIRECTOR] as $role) {
            $this->actingAs($this->employee($role));

            foreach ($this->auditRoutes() as $route) {
                $uri = strtr($route->uri(), [
                    '{auditLog}' => $logId, '{modelType}' => 'user', '{modelId}' => $hr->id, '{user}' => $hr->id,
                ]);
                $method = collect($route->methods())->first(fn ($m) => $m !== 'HEAD');
                $this->call($method, '/' . $uri)->assertForbidden();
            }
        }
    }

    public function test_hr_team_can_open_the_audit_log_screens(): void
    {
        $hr = $this->employee(HrRole::HR_TEAM);
        $logId = $this->log($hr, now()->toDateTimeString());
        $this->actingAs($hr);

        $this->get('/hr/audit-logs')->assertOk();
        $this->get('/hr/audit-logs/statistics')->assertOk()->assertViewIs('hr::audit-logs.statistics');
        $this->get('/hr/audit-logs/' . $logId)->assertOk()->assertViewIs('hr::audit-logs.show');
        $this->get('/hr/audit-logs/model/user/' . $hr->id)->assertOk()->assertSee('Audit logs: User #' . $hr->id);
        $this->get('/hr/audit-logs/user/' . $hr->id)->assertOk();
        $this->get('/hr/audit-logs/export')->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }

    public function test_statistics_and_export_are_not_taken_for_a_log_id(): void
    {
        foreach (['statistics' => 'hr.audit-logs.statistics', 'export' => 'hr.audit-logs.export', 'dashboard' => 'hr.audit-logs.dashboard'] as $path => $name) {
            $route = Route::getRoutes()->match(\Illuminate\Http\Request::create('/hr/audit-logs/' . $path));
            $this->assertSame($name, $route->getName());
        }
    }

    public function test_unknown_or_class_name_model_types_return_404(): void
    {
        $this->actingAs($this->employee(HrRole::HR_TEAM));

        // Class names (URL-encoded backslashes) are not aliases either.
        foreach (['nope', 'App%5CModels%5CUser', 'Illuminate%5CSupport%5CFacades%5CArtisan', 'Employee'] as $type) {
            $this->get('/hr/audit-logs/model/' . $type . '/1')->assertNotFound();
        }
    }

    public function test_logs_cannot_be_deleted_from_the_web(): void
    {
        $hr = $this->employee(HrRole::HR_TEAM);
        $old = $this->log($hr, now()->subYears(3)->toDateTimeString());
        $this->actingAs($hr);

        foreach ($this->auditRoutes() as $route) {
            $this->assertSame(['GET', 'HEAD'], $route->methods(), $route->uri() . ' must be read-only');
        }
        $this->post('/hr/audit-logs/cleanup')->assertNotFound(); // the old web cleanup route is gone
        $this->delete('/hr/audit-logs/' . $old)->assertStatus(405);
        $this->assertTrue(DB::table('audit_logs')->where('id', $old)->exists());
    }

    public function test_prune_command_keeps_the_retention_period(): void
    {
        $hr = $this->employee(HrRole::HR_TEAM);
        $old = $this->log($hr, now()->subDays(400)->toDateTimeString());
        $recent = $this->log($hr, now()->subDays(100)->toDateTimeString());

        $this->assertSame(1, Artisan::call('audit:prune', ['--days' => 30, '--force' => true]));
        $this->assertTrue(DB::table('audit_logs')->where('id', $recent)->exists(), 'below the retention period is refused');

        $this->assertSame(0, Artisan::call('audit:prune', ['--dry-run' => true]));
        $this->assertTrue(DB::table('audit_logs')->where('id', $old)->exists(), 'dry run deletes nothing');

        $this->assertSame(0, Artisan::call('audit:prune', ['--force' => true]));
        $this->assertFalse(DB::table('audit_logs')->where('id', $old)->exists());
        $this->assertTrue(DB::table('audit_logs')->where('id', $recent)->exists());
    }
}
