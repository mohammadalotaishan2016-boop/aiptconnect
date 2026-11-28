<?php

namespace Modules\Litigation\Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * "Link Related Case" on the case edit page: a link of every department opens its page
 * (CasesController::result). Before, type 1 had a trailing space in its route name and types 3 and 4 hit abort(500).
 * An unknown type is a 404, and sync() only saves a numeric ticket id with a type from 1 to 4.
 *
 * Runs inside a rolled-back transaction (li_cases, li_cases_ids and users are InnoDB). Never add RefreshDatabase here.
 */
class LinkedTicketsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        DB::beginTransaction();
        config(['access_control.enabled' => false]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $user = $this->makeUser();
        foreach (['litigation-cases-result', 'litigation-cases-sync'] as $permission) {
            $user->givePermissionTo(Permission::findOrCreate($permission, 'web'));
        }
        $this->actingAs($user);
    }

    protected function tearDown(): void
    {
        while (DB::transactionLevel() > 0) {
            DB::rollBack();
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        parent::tearDown();
    }

    public function test_every_department_opens_its_page(): void
    {
        $expected = [
            1 => route('patent.applications.edit', ['id' => 15]),   // Patent (was a 500: trailing space)
            2 => route('trademarkstkts.show', ['id' => 15]),        // Trademark
            3 => route('tmw.drafts.show', ['id' => 15]),            // Trademark W (TeamWatch drafts)
            4 => route('litigation.cases.edit', ['id' => 15]),      // Litigation
        ];

        foreach ($expected as $type => $url) {
            $this->get("/litigation/cases/result/15/$type")->assertRedirect($url);
        }
    }

    public function test_an_unknown_type_is_a_404(): void
    {
        foreach (['0', '5', '9', 'abc'] as $type) {
            $this->get("/litigation/cases/result/15/$type")->assertNotFound();
        }
    }

    public function test_sync_saves_a_valid_link(): void
    {
        $caseId = $this->makeCase();
        DB::table('tmw_drafts')->insert([
            'id' => 42, 'class' => 1, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->from("/litigation/cases/edit/$caseId")
            ->post("/litigation/cases/sync/$caseId", ['link' => '42', 'type' => '3'])
            ->assertRedirect("/litigation/cases/edit/$caseId")
            ->assertSessionHas('success');

        $this->assertDatabaseHas('li_cases_ids', ['case_id' => $caseId, 'id_tkt' => 42, 'type' => 3]);
    }

    public function test_sync_rejects_a_wrong_type_or_ticket_id(): void
    {
        $caseId = $this->makeCase();

        foreach ([
            'type' => ['link' => '42', 'type' => '9'],
            'link' => ['link' => 'abc', 'type' => '1'],
        ] as $field => $form) {
            $this->from("/litigation/cases/edit/$caseId")
                ->post("/litigation/cases/sync/$caseId", $form)
                ->assertSessionHasErrors([$field]);
        }

        $this->assertDatabaseMissing('li_cases_ids', ['case_id' => $caseId]);
    }

    private function makeCase(): int
    {
        return (int) DB::table('li_cases')->insertGetId([
            'aiptref' => 'LI-' . uniqid(), 'title' => 'Case ' . uniqid(), 'department' => 1,
            'next_procedure_date' => '2020-02-01 09:00:00', 'created_at' => now(), 'updated_at' => now(),
        ]);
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
}
