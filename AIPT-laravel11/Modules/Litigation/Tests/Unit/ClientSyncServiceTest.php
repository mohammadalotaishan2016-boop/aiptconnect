<?php

namespace Modules\Litigation\Tests\Unit;

use Illuminate\Support\Facades\DB;
use Modules\Litigation\Services\ClientSyncService;
use Tests\TestCase;

/**
 * ClientSyncService::syncClient keeps a client in clients (trademarks) and li_clients (litigation).
 * The two country tables have different ids, so every test creates one country in both tables
 * (same name) and checks each client row gets the id of its own table.
 * Runs inside a rolled-back transaction (every table written here is InnoDB). Never add RefreshDatabase here.
 */
class ClientSyncServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        DB::beginTransaction();
    }

    protected function tearDown(): void
    {
        while (DB::transactionLevel() > 0) {
            DB::rollBack();
        }
        parent::tearDown();
    }

    // ---- A: client only in clients -> created in li_clients ----

    public function test_client_only_in_main_table_gets_the_chosen_li_country(): void
    {
        $country = $this->makeCountry();
        $name = $this->clientName();
        $mainId = $this->makeMainClient($name, null);

        $result = ClientSyncService::syncClient(['client_name' => $name, 'li_country_id' => $country['li']]);

        $this->assertSame($mainId, $result['main_client_id']);
        $this->assertSame($country['li'], $this->liClient($result['li_client_id'])->country_id);
    }

    public function test_client_only_in_main_table_without_li_country_uses_the_main_client_country(): void
    {
        $country = $this->makeCountry();
        $name = $this->clientName();
        $this->makeMainClient($name, $country['main']);

        $result = ClientSyncService::syncClient(['client_name' => $name]);

        $this->assertSame($country['li'], $this->liClient($result['li_client_id'])->country_id);
    }

    // ---- B: client only in li_clients -> created in clients ----

    public function test_client_only_in_li_table_gets_the_matching_main_country(): void
    {
        $country = $this->makeCountry();
        $name = $this->clientName();
        $liId = $this->makeLiClient($name, $country['li']);

        $result = ClientSyncService::syncClient(['client_name' => $name, 'li_country_id' => $country['li']]);

        $this->assertSame($liId, $result['li_client_id']);
        $this->assertSame($country['main'], $this->mainClient($result['main_client_id'])->country_id);
    }

    // ---- C: new client -> created in both tables ----

    public function test_new_client_gets_the_right_country_in_both_tables(): void
    {
        $country = $this->makeCountry();
        $name = $this->clientName();

        $result = ClientSyncService::syncClient(['client_name' => $name, 'email' => $this->email(), 'li_country_id' => $country['li']]);

        $this->assertSame($country['main'], $this->mainClient($result['main_client_id'])->country_id);
        $li = $this->liClient($result['li_client_id']);
        $this->assertSame($country['li'], $li->country_id);
        $this->assertNotNull($li->email);
    }

    // ---- email ----

    public function test_email_of_another_client_is_not_reused(): void
    {
        $email = $this->email();
        $otherId = $this->makeLiClient($this->clientName(), null, $email);
        $name = $this->clientName();

        $result = ClientSyncService::syncClient(['client_name' => $name, 'email' => $email]);

        // a new li_client is created for the requested name, without the taken email
        $this->assertNotSame($otherId, $result['li_client_id']);
        $li = $this->liClient($result['li_client_id']);
        $this->assertSame($name, $li->client_name);
        $this->assertNull($li->email);
        // the other client keeps its email
        $this->assertSame($email, $this->liClient($otherId)->email);
    }

    public function test_same_client_found_by_email_is_reused(): void
    {
        $email = $this->email();
        $name = $this->clientName();
        $liId = $this->makeLiClient($name, null, $email);

        // the leading spaces make the name lookup miss, so the email lookup is used
        $result = ClientSyncService::syncClient(['client_name' => '  ' . $name, 'email' => $email]);

        $this->assertSame($liId, $result['li_client_id']);
    }

    // ---- helpers ----

    /** one country in both tables (same name, different ids): ['li' => li_countries id, 'main' => countries id] */
    private function makeCountry(): array
    {
        $name = 'Testland ' . uniqid();

        return [
            'li' => (int) DB::table('li_countries')->insertGetId([
                'name' => $name, 'code' => 'TL', 'created_at' => now(), 'updated_at' => now(),
            ]),
            'main' => (int) DB::table('countries')->insertGetId([
                'country_name' => $name, 'code' => 'TL', 'languages' => '', 'created_at' => now(), 'updated_at' => now(),
            ]),
        ];
    }

    private function makeMainClient(string $name, ?int $countryId): int
    {
        return (int) DB::table('clients')->insertGetId([
            'client_name' => $name, 'country_id' => $countryId, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function makeLiClient(string $name, ?int $countryId, ?string $email = null): int
    {
        return (int) DB::table('li_clients')->insertGetId([
            'client_name' => $name, 'country_id' => $countryId, 'email' => $email, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function mainClient(int $id): object
    {
        $row = DB::table('clients')->where('id', $id)->first();
        $row->country_id = $row->country_id === null ? null : (int) $row->country_id;

        return $row;
    }

    private function liClient(int $id): object
    {
        $row = DB::table('li_clients')->where('id', $id)->first();
        $row->country_id = $row->country_id === null ? null : (int) $row->country_id;

        return $row;
    }

    private function clientName(): string
    {
        return 'Sync Client ' . uniqid();
    }

    private function email(): string
    {
        return 'sync_' . uniqid() . '@example.test';
    }
}
