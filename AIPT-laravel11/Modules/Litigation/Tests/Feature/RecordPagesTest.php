<?php

namespace Modules\Litigation\Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * SQL injection fix: the record pages of clients, associates, procedures and statuses read the record with raw SQL
 * where the id is a bound parameter (?), a non-numeric or missing id is a 404, and show / edit / update still work.
 * Runs inside a rolled-back transaction. li_associates is MyISAM (no rollback): the test only reads an existing
 * associate and restores it after the update. Never add RefreshDatabase here.
 */
class RecordPagesTest extends TestCase
{
    private const PERMISSIONS = [
        'litigation-clients-view', 'litigation-clients-edit',
        'litigation-associates-view', 'litigation-associates-edit',
        'litigation-procedures-edit', 'litigation-methods-edit',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        DB::beginTransaction();
        config(['access_control.enabled' => false]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->actingAs($this->userWithPermissions());
    }

    protected function tearDown(): void
    {
        while (DB::transactionLevel() > 0) {
            DB::rollBack();
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        parent::tearDown();
    }

    public function test_non_numeric_ids_give_404(): void
    {
        $statuses = [];
        foreach ([
            ['GET', '/litigation/clients/show/abc'],
            ['GET', '/litigation/clients/edit/abc'],
            ['PUT', '/litigation/clients/update/abc'],
            ['GET', '/litigation/clients/edit/1%20UNION%20SELECT%201'],
            ['GET', '/litigation/associates/show/abc'],
            ['GET', '/litigation/associates/edit/abc'],
            ['PUT', '/litigation/associates/update/abc'],
            ['GET', '/litigation/procedures/edit/abc'],
            ['GET', '/litigation/methodes/edit/abc'],
        ] as [$method, $url]) {
            $statuses["$method $url"] = $this->call($method, $url)->getStatusCode();
        }

        $this->assertSame(array_fill_keys(array_keys($statuses), 404), $statuses);
    }

    public function test_missing_records_give_404(): void
    {
        $statuses = [];
        foreach (['clients/show', 'clients/edit', 'associates/show', 'associates/edit', 'procedures/edit', 'methodes/edit'] as $page) {
            $statuses[$page] = $this->get("/litigation/$page/999999999")->getStatusCode();
        }

        $this->assertSame(array_fill_keys(array_keys($statuses), 404), $statuses);
    }

    public function test_the_id_is_sent_as_a_bound_parameter(): void
    {
        // The id must reach the database as a binding (`?`), never inside the SQL text.
        $evil = '1 UNION SELECT 1';
        $queries = [];
        DB::listen(function ($query) use (&$queries) {
            if (preg_match('/\b(li_clients|li_associates|li_procedures|li_methodes)\b/', $query->sql)) {
                $queries[] = $query;
            }
        });

        foreach (['clients/show', 'clients/edit', 'associates/show', 'associates/edit', 'procedures/edit', 'methodes/edit'] as $page) {
            $this->get("/litigation/$page/" . rawurlencode($evil))->assertNotFound();
        }
        $this->put('/litigation/clients/update/' . rawurlencode($evil))->assertNotFound();
        $this->put('/litigation/associates/update/' . rawurlencode($evil))->assertNotFound();

        $this->assertCount(8, $queries, 'one lookup per action');
        foreach ($queries as $query) {
            $this->assertStringNotContainsString('UNION', $query->sql);
            $this->assertStringContainsString('.id = ?', $query->sql);
            $this->assertSame([$evil], $query->bindings);
        }
    }

    public function test_client_pages_still_work(): void
    {
        $countryId = DB::table('li_countries')->insertGetId(['name' => 'Testland', 'code' => 'TL']);
        $typeId = DB::table('li_client_types')->insertGetId(['type_client_name' => 'Type ' . uniqid()]);
        $name = 'Client ' . uniqid();
        $id = DB::table('li_clients')->insertGetId([
            'client_name' => $name, 'email' => 'client@test.test', 'country_id' => $countryId,
            'type_clients_id' => $typeId, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->get("/litigation/clients/show/$id")->assertOk()->assertSee($name);
        $this->get("/litigation/clients/edit/$id")->assertOk()->assertSee($name);
        $this->put("/litigation/clients/update/$id", [
            'name' => "$name v2", 'country' => $countryId, 'type_client' => $typeId, 'email' => 'client2@test.test',
        ])->assertRedirect(route('litigation.clients.index'));
        $this->assertDatabaseHas('li_clients', ['id' => $id, 'client_name' => "$name v2"]);
    }

    public function test_procedure_and_status_pages_still_work(): void
    {
        $procedure = 'Procedure ' . uniqid();
        $procedureId = DB::table('li_procedures')->insertGetId(['procedure_name' => $procedure, 'created_at' => now(), 'updated_at' => now()]);
        $this->get("/litigation/procedures/edit/$procedureId")->assertOk()->assertSee($procedure);
        $this->put("/litigation/procedures/update/$procedureId", ['name' => "$procedure v2"])
            ->assertRedirect(route('litigation.procedures.index'));
        $this->assertDatabaseHas('li_procedures', ['id' => $procedureId, 'procedure_name' => "$procedure v2"]);

        $status = 'Status ' . uniqid();
        $statusId = DB::table('li_methodes')->insertGetId(['_methode_name' => $status, 'color' => '#123456', 'created_at' => now(), 'updated_at' => now()]);
        $this->get("/litigation/methodes/edit/$statusId")->assertOk()->assertSee($status);
        $this->put("/litigation/methodes/update/$statusId", ['name' => "$status v2", 'color' => '#654321'])
            ->assertRedirect(route('litigation.methodes.index'));
        $this->assertDatabaseHas('li_methodes', ['id' => $statusId, '_methode_name' => "$status v2"]);
    }

    public function test_associate_pages_still_work(): void
    {
        $associate = DB::table('li_associates')->whereNull('deleted_at')->first();
        if (! $associate) {
            $this->markTestSkipped('No associate in the database.');
        }

        $this->get("/litigation/associates/show/{$associate->id}")->assertOk()->assertSee($associate->associate_name);
        $this->get("/litigation/associates/edit/{$associate->id}")->assertOk()->assertSee($associate->associate_name);

        // a Litigation country that is not in pt_countries (the update validated against pt_countries before)
        $countryId = DB::table('li_countries')->insertGetId(['name' => 'Litiland', 'code' => 'LL']);
        $this->assertDatabaseMissing('pt_countries', ['id' => $countryId]);

        try {
            // same name: the unique rule ignores the associate itself
            $this->put("/litigation/associates/update/{$associate->id}", [
                'name' => $associate->associate_name, 'country' => $countryId,
            ])->assertSessionHasNoErrors()->assertRedirect(route('litigation.associates.index'));
            $this->assertSame($countryId, (int) DB::table('li_associates')->where('id', $associate->id)->value('country_id'));

            $this->put("/litigation/associates/update/{$associate->id}", [
                'name' => 'Associate ' . uniqid(), 'country' => $countryId,
            ])->assertRedirect(route('litigation.associates.index'));
            $this->assertNotSame($associate->associate_name, DB::table('li_associates')->where('id', $associate->id)->value('associate_name'));
        } finally {
            // li_associates is MyISAM: put the row back by hand
            DB::table('li_associates')->where('id', $associate->id)->update([
                'associate_name' => $associate->associate_name, 'country_id' => $associate->country_id, 'added_by' => $associate->added_by,
            ]);
        }
    }

    private function userWithPermissions(): User
    {
        $key = str_replace('.', '', uniqid('', true));
        $user = User::find(DB::table('users')->insertGetId([
            'name' => 'Litigation Tester', 'username' => 'li_' . $key, 'gender' => 'male',
            'email' => 'li_' . $key . '@example.test', 'password' => bcrypt('secret'),
            'role_id' => 13, 'department_id' => 8, 'status' => 1, 'login_status' => 0,
            'created_at' => now(), 'updated_at' => now(),
        ]));
        foreach (self::PERMISSIONS as $permission) {
            $user->givePermissionTo(Permission::findOrCreate($permission, 'web'));
        }

        return $user;
    }
}
