<?php

namespace Modules\Litigation\Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * Routes that change data no longer accept GET (a link, an <img> on another site or a browser prefetch could trigger
 * them): GET is a 405 and nothing changes. "Mark done" for hearings and procedures works by POST, and the pages that
 * offer it use a form with @csrf instead of a link.
 *
 * Laravel skips the CSRF token check while running tests, so the token itself is checked in the UI.
 * Runs inside a rolled-back transaction (every table written here is InnoDB). Never add RefreshDatabase here.
 */

class StateChangingRoutesTest extends TestCase
{
    private const PERMISSIONS = [
        'litigation-dashboard-view', 'litigation-hearings-done', 'litigation-reports-procedure-done',
        'litigation-notes-edit', 'litigation-documents-edit', 'litigation-deadlines-list',
        'litigation-reports-procedure-report',
    ];

    private User $user;

    private int $procedureId;

    private int $caseId;

    private int $hearingId;

    protected function setUp(): void
    {
        parent::setUp();
        DB::beginTransaction();
        config(['access_control.enabled' => false]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->user = $this->makeUser();
        foreach (self::PERMISSIONS as $permission) {
            $this->user->givePermissionTo(Permission::findOrCreate($permission, 'web'));
        }
        $this->actingAs($this->user);

        // a case of this attorney with a next procedure and an open hearing: the dashboard, the deadlines page and the
        // procedure report all list it
        $this->procedureId = (int) DB::table('li_procedures')->insertGetId([
            'procedure_name' => 'Procedure ' . uniqid(), 'added_by' => $this->user->id, 'created_at' => now(),
        ]);
        $this->caseId = (int) DB::table('li_cases')->insertGetId([
            'aiptref' => 'LI-' . uniqid(), 'title' => 'Case ' . uniqid(), 'department' => 1,
            'attorney_id' => $this->user->id, 'procedure_id' => $this->procedureId,
            'next_procedure_date' => now()->addDays(5)->format('Y-m-d H:i:s'), 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->hearingId = (int) DB::table('li_court_hearings')->insertGetId([
            'case_id' => $this->caseId, 'hearing_date' => now()->addDays(3)->format('Y-m-d'), 'court_name' => 'Court',
            'judge_name' => 'Judge', 'added_by' => $this->user->id, 'created_at' => now(),
        ]);
    }

    protected function tearDown(): void
    {
        while (DB::transactionLevel() > 0) {
            DB::rollBack();
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        parent::tearDown();
    }

    public function test_get_is_rejected_with_405_and_changes_nothing(): void
    {
        $statuses = [];
        foreach ([
            '/litigation/notes/update/1',
            '/litigation/documents/delete/1',
            '/litigation/documents/update/1',
            $this->hearingDoneUrl(),
            $this->procedureDoneUrl(),
        ] as $url) {
            $statuses[$url] = $this->get($url)->getStatusCode();
        }

        $this->assertSame(array_fill_keys(array_keys($statuses), 405), $statuses);
        $this->assertNull(DB::table('li_court_hearings')->where('id', $this->hearingId)->value('completed_at'));
        $this->assertSame($this->procedureId, (int) DB::table('li_cases')->where('id', $this->caseId)->value('procedure_id'));
    }

    public function test_hearing_done_by_post(): void
    {
        $this->from('/litigation')->post($this->hearingDoneUrl())
            ->assertRedirect('/litigation')
            ->assertSessionHas('success');

        $hearing = DB::table('li_court_hearings')->where('id', $this->hearingId)->first();
        $this->assertNotNull($hearing->completed_at);
        $this->assertSame($this->user->id, (int) $hearing->completed_by);
        $this->assertDatabaseHas('li_case_note', ['case_id' => $this->caseId, 'added_by' => $this->user->id]);
    }

    public function test_procedure_done_by_post(): void
    {
        $this->from('/litigation')->post($this->procedureDoneUrl())
            ->assertRedirect('/litigation')
            ->assertSessionHas('success');

        // next_procedure_date is NOT NULL in aipt and strict mode is off, so "null" is stored as the zero date (the
        // dashboard and the reports already skip '0000-00-00 00:00:00')
        $case = DB::table('li_cases')->where('id', $this->caseId)->first();
        $this->assertNull($case->procedure_id);
        $this->assertContains($case->next_procedure_date, [null, '0000-00-00 00:00:00']);
        $this->assertDatabaseHas('li_case_audit_logs', ['case_id' => $this->caseId, 'action' => 'procedure_completed']);
    }

    public function test_pages_offer_mark_done_as_post_forms(): void
    {
        $pages = [
            'dashboard' => ['/litigation', [$this->procedureDoneUrl(), $this->hearingDoneUrl()]],
            'deadlines' => ['/litigation/hearing/deadlines/deadlines-index', [$this->hearingDoneUrl()]],
            'procedure report' => [
                '/litigation/reports/procedure_report?users=' . $this->user->id . '&procedures=' . $this->procedureId,
                [$this->procedureDoneUrl()],
            ],
        ];

        $statuses = $contents = [];
        foreach ($pages as $page => [$pageUrl]) {
            $response = $this->get($pageUrl);
            $statuses[$page] = $response->getStatusCode();
            $contents[$page] = $response->getContent();
        }
        $this->assertSame(array_fill_keys(array_keys($pages), 200), $statuses);

        foreach ($pages as $page => [, $actions]) {
            $html = $contents[$page];

            foreach ($actions as $action) {
                $this->assertMatchesRegularExpression(
                    '/<form action="' . preg_quote(e($action), '/') . '"\s+method="POST"/',
                    $html,
                    "$page: no POST form for $action"
                );
                $this->assertStringNotContainsString('href="' . e($action) . '"', $html, "$page: still a GET link to $action");
            }
        }
    }

    /** Absolute, as route() writes it into the pages. */
    private function hearingDoneUrl(): string
    {
        return route('litigation.hearing.done', ['id' => $this->hearingId, 'case_id' => $this->caseId]);
    }

    private function procedureDoneUrl(): string
    {
        return route('litigation.reports.procedure.done', ['id' => $this->caseId]);
    }

    /** Litigation department (8). */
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
}
