<?php

namespace Modules\Litigation\Tests\Feature;

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * Case delete is a soft delete (CasesController@destroyCase / trashed / restore, CaseTrashService).
 * Deleting moves the case to the trash: the row stays with deleted_at / deleted_by, and its notes, hearings,
 * documents, links, audit history and opponent trademarks are kept. Restore brings the case back.
 * Needs the migration add_soft_delete_to_li_cases_table (deleted_by, audit FK RESTRICT, opponent FK SET NULL).
 * Runs inside a rolled-back transaction (every table written here is InnoDB). Never add RefreshDatabase here.
 */
class CaseSoftDeleteTest extends TestCase
{
    /** rows linked to a case that a delete must keep */
    private const CHILD_TABLES = [
        'li_case_note', 'li_court_hearings', 'li_documents', 'li_cases_ids', 'li_case_audit_logs', 'li_opponent_trademarks',
    ];

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        DB::beginTransaction();
        config(['access_control.enabled' => false]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->user = $this->makeUser();
        foreach (['litigation-cases-list', 'litigation-cases-edit', 'litigation-cases-delete'] as $permission) {
            $this->user->givePermissionTo(Permission::findOrCreate($permission, 'web'));
        }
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

    public function test_delete_moves_the_case_to_the_trash_and_keeps_everything_linked_to_it(): void
    {
        $caseId = $this->makeCase();
        $this->addLinkedRows($caseId);
        $before = $this->linkedCounts($caseId);

        $this->delete('/litigation/cases/' . $caseId)
            ->assertRedirect(route('litigation.cases.index'))
            ->assertSessionHas('success', 'Case moved to trash.');

        $case = DB::table('li_cases')->where('id', $caseId)->first();
        $this->assertNotNull($case, 'the case row must stay in li_cases');
        $this->assertNotNull($case->deleted_at);
        $this->assertSame($this->user->id, (int) $case->deleted_by);

        // nothing linked to the case is deleted; the audit log gets one "deleted" entry
        $expected = $before;
        $expected['li_case_audit_logs']++;
        $this->assertSame($expected, $this->linkedCounts($caseId));
        $this->assertSame(1, $this->auditCount($caseId, 'deleted'));
    }

    public function test_the_edit_page_renders_for_an_open_case(): void
    {
        $caseId = $this->makeCase();

        $this->get('/litigation/cases/edit/' . $caseId)->assertOk();
    }

    public function test_a_trashed_case_is_hidden_from_the_case_pages_and_shown_in_the_trash(): void
    {
        $caseId = $this->makeCase();
        $aiptref = $this->aiptref($caseId);

        $this->delete('/litigation/cases/' . $caseId);

        $this->get('/litigation/cases/index')->assertOk()->assertDontSee($aiptref);
        $this->get('/litigation/cases/edit/' . $caseId)->assertNotFound();
        $this->get('/litigation/cases/trashed')->assertOk()->assertSee($aiptref)->assertSee($this->user->name);
    }

    public function test_restore_brings_the_case_back_with_its_history(): void
    {
        $caseId = $this->makeCase();
        $this->addLinkedRows($caseId);
        $before = $this->linkedCounts($caseId);

        $this->delete('/litigation/cases/' . $caseId);
        $this->post('/litigation/cases/restore/' . $caseId)
            ->assertRedirect(route('litigation.cases.trashed'))
            ->assertSessionHas('success', 'Case restored.');

        $case = DB::table('li_cases')->where('id', $caseId)->first();
        $this->assertNull($case->deleted_at);
        $this->assertNull($case->deleted_by);

        // same rows as before, plus the "deleted" and "restored" audit entries
        $expected = $before;
        $expected['li_case_audit_logs'] += 2;
        $this->assertSame($expected, $this->linkedCounts($caseId));
        $this->assertSame(1, $this->auditCount($caseId, 'restored'));

        $this->get('/litigation/cases/index')->assertOk()->assertSee($this->aiptref($caseId));
    }

    public function test_restore_needs_the_delete_permission(): void
    {
        $caseId = $this->makeCase();
        $this->delete('/litigation/cases/' . $caseId);

        $viewer = $this->makeUser();
        $viewer->givePermissionTo(Permission::findOrCreate('litigation-cases-list', 'web'));

        $this->actingAs($viewer)->post('/litigation/cases/restore/' . $caseId)->assertForbidden();
        $this->assertNotNull(DB::table('li_cases')->where('id', $caseId)->value('deleted_at'));
    }

    public function test_deleting_a_case_that_is_already_in_the_trash_fails(): void
    {
        $caseId = $this->makeCase();
        $this->delete('/litigation/cases/' . $caseId);

        $this->from('/litigation/cases/index')->delete('/litigation/cases/' . $caseId)
            ->assertRedirect('/litigation/cases/index')
            ->assertSessionHas('error', 'Failed to delete case.');
        $this->assertSame(1, $this->auditCount($caseId, 'deleted'));
    }

    public function test_the_database_keeps_the_history_and_the_opponent_trademarks_on_a_hard_delete(): void
    {
        // audit logs: ON DELETE RESTRICT, so a case with history cannot be removed from the table
        $withHistory = $this->makeCase();
        $this->addAuditLog($withHistory);
        try {
            DB::table('li_cases')->where('id', $withHistory)->delete();
            $this->fail('a case with audit logs must not be hard-deleted');
        } catch (QueryException $e) {
            $this->assertNotNull(DB::table('li_cases')->where('id', $withHistory)->first());
        }

        // opponent trademarks: ON DELETE SET NULL, so the trademark stays without a case
        $withOpponent = $this->makeCase();
        $opponentId = $this->addOpponent($withOpponent);
        DB::table('li_cases')->where('id', $withOpponent)->delete();

        $opponent = DB::table('li_opponent_trademarks')->where('id', $opponentId)->first();
        $this->assertNotNull($opponent);
        $this->assertNull($opponent->case_id);
    }

    // ---- helpers ----

    private function makeUser(): User
    {
        $key = str_replace('.', '', uniqid('', true));

        return User::find(DB::table('users')->insertGetId([
            'name' => 'Litigation Tester ' . $key, 'username' => 'li_' . $key, 'gender' => 'male',
            'email' => 'li_' . $key . '@example.test', 'password' => bcrypt('secret'),
            'role_id' => 13, 'department_id' => 8, 'status' => 1, 'login_status' => 0,
            'created_at' => now(), 'updated_at' => now(),
        ]));
    }

    private function makeCase(): int
    {
        return (int) DB::table('li_cases')->insertGetId([
            'aiptref' => 'LI-' . uniqid(), 'title' => 'Case ' . uniqid(), 'department' => 2, 'status' => 'Open',
            'added_by' => $this->user->id, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function aiptref(int $caseId): string
    {
        return DB::table('li_cases')->where('id', $caseId)->value('aiptref');
    }

    /** one row in every table linked to the case */
    private function addLinkedRows(int $caseId): void
    {
        $common = ['case_id' => $caseId, 'added_by' => $this->user->id, 'created_at' => now()];

        DB::table('li_case_note')->insert($common + ['note' => 'Note']);
        DB::table('li_court_hearings')->insert($common + ['hearing_date' => now()->addWeek(), 'court_name' => 'Court']);
        DB::table('li_documents')->insert($common + ['document_name' => 'Doc', 'document_type' => 'pdf', 'file_path' => 'doc.pdf']);
        DB::table('li_cases_ids')->insert($common + ['type' => 2]);
        $this->addAuditLog($caseId);
        $this->addOpponent($caseId);
    }

    private function addAuditLog(int $caseId): void
    {
        DB::table('li_case_audit_logs')->insert([
            'case_id' => $caseId, 'user_id' => $this->user->id, 'action' => 'created',
            'description' => 'Case was created', 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function addOpponent(int $caseId): int
    {
        return (int) DB::table('li_opponent_trademarks')->insertGetId([
            'opponent_name' => 'Opponent ' . uniqid(), 'case_id' => $caseId, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function linkedCounts(int $caseId): array
    {
        $counts = [];
        foreach (self::CHILD_TABLES as $table) {
            $counts[$table] = DB::table($table)->where('case_id', $caseId)->count();
        }

        return $counts;
    }

    private function auditCount(int $caseId, string $action): int
    {
        return DB::table('li_case_audit_logs')->where('case_id', $caseId)->where('action', $action)->count();
    }
}
