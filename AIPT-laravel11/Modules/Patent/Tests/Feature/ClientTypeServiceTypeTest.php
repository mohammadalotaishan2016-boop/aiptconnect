<?php

namespace Modules\Patent\Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Client types + service types pages after moving their queries into services.
 * Everything runs inside a transaction that is rolled back.
 */
class ClientTypeServiceTypeTest extends TestCase
{
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['pt_client_types', 'pt_service_types', 'users'] as $table) {
            if (! Schema::hasTable($table)) {
                $this->markTestSkipped("{$table} missing — the testing DB needs the Patent schema.");
            }
        }

        DB::beginTransaction();
        // RestrictAccess (IP allow-list) is not part of what these tests check.
        config(['access_control.enabled' => false]);
        $this->user = User::find(DB::table('users')->insertGetId([
            'name' => 'Types Tester', 'username' => 'types_' . uniqid(), 'gender' => 'male',
            'email' => 'types_' . uniqid() . '@example.test', 'password' => bcrypt('secret'),
            'status' => 1, 'login_status' => 0, 'created_at' => now(), 'updated_at' => now(),
        ]));
        $this->actingAs($this->user)->withSession(['patent_locale' => 'en']);
    }

    protected function tearDown(): void
    {
        while (DB::transactionLevel() > 0) {
            DB::rollBack();
        }
        parent::tearDown();
    }

    public function test_client_types_crud(): void
    {
        $this->post(route('patent.client-types.store'), ['type_client_name' => 'Startup'])
            ->assertOk()->assertJson(['message' => 'Saved successfully']);
        $this->assertDatabaseHas('pt_client_types', ['type_client_name' => 'Startup', 'added_by' => $this->user->id]);

        $id = DB::table('pt_client_types')->where('type_client_name', 'Startup')->value('id');

        $this->get(route('patent.client-types.index'))->assertOk()
            ->assertViewHas('types', fn ($types) => $types->contains('type_client_name', 'Startup'));

        $this->put(route('patent.client-types.update', $id), ['type_client_name' => 'Scale-up'])
            ->assertOk()->assertJson(['message' => 'Updated successfully']);
        $this->assertDatabaseHas('pt_client_types', ['id' => $id, 'type_client_name' => 'Scale-up']);

        $this->delete(route('patent.client-types.destroy', $id))
            ->assertOk()->assertJson(['message' => 'Type deleted successfully']);
        $this->assertDatabaseMissing('pt_client_types', ['id' => $id]);
    }

    public function test_service_types_crud(): void
    {
        $this->post(route('patent.service_types.store'), [
            'service_name' => 'Opposition', 'description' => 'Test', 'table_type' => 'pt_patent_tkts',
        ])->assertOk()->assertJson(['status' => 'success']);

        $id = DB::table('pt_service_types')->where('service_name', 'Opposition')->value('id');
        $this->assertNotNull($id);

        $this->get(route('patent.service_types.index'))->assertOk()
            ->assertViewHas('tableTypes', fn ($types) => $types->contains('pt_patent_tkts'));

        $this->getJson(route('patent.service_types.data', ['table_type' => 'pt_patent_tkts']))->assertOk()
            ->assertJsonFragment(['service_name' => 'Opposition', 'added_by_name' => 'Types Tester']);

        $this->getJson(route('patent.service_types.edit', $id))->assertOk()
            ->assertJson(['service_name' => 'Opposition']);

        $this->put(route('patent.service_types.update', $id), [
            'service_name' => 'Opposition 2', 'description' => null, 'table_type' => 'pt_design_tkts',
        ])->assertOk()->assertJson(['status' => 'updated']);
        $this->assertDatabaseHas('pt_service_types', ['id' => $id, 'service_name' => 'Opposition 2', 'table_type' => 'pt_design_tkts']);

        $this->delete(route('patent.service_types.destroy', $id))
            ->assertOk()->assertJson(['status' => 'deleted']);
        $this->assertDatabaseMissing('pt_service_types', ['id' => $id]);
    }
}
