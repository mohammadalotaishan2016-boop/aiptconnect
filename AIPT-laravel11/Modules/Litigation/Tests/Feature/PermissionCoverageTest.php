<?php

namespace Modules\Litigation\Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * Litigation actions that were open to every logged-in user need their permission.
 * Runs inside a rolled-back transaction. Never add RefreshDatabase here.
 * Bodies are empty on purpose: li_requests / li_request_messages / li_request_links are MyISAM (no rollback),
 * so without the fix validation stops those requests before they write anything.
 */
class PermissionCoverageTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        DB::beginTransaction();
        config(['access_control.enabled' => false]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    protected function tearDown(): void
    {
        while (DB::transactionLevel() > 0) {
            DB::rollBack();
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        parent::tearDown();
    }

    public function test_actions_need_their_permission(): void
    {
        $this->actingAs($this->user());

        $statuses = [];
        foreach ([
            ['DELETE', '/litigation/cases/1'],
            ['POST', '/litigation/cases/create-trademark'],
            ['POST', '/litigation/cases/sync-opponent-trademark/1/1'],
            ['POST', '/litigation/requests/show/1/messages'],
            ['POST', '/litigation/requests/show/1/link'],
            ['POST', '/litigation/reports/procedure_done/1'],
            ['GET', '/litigation/reports/statistics'],
            ['POST', '/litigation/opponent-trademarks/1/histories'],
            ['GET', '/litigation/reports/opponent-trademarks/select'],
            ['GET', '/litigation/reports/opponent-trademarks/report'],
            ['POST', '/litigation/requirments/approve/1'],
            ['POST', '/litigation/requirments/disapprove/1'],
        ] as [$method, $url]) {
            $statuses["$method $url"] = $this->call($method, $url)->getStatusCode();
        }

        $this->assertSame(array_fill_keys(array_keys($statuses), 403), $statuses);
    }

    public function test_deleting_a_case_needs_litigation_cases_delete(): void
    {
        $caseId = DB::table('li_cases')->insertGetId([
            'aiptref' => 'PERM-' . uniqid(), 'department' => 4, 'status' => 'Open', 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->actingAs($this->user())->delete("/litigation/cases/{$caseId}")->assertForbidden();
        $this->assertDatabaseHas('li_cases', ['id' => $caseId]);

        $allowed = $this->user();
        $allowed->givePermissionTo(Permission::findOrCreate('litigation-cases-delete', 'web'));
        $this->actingAs($allowed)->delete("/litigation/cases/{$caseId}")->assertRedirect();
        $this->assertNotNull(DB::table('li_cases')->where('id', $caseId)->value('deleted_at')); 

    }

    private function user(): User
    {
        $key = str_replace('.', '', uniqid('', true));

        return User::find(DB::table('users')->insertGetId([
            'name' => 'Litigation Tester', 'username' => 'li_' . $key, 'gender' => 'male',
            'email' => 'li_' . $key . '@example.test', 'password' => bcrypt('secret'),
            'role_id' => 13, 'department_id' => 5, 'status' => 1, 'login_status' => 0,
            'created_at' => now(), 'updated_at' => now(),
        ]));
    }
}
