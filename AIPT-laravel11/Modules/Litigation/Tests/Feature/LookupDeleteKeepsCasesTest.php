<?php

namespace Modules\Litigation\Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * Deleting a client, status or user no longer deletes the cases that point at it: li_cases' foreign keys are
 * ON DELETE SET NULL, and the Trash screen refuses to permanently delete a client or status that is still in use.
 *
 * Needs the 2026_10_25_130000_set_null_on_delete_for_li_cases_foreign_keys migration on the test database.
 * Runs inside a rolled-back transaction (every table written here is InnoDB). Never add RefreshDatabase here.
 */

class LookupDeleteKeepsCasesTest extends TestCase
{
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        DB::beginTransaction();
        config(['access_control.enabled' => false]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->user = $this->makeUser();
        foreach (['litigation-clients-delete', 'litigation-methods-delete'] as $permission) {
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

    public function test_force_deleting_a_client_in_use_is_blocked(): void
    {
        $clientId = $this->makeClient(trashed: true);
        $caseId = $this->makeCase(['client_id' => $clientId]);

        $this->delete(route('litigation.clients.force-delete', ['id' => $clientId]))
            ->assertRedirect(route('litigation.clients.trashed'))
            ->assertSessionHas('error', fn ($message) => str_contains($message, '1 case(s)'));

        $this->assertDatabaseHas('li_clients', ['id' => $clientId]);
        $this->assertSame($clientId, (int) DB::table('li_cases')->where('id', $caseId)->value('client_id'));
    }

    public function test_force_deleting_a_status_in_use_is_blocked(): void
    {
        $methodeId = $this->makeMethode(trashed: true);
        $caseId = $this->makeCase(['methode_id' => $methodeId]);

        $this->delete(route('litigation.methodes.force-delete', ['id' => $methodeId]))
            ->assertRedirect(route('litigation.methodes.trashed'))
            ->assertSessionHas('error', fn ($message) => str_contains($message, '1 case(s)'));

        $this->assertDatabaseHas('li_methodes', ['id' => $methodeId]);
        $this->assertSame($methodeId, (int) DB::table('li_cases')->where('id', $caseId)->value('methode_id'));
    }

    public function test_force_deleting_an_unused_client_still_works(): void
    {
        $clientId = $this->makeClient(trashed: true);

        $this->delete(route('litigation.clients.force-delete', ['id' => $clientId]))
            ->assertRedirect(route('litigation.clients.trashed'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('li_clients', ['id' => $clientId]);
    }

    public function test_deleting_a_referenced_row_in_the_database_keeps_the_case(): void
    {
        $clientId = $this->makeClient();
        $methodeId = $this->makeMethode();
        $attorney = $this->makeUser();
        $caseId = $this->makeCase(['client_id' => $clientId, 'methode_id' => $methodeId, 'attorney_id' => $attorney->id]);
        $noteId = (int) DB::table('li_case_note')->insertGetId([
            'case_id' => $caseId, 'note' => 'kept', 'added_by' => $this->user->id, 'created_at' => now(),
        ]);

        DB::table('li_clients')->where('id', $clientId)->delete();
        DB::table('li_methodes')->where('id', $methodeId)->delete();
        DB::table('users')->where('id', $attorney->id)->delete();

        $case = DB::table('li_cases')->where('id', $caseId)->first();
        $this->assertNotNull($case, 'the case was deleted by cascade');
        $this->assertNull($case->client_id);
        $this->assertNull($case->methode_id);
        $this->assertNull($case->attorney_id);
        $this->assertDatabaseHas('li_case_note', ['id' => $noteId]);
    }

    private function makeCase(array $attributes): int
    {
        return (int) DB::table('li_cases')->insertGetId($attributes + [
            'aiptref' => 'LI-' . uniqid(), 'title' => 'Case ' . uniqid(), 'department' => 1,
            'attorney_id' => $this->user->id, 'added_by' => $this->user->id, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function makeClient(bool $trashed = false): int
    {
        return (int) DB::table('li_clients')->insertGetId([
            'client_name' => 'Client ' . uniqid(), 'added_by' => $this->user->id,
            'created_at' => now(), 'deleted_at' => $trashed ? now() : null,
        ]);
    }

    private function makeMethode(bool $trashed = false): int
    {
        return (int) DB::table('li_methodes')->insertGetId([
            '_methode_name' => 'Status ' . uniqid(), 'color' => '#000000', 'added_by' => $this->user->id,
            'created_at' => now(), 'deleted_at' => $trashed ? now() : null,
        ]);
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
