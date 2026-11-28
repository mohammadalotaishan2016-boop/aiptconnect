<?php

namespace Modules\Litigation\Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * Editing a case, client, associate or request keeps who created it and when (added_by / created_at) and sets
 * updated_at. Before, update() wrote the editor into added_by, and today (midnight) into the case's created_at.
 *
 * Runs inside a rolled-back transaction. li_associates and li_requests are MyISAM (no rollback): the rows the test
 * writes there are deleted in a finally block. Never add RefreshDatabase here.
 */
class UpdateKeepsCreatorTest extends TestCase
{
    private const CREATED_AT = '2020-01-15 10:00:00';

    private const PERMISSIONS = [
        'litigation-cases-edit', 'litigation-clients-edit', 'litigation-associates-edit', 'litigation-requests-edit',
    ];

    private int $creatorId;

    private int $countryId;

    protected function setUp(): void
    {
        parent::setUp();
        DB::beginTransaction();
        config(['access_control.enabled' => false]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->countryId = (int) DB::table('li_countries')->value('id');
        if ($this->countryId === 0) {
            $this->countryId = (int) DB::table('li_countries')->insertGetId([
                'name' => 'Testland ' . uniqid(), 'code' => 'T' . substr(uniqid(), -4),
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        if (! DB::table('li_client_types')->exists()) {
            DB::table('li_client_types')->insert([
                'type_client_name' => 'Company ' . uniqid(), 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        $this->creatorId = $this->makeUser('creator')->id;

        $editor = $this->makeUser('editor');
        foreach (self::PERMISSIONS as $permission) {
            $editor->givePermissionTo(Permission::findOrCreate($permission, 'web'));
        }
        $this->actingAs($editor);
    }

    protected function tearDown(): void
    {
        while (DB::transactionLevel() > 0) {
            DB::rollBack();
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        parent::tearDown();
    }

    public function test_case_update_keeps_creator(): void
    {
        $id = DB::table('li_cases')->insertGetId($this->createdBy([
            'aiptref' => 'LI-' . uniqid(), 'title' => 'Case ' . uniqid(), 'department' => 1,
            'next_procedure_date' => '2020-02-01 09:00:00',
        ]));

        // next_procedure_date as the edit form sends it (<input type="date">, Y-m-d)
        $this->put("/litigation/cases/update/$id", [
            'aiptref' => 'LI-EDITED', 'type' => 1, 'Title' => 'Edited case', 'country' => $this->countryId,
            'next_procedure_date' => '2020-02-01',
        ])->assertRedirect(route('litigation.cases.index'));

        $this->assertKeepsCreator('li_cases', $id, ['title' => 'Edited case']);
    }

    public function test_client_update_keeps_creator(): void
    {
        $typeId = (int) DB::table('li_client_types')->value('id');
        $id = DB::table('li_clients')->insertGetId($this->createdBy([
            'client_name' => 'Client ' . uniqid(), 'email' => 'client@test.test',
            'country_id' => $this->countryId, 'type_clients_id' => $typeId,
        ]));

        $this->put("/litigation/clients/update/$id", [
            'name' => 'Edited client', 'country' => $this->countryId, 'type_client' => $typeId, 'email' => 'client@test.test',
        ])->assertRedirect(route('litigation.clients.index'));

        $this->assertKeepsCreator('li_clients', $id, ['client_name' => 'Edited client']);
    }

    public function test_associate_update_keeps_creator(): void
    {
        // li_associates is MyISAM: delete the row by hand
        $name = 'Associate ' . uniqid();
        $id = DB::table('li_associates')->insertGetId($this->createdBy(['associate_name' => $name, 'country_id' => $this->countryId]));

        try {
            $this->put("/litigation/associates/update/$id", ['name' => $name, 'country' => $this->countryId])
                ->assertSessionHasNoErrors()
                ->assertRedirect(route('litigation.associates.index'));

            $this->assertKeepsCreator('li_associates', $id, ['associate_name' => $name]);
        } finally {
            DB::table('li_associates')->where('id', $id)->delete();
        }
    }

    public function test_request_update_keeps_creator(): void
    {
        // li_requests is MyISAM: delete the row by hand
        $id = DB::table('li_requests')->insertGetId($this->createdBy([
            'type' => 'inquiry', 'answred' => 0, 'name' => 'Requester', 'email' => 'req@test.test',
            'phone' => '0100000000', 'subject' => 'Subject', 'message' => 'Message', 'response' => '',
        ]));

        try {
            $this->put("/litigation/requests/update/$id", [
                'type' => 'inquiry', 'name' => 'Edited requester', 'email' => 'req@test.test',
                'phone' => '0100000000', 'subject' => 'Subject',
            ])->assertSessionHasNoErrors()
                ->assertRedirect(route('litigation.requests.show', $id));

            $this->assertKeepsCreator('li_requests', $id, ['name' => 'Edited requester']);
        } finally {
            DB::table('li_requests')->where('id', $id)->delete();
        }
    }

    /** The row was saved, its creator and creation date are the original ones, and updated_at moved on. */
    private function assertKeepsCreator(string $table, int $id, array $edited): void
    {
        $row = DB::table($table)->where('id', $id)->first();

        foreach ($edited as $column => $value) {
            $this->assertSame($value, $row->$column, "$table.$column was not saved");
        }
        $this->assertSame($this->creatorId, (int) $row->added_by, "$table.added_by was overwritten");
        $this->assertSame(self::CREATED_AT, $row->created_at, "$table.created_at was overwritten");
        $this->assertNotSame(self::CREATED_AT, $row->updated_at, "$table.updated_at was not set");
    }

    private function createdBy(array $row): array
    {
        return $row + ['added_by' => $this->creatorId, 'created_at' => self::CREATED_AT, 'updated_at' => self::CREATED_AT];
    }

    private function makeUser(string $label): User
    {
        $key = str_replace('.', '', uniqid('', true));

        return User::find(DB::table('users')->insertGetId([
            'name' => 'Litigation ' . $label, 'username' => 'li_' . $key, 'gender' => 'male',
            'email' => 'li_' . $key . '@example.test', 'password' => bcrypt('secret'),
            'role_id' => 13, 'department_id' => 8, 'status' => 1, 'login_status' => 0,
            'created_at' => now(), 'updated_at' => now(),
        ]));
    }
}
