<?php

namespace Modules\Litigation\Tests\Feature;

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * li_cases_ids carries unique(case_id, id_tkt, type): a second link of the same ticket to the same case fails in the
 * database, and syncing it again from the case page redirects back with an error instead of a 500.
 *
 * Needs the 2026_10_25_120000_add_unique_link_to_li_cases_ids_table migration on the test database.
 * Runs inside a rolled-back transaction (every table written here is InnoDB). Never add RefreshDatabase here.
 */

class CaseLinkUniqueTest extends TestCase
{
    private User $user;

    private int $caseId;

    protected function setUp(): void
    {
        parent::setUp();
        DB::beginTransaction();
        config(['access_control.enabled' => false]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->user = $this->makeUser();
        $this->user->givePermissionTo(Permission::findOrCreate('litigation-cases-sync', 'web'));
        $this->actingAs($this->user);

        $this->caseId = (int) DB::table('li_cases')->insertGetId([
            'aiptref' => 'LI-' . uniqid(), 'title' => 'Case ' . uniqid(), 'department' => 1,
            'attorney_id' => $this->user->id, 'created_at' => now(), 'updated_at' => now(),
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

    public function test_duplicate_link_is_rejected_by_the_database(): void
    {
        $link = ['case_id' => $this->caseId, 'id_tkt' => 987654, 'type' => 2, 'added_by' => $this->user->id, 'created_at' => now()];
        DB::table('li_cases_ids')->insert($link);

        try {
            DB::table('li_cases_ids')->insert($link);
            $this->fail('A duplicate li_cases_ids link was inserted');
        } catch (QueryException $e) {
            $this->assertSame(1062, (int) $e->errorInfo[1]);
        }

        $this->assertSame(1, DB::table('li_cases_ids')->where('case_id', $this->caseId)->count());
    }

    public function test_syncing_the_same_ticket_twice_redirects_back_with_an_error(): void
    {
        $url = route('litigation.cases.sync', ['id' => $this->caseId]);
        $edit = route('litigation.cases.edit', ['id' => $this->caseId]);

        $ticketId = $this->ticketInEveryTable();

        $this->from($edit)->post($url, ['link' => $ticketId, 'type' => 2])
            ->assertRedirect($edit)
            ->assertSessionHas('success');

        $this->from($edit)->post($url, ['link' => $ticketId, 'type' => 2])
            ->assertRedirect($edit)
            ->assertSessionHas('error');

        $this->assertSame(1, DB::table('li_cases_ids')->where('case_id', $this->caseId)->count());
    }

    public function test_same_ticket_with_another_type_is_still_allowed(): void
    {
        $url = route('litigation.cases.sync', ['id' => $this->caseId]);

        $ticketId = $this->ticketInEveryTable();

        $this->post($url, ['link' => $ticketId, 'type' => 2])->assertSessionHas('success');
        $this->post($url, ['link' => $ticketId, 'type' => 4])->assertSessionHas('success');

        $this->assertSame(2, DB::table('li_cases_ids')->where('case_id', $this->caseId)->count());
    }

    public function test_syncing_a_ticket_that_does_not_exist_is_refused(): void
    {
        $url = route('litigation.cases.sync', ['id' => $this->caseId]);
        $missingId = (int) DB::table('trade_mark_tickets')->max('id') + 1000;

        $this->post($url, ['link' => $missingId, 'type' => 2])->assertSessionHas('error');

        $this->assertSame(0, DB::table('li_cases_ids')->where('case_id', $this->caseId)->count());
    }

    /** A trademark ticket and a litigation case that share one unused id, so sync() accepts it for types 2 and 4. */
    private function ticketInEveryTable(): int
    {
        $id = max((int) DB::table('trade_mark_tickets')->max('id'), (int) DB::table('li_cases')->max('id')) + 1000;

        DB::table('trade_mark_tickets')->insert([
            'id' => $id, 'TKT_Type' => 1, 'aiptref' => 'T-LI-' . uniqid(), 'trademark_name' => 'Linked',
            'assigned_to' => null, 'created_at' => now(),
        ]);
        DB::table('li_cases')->insert([
            'id' => $id, 'aiptref' => 'LI-' . uniqid(), 'title' => 'Linked case', 'department' => 1,
            'attorney_id' => $this->user->id, 'created_at' => now(), 'updated_at' => now(),
        ]);

        return $id;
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
