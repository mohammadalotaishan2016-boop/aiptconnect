<?php

namespace Modules\Patent\Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Modules\Patent\Tests\Concerns\RollsBackDatabase;
use Tests\TestCase;

/**
 * Design pages + design report, after moving their queries into DesignService / DesignReportService.
 * Everything runs inside a rolled-back transaction.
 *
 * Not covered on purpose: design ajax list (P-14 — wrong route names), creating / syncing design
 * transactions (P-17 — pt_transactions.patent_id has a foreign key to pt_patent_tkts) and the report
 * Excel export (it calls exit, which would stop the test run).
 */
class DesignTest extends TestCase
{
    use RollsBackDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->beginRolledBackTransaction(['pt_design_tkts', 'pt_country_details_tkts', 'pt_country_fks', 'pt_clients', 'pt_clients_fks',
            'pt_client_types', 'pt_associates', 'pt_associates_fks', 'pt_assigneds_fks', 'pt_methodes', 'pt_method_deadline_fks',
            'pt_histories', 'pt_messages', 'pt_countries', 'pt_transactions', 'actions_type_transactions', 'users']);
        config(['access_control.enabled' => false]);

        $this->user = $this->makeUser();
        $this->actingAs($this->user)->withSession(['patent_locale' => 'en']);
    }

    protected function tearDown(): void
    {
        $this->rollBackTransaction();
        parent::tearDown();
    }

    public function test_design_store_index_edit_and_show(): void
    {
        $firstCountry = $this->makeCountry('Designland');
        $secondCountry = $this->makeCountry('Seconddesign');
        $associateId = $this->associate($firstCountry);
        $clientId = $this->client();
        $ref = $this->uniqueRef('DSG');

        $this->get(route('patent.design.index'))->assertOk()->assertViewHas('data')->assertViewHas('clients')->assertViewHas('countries');
        $this->get(route('patent.design.create'))->assertOk()
            ->assertViewHas('methods')->assertViewHas('procedures')
            ->assertViewHas('users', fn ($users) => $users->contains('id', $this->user->id));

        $this->post(route('patent.design.store'), [
            'design_title' => 'Test design', 'aipt_ref' => $ref,
            'countries_fk' => [$firstCountry, $secondCountry],
            // the associate belongs to the first country only
            'associate_fk' => [$firstCountry => $associateId, $secondCountry => $associateId],
            'clients_fk' => [$clientId], 'assigneds_fk' => [$this->user->id],
        ])->assertRedirect(route('patent.design.index'))->assertSessionHas('success');

        $designId = (int) DB::table('pt_design_tkts')->where('aipt_ref', $ref)->value('id');
        $this->assertDatabaseHas('pt_design_tkts', ['id' => $designId, 'design_title' => 'Test design', 'added_by' => $this->user->id]);
        $this->assertDatabaseHas('pt_country_details_tkts', [
            'table_id' => $designId, 'table_type' => 'pt_design_tkts', 'country_id' => $firstCountry, 'associate_id' => $associateId,
        ]);
        $this->assertDatabaseHas('pt_country_details_tkts', [
            'table_id' => $designId, 'table_type' => 'pt_design_tkts', 'country_id' => $secondCountry, 'associate_id' => null,
        ]);
        $this->assertSame(2, DB::table('pt_country_fks')->where('table_id', $designId)->where('table_type', 'pt_design_tkts')->count());
        $this->assertDatabaseHas('pt_clients_fks', ['table_id' => $designId, 'table_type' => 'pt_design_tkts', 'pt_client_id' => $clientId]);
        $this->assertDatabaseHas('pt_assigneds_fks', ['table_id' => $designId, 'table_type' => 'pt_design_tkts', 'user_id' => $this->user->id]);

        $this->get(route('patent.design.index'))->assertOk()
            ->assertViewHas('data', fn ($designs) => $designs->contains('id', $designId));

        $this->get(route('patent.design.edit', $designId))->assertOk()
            ->assertViewHas('application', fn ($design) => $design->id == $designId)
            ->assertViewHas('country_details', fn ($details) => $details->count() === 2)
            ->assertViewHas('client_ids', fn ($ids) => in_array($clientId, $ids))
            ->assertViewHas('assigneds_ids', fn ($ids) => in_array($this->user->id, $ids));

        $this->get(route('patent.design.show', $designId))->assertOk()
            ->assertViewHas('data', fn ($design) => $design->id == $designId)
            ->assertViewHas('results', []);
    }

    public function test_country_details_page(): void
    {
        if (is_array(__('Validation'))) {
            // The page prints __('Validation'). On a case-insensitive file system (Docker on Windows) that loads
            // lang/en/validation.php and returns an array, so the view fails; on Linux it returns the string.
            $this->markTestSkipped("__('Validation') returns an array here (case-insensitive file system).");
        }

        $designId = $this->design($this->uniqueRef('DSP'));
        $detailId = $this->makeCountryDetail($designId, $this->makeCountry('Pageland'), ['table_type' => 'pt_design_tkts']);

        $this->get(route('patent.design.country-details.edit', $detailId))->assertOk()
            ->assertViewHas('countryDetails', fn ($detail) => $detail->id == $detailId)
            ->assertViewHas('application', fn ($design) => $design->id == $designId);
    }

    public function test_country_details_update(): void
    {
        $countryId = $this->makeCountry('Detailland');
        $designId = $this->design($this->uniqueRef('DSD'));
        $detailId = $this->makeCountryDetail($designId, $countryId, ['table_type' => 'pt_design_tkts']);
        $methodId = $this->makeMethod($this->uniqueRef('DesignMethod'), 1, 'pt_design_tkts');

        $this->post(route('patent.design.countrydetails.update', $detailId), [
            'route' => 'Regular', 'filing_no' => 'D/1', 'methode_id' => $methodId,
            'date_type' => 'manual', 'manual_date' => '2026-02-01',
            'attachment' => ['poa' => 1], 'assigneds_fk' => [$this->user->id], 'patent_comment' => 'Checked',
        ])->assertRedirect(route('patent.design.country-details.edit', $detailId))->assertSessionHas('success');

        $detail = DB::table('pt_country_details_tkts')->find($detailId);
        $this->assertSame('D/1', $detail->filing_no);
        $this->assertSame('Regular', $detail->route);
        $this->assertSame(['poa' => 1, 'doa' => 0, 'correct_Translation' => 0, 'priority_Document' => 0], json_decode($detail->attachment, true));

        $this->assertDatabaseHas('pt_method_deadline_fks', [
            'table_id' => $detailId, 'table_type' => 'pt_country_details_tkts', 'method_id' => $methodId,
            'date_type' => 'manual', 'date' => '2026-02-01',
        ]);
        $this->assertDatabaseHas('pt_histories', ['table_id' => $detailId, 'table_type' => 'pt_country_details_tkts', 'type' => 'status update']);
        $this->assertDatabaseHas('pt_histories', ['table_id' => $detailId, 'table_type' => 'pt_country_details_tkts', 'type' => 'Notes', 'comment' => 'Checked']);
        $this->assertDatabaseHas('pt_assigneds_fks', ['table_id' => $detailId, 'table_type' => 'pt_country_details_tkts', 'user_id' => $this->user->id]);

        $this->post(route('patent.design.countrydetails.update', 999999999), ['route' => 'PCT'])
            ->assertRedirect()->assertSessionHas('error', 'Country details not found.');
    }

    public function test_design_update_adds_countries_and_replaces_links(): void
    {
        $countryId = $this->makeCountry('Updateland');
        $designId = $this->design($this->uniqueRef('DSU'));
        $oldClient = $this->client();
        $newClient = $this->client();
        DB::table('pt_clients_fks')->insert(['table_id' => $designId, 'table_type' => 'pt_design_tkts', 'pt_client_id' => $oldClient]);

        $payload = [
            'design_title' => 'Renamed design', 'countries_fk' => [$countryId],
            'clients_fk' => [$newClient], 'assigneds_fk' => [$this->user->id],
        ];

        $this->put(route('patent.design.update', $designId), $payload)
            ->assertRedirect(route('patent.design.edit', $designId))->assertSessionHas('success');

        $this->assertDatabaseHas('pt_design_tkts', ['id' => $designId, 'design_title' => 'Renamed design']);
        $this->assertDatabaseMissing('pt_clients_fks', ['table_id' => $designId, 'table_type' => 'pt_design_tkts', 'pt_client_id' => $oldClient]);
        $this->assertDatabaseHas('pt_clients_fks', ['table_id' => $designId, 'table_type' => 'pt_design_tkts', 'pt_client_id' => $newClient]);

        // Saving the same country again does not duplicate its country detail
        $this->put(route('patent.design.update', $designId), $payload)->assertSessionHas('success');
        $this->assertSame(1, DB::table('pt_country_details_tkts')
            ->where('table_id', $designId)->where('table_type', 'pt_design_tkts')->where('country_id', $countryId)->count());
    }

    public function test_an_invalid_note_rolls_back_both_updates(): void
    {
        // The note is validated inside the transaction (as in the original fileUploadPost): a comment over 50
        // characters rolls back everything the update already wrote and shows "Error: …".
        $countryId = $this->makeCountry('Noteland');
        $designId = $this->design($this->uniqueRef('DSN'));
        $detailId = $this->makeCountryDetail($designId, $countryId, ['table_type' => 'pt_design_tkts', 'filing_no' => 'D/OLD']);
        $tooLong = str_repeat('x', 60);

        $this->post(route('patent.design.countrydetails.update', $detailId), ['route' => 'Regular', 'filing_no' => 'D/NEW', 'patent_comment' => $tooLong])
            ->assertRedirect(route('patent.design.country-details.edit', $detailId))
            ->assertSessionHas('error', fn ($message) => str_starts_with($message, 'Error: '));
        $this->assertSame('D/OLD', DB::table('pt_country_details_tkts')->where('id', $detailId)->value('filing_no'));

        $this->put(route('patent.design.update', $designId), ['design_title' => 'Must not stay', 'patent_comment' => $tooLong])
            ->assertSessionHas('error', fn ($message) => str_starts_with($message, 'Error: '));
        $this->assertNotSame('Must not stay', DB::table('pt_design_tkts')->where('id', $designId)->value('design_title'));

        // A short note is saved with the update.
        $this->put(route('patent.design.update', $designId), ['design_title' => 'With note', 'patent_comment' => 'short'])
            ->assertSessionHas('success');
        $this->assertDatabaseHas('pt_histories', ['table_id' => $designId, 'table_type' => 'pt_design_tkts', 'type' => 'Notes', 'comment' => 'short']);
    }

    public function test_design_delete(): void
    {
        $designId = $this->design($this->uniqueRef('DSX'));
        $this->makeCountryDetail($designId, $this->makeCountry('Deleteland'), ['table_type' => 'pt_design_tkts']);

        $this->deleteJson(route('patent.design.destroy', $designId))->assertOk()->assertJson(['status' => 'success']);

        $this->assertDatabaseMissing('pt_design_tkts', ['id' => $designId]);
        $this->assertDatabaseMissing('pt_country_details_tkts', ['table_id' => $designId, 'table_type' => 'pt_design_tkts']);
    }

    public function test_design_transactions_page(): void
    {
        $designId = $this->design($this->uniqueRef('DST'));

        $this->get(route('patent.design.transactions', $designId))->assertOk()
            ->assertViewHas('design', fn ($design) => $design->id == $designId)
            ->assertViewHas('transactions')->assertViewHas('transactionTypes')->assertViewHas('countries');

        $this->get(route('patent.design.transactions', 999999999))
            ->assertRedirect(route('patent.design.index'))->assertSessionHas('error', 'Design not found.');
    }

    public function test_design_report_pages(): void
    {
        $ref = $this->uniqueRef('DSR');
        $designId = $this->design($ref);
        $clientId = $this->client();
        DB::table('pt_clients_fks')->insert(['table_id' => $designId, 'table_type' => 'pt_design_tkts', 'pt_client_id' => $clientId]);

        $this->get(route('patent.design.report'))->assertOk()
            ->assertViewHas('stats', fn ($stats) => $stats['total'] >= 1)
            ->assertViewHas('statuses')->assertViewHas('clients');

        $data = $this->getJson(route('patent.design.report.data', ['client_id' => $clientId, 'draw' => 1, 'start' => 0, 'length' => 10]))->assertOk();
        $this->assertTrue(collect($data->json('data'))->pluck('aipt_ref')->contains($ref));

        $this->get(route('patent.design.report.export.pdf', ['client_id' => $clientId]))->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    private function design(string $ref): int
    {
        return (int) DB::table('pt_design_tkts')->insertGetId([
            'design_title' => 'Design ' . $ref, 'aipt_ref' => $ref, 'application_status' => 'Active',
            'added_by' => $this->user->id, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function associate(int $countryId): int
    {
        return (int) DB::table('pt_associates')->insertGetId([
            'associate_name' => $this->uniqueRef('Associate'), 'email' => '', 'country_id' => $countryId,
            'added_by' => $this->user->id, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function client(): int
    {
        $typeId = (int) DB::table('pt_client_types')->insertGetId(['type_client_name' => $this->uniqueRef('Type')]);

        return (int) DB::table('pt_clients')->insertGetId([
            'client_name' => $this->uniqueRef('Client'), 'email' => '', 'type_clients_id' => $typeId,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }
}
