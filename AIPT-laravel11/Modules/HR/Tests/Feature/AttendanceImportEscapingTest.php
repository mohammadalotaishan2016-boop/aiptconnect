<?php

namespace Modules\HR\Tests\Feature;

use App\Http\Middleware\VerifyCsrfToken;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Modules\HR\Entities\Leave;
use Modules\HR\Support\HrRole;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class AttendanceImportEscapingTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        config(['access_control.enabled' => false]);
        $this->withoutMiddleware(VerifyCsrfToken::class);
    }

    public function test_import_error_details_escape_spreadsheet_values(): void
    {
        $user = User::create([
            'name' => 'Import HR',
            'email' => uniqid('import') . '@example.test',
            'username' => uniqid('import_'),
            'gender' => 'male',
            'password' => Hash::make('secret123'),
            'status' => 1,
            'login_status' => 0,
        ]);
        $departmentId = DB::table('hr_departments')->insertGetId([
            'name' => 'Import Dept', 'code' => 'IMP-' . uniqid(), 'created_at' => now(), 'updated_at' => now(),
        ]);
        $positionId = DB::table('hr_positions')->insertGetId([
            'title' => 'Importer', 'code' => 'IMP-' . uniqid(), 'department_id' => $departmentId, 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('hr_employees')->insert([
            'user_id' => $user->id,
            'employee_id' => 'IMP-' . uniqid(),
            'first_name' => 'Import',
            'last_name' => 'Hr',
            'email' => uniqid('import') . '@example.test',
            'department_id' => $departmentId,
            'position_id' => $positionId,
            'hire_date' => '2024-01-01',
            'gender' => 'male',
            'base_salary' => 1000,
            'hr_role' => HrRole::HR_TEAM,
            'employment_status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $cell = '<script>alert(1)</script>';
        $directory = storage_path('framework/testing');
        if (! is_dir($directory)) {
            mkdir($directory, 0777, true);
        }
        $xlsx = $directory . '/attendance-escape.xlsx';
        $sheet = new Spreadsheet();
        $sheet->getActiveSheet()->fromArray([
            ['Emp No.', 'Date'],
            [$cell, '2024-01-15'],
        ]);
        (new Xlsx($sheet))->save($xlsx);
        $file = new UploadedFile(
            $xlsx,
            'attendance.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );

        $this->actingAs($user)
            ->from(route('hr.attendances.import'))
            ->post(route('hr.attendances.import.process'), [
                'attendance_file' => $file,
                'import_mode' => 'skip',
                'validate_only' => 1,
            ])
            ->assertRedirect(route('hr.attendances.import'));

        $this->get(route('hr.attendances.import'))
            ->assertOk()
            ->assertDontSee($cell, false)
            ->assertSee($cell);
    }

    public function test_leave_status_badge_escapes_the_status_text(): void
    {
        $leave = new Leave();
        $leave->status = '<img src=x onerror=alert(1)>';

        $html = $leave->status_badge;

        $this->assertStringNotContainsString('<img', $html);
        $this->assertStringContainsString('&lt;img', $html);
        $this->assertStringContainsString('class="badge bg-secondary"', $html);
    }
}
