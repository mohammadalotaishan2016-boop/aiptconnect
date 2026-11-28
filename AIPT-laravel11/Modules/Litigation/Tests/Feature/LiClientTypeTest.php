<?php

namespace Modules\Litigation\Tests\Feature;

use Illuminate\Support\Facades\DB;
use Modules\Litigation\Entities\LiClient;
use Modules\Litigation\Tests\LitigationTestCase;

/**
 * Client type of a Litigation client: li_clients.type_clients_id points to li_client_types. The TradeMarks table
 * type_clients has the same ids and columns, so the type must come from li_client_types, never from type_clients.
 * The rows here use the same id in both tables with different names, so reading the wrong table fails the test.
 * Runs inside a rolled-back transaction (LitigationTestCase). Never add RefreshDatabase here.
 */
class LiClientTypeTest extends LitigationTestCase
{
    /** the type of a Litigation client, with the same id in the main type_clients table under another name */
    private function makeTypeWithWrongMainName(): int
    {
        $id = random_int(900000, 999999);
        DB::table('li_client_types')->insert(['id' => $id, 'type_client_name' => 'Litigation type ' . $id, 'created_at' => now()]);
        DB::table('type_clients')->insert(['id' => $id, 'type_client_name' => 'Main type ' . $id, 'created_at' => now()]);

        return $id;
    }

    private function makeClient(int $typeId): int
    {
        return (int) DB::table('li_clients')->insertGetId([
            'client_name' => 'Client ' . uniqid(), 'type_clients_id' => $typeId, 'created_at' => now(),
        ]);
    }

    public function test_the_client_type_is_read_from_li_client_types(): void
    {
        $typeId = $this->makeTypeWithWrongMainName();
        $client = LiClient::find($this->makeClient($typeId));

        $this->assertSame('Litigation type ' . $typeId, $client->clientType->type_client_name);
    }

    public function test_the_clients_list_shows_the_type_chosen_on_the_form(): void
    {
        $typeId = $this->makeTypeWithWrongMainName();
        $clientId = $this->makeClient($typeId);

        $response = $this->actingAs($this->userWith('litigation-clients-list'))
            ->get(route('litigation.clients.index'))
            ->assertOk();

        $row = collect($response->viewData('clients'))->firstWhere('id', $clientId);
        $this->assertNotNull($row, 'the client is not on the list');
        $this->assertSame('Litigation type ' . $typeId, $row->type_client_name);
    }
}
