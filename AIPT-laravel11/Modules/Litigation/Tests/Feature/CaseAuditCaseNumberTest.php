<?php

namespace Modules\Litigation\Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Modules\Litigation\Entities\LiCaseAuditLog;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * Case update audit log: the "Case Number" entry (CaseAuditService::logCaseUpdated, CasesController@update).
 * The audit used the key 'Case_Number' while the li_cases row has 'case_number', so every save logged
 * "Case Number changed from (empty) to X".
 * Runs inside a rolled-back transaction (every table written here is InnoDB). Never add RefreshDatabase here.
 */
class CaseAuditCaseNumberTest extends TestCase
{
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        DB::beginTransaction();
        config(['access_control.enabled' => false]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->user = $this->makeUser();
        $this->user->givePermissionTo(Permission::findOrCreate('litigation-cases-edit', 'web'));
        $this->actingAs($this->user);
    }

    protected function tearDown(): void
    {
        while (DB::transactionLevel() > 0) {
            DB::rollBack();
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        parent::tearDown();
    }

    public function test_saving_without_changes_does_not_log_case_number(): void
    {
        $caseId = $this->makeCase('CN-1');

        $this->put('/litigation/cases/update/' . $caseId, $this->formFields($caseId))
            ->assertRedirect(route('litigation.cases.index'));

        foreach ($this->updateLogs($caseId) as $log) {
            $this->assertArrayNotHasKey('case_number', $log->changes ?? []);
            $this->assertArrayNotHasKey('Case_Number', $log->changes ?? []);
        }
    }

    public function test_changing_case_number_logs_the_old_and_new_value(): void
    {
        $caseId = $this->makeCase('CN-1');

        $this->put('/litigation/cases/update/' . $caseId, $this->formFields($caseId, ['Case_Number' => 'CN-2']))
            ->assertRedirect(route('litigation.cases.index'));

        $this->assertSame('CN-2', DB::table('li_cases')->where('id', $caseId)->value('case_number'));

        $logs = $this->updateLogs($caseId);
        $this->assertCount(1, $logs);
        $this->assertSame(
            ['old' => 'CN-1', 'new' => 'CN-2', 'label' => 'Case Number'],
            $logs->first()->changes['case_number'] ?? null
        );
        $this->assertArrayNotHasKey('Case_Number', $logs->first()->changes);
    }

    // ---- helpers ----

    /** the fields the edit form posts, filled with the case's current values */
    private function formFields(int $caseId, array $extra = []): array
    {
        $case = DB::table('li_cases')->where('id', $caseId)->first();

        return array_merge([
            'aiptref' => $case->aiptref, 'type' => $case->department, 'Case_Number' => $case->case_number,
            'Title' => $case->title,
            // the form's date input always posts a date (Y-m-d)
            'next_procedure_date' => substr($case->next_procedure_date, 0, 10),
        ], $extra);
    }

    private function updateLogs(int $caseId)
    {
        return LiCaseAuditLog::where('case_id', $caseId)->where('action', 'updated')->get();
    }

    private function makeUser(): User
    {
        $key = str_replace('.', '', uniqid('', true));

        return User::find(DB::table('users')->insertGetId([
            'name' => 'Litigation Tester', 'username' => 'li_' . $key, 'gender' => 'male',
            'email' => 'li_' . $key . '@example.test', 'password' => bcrypt('secret'),
            'role_id' => 13, 'department_id' => 8, 'status' => 1, 'login_status' => 0,
            'created_at' => now(), 'updated_at' => now(),
        ]));
    }

    private function makeCase(string $caseNumber): int
    {
        return (int) DB::table('li_cases')->insertGetId([
            'aiptref' => 'LI-' . uniqid(), 'title' => 'Case ' . uniqid(), 'department' => 2, 'status' => 'Open',
            'case_number' => $caseNumber, 'next_procedure_date' => '2026-11-01 00:00:00',
            'added_by' => $this->user->id, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }
}
