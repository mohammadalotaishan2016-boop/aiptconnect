<?php

namespace Modules\Patent\Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Modules\Patent\Tests\Concerns\RollsBackDatabase;
use Tests\TestCase;

/**
 * Applicants, clients and associates pages, after moving their queries into
 * ApplicantService / ClientService / AssociateService. Everything runs inside a rolled-back transaction.
 *
 * Not covered on purpose: sendEmail (P-10 — the mail classes do not exist) and the clients create page (P-19 — its view
 * does not exist). Applicant and associate consolidation are covered since P-11 and P-09 were fixed.
 */
class ApplicantClientAssociateTest extends TestCase
{
    use RollsBackDatabase;

    private User $user;

    private int $countryId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->beginRolledBackTransaction(['pt_applicants', 'pt_applicants_fks', 'pt_clients', 'pt_clients_fks', 'pt_client_types',
            'pt_associates', 'pt_associates_fks', 'pt_country_details_tkts', 'pt_countries', 'pt_patent_tkts', 'users']);
        config(['access_control.enabled' => false]);

        $this->user = $this->makeUser();
        $this->countryId = $this->makeCountry('Partyland');
        $this->actingAs($this->user)->withSession(['patent_locale' => 'en']);
    }

    protected function tearDown(): void
    {
        $this->rollBackTransaction();
        parent::tearDown();
    }

    public function test_applicants_crud_and_filters(): void
    {
        $token = $this->uniqueRef('APL');

        $this->get(route('patent.applicants.index'))->assertOk()
            ->assertViewHas('countries', fn ($countries) => $countries->contains('id', $this->countryId));

        $this->postJson(route('patent.applicants.store'), ['name_ar' => 'شركة ' . $token])
            ->assertStatus(422)->assertJsonValidationErrors(['name_en']);

        $id = $this->postJson(route('patent.applicants.store'), [
            'name_en' => 'Applicant ' . $token, 'name_ar' => 'شركة ' . $token, 'country_id' => $this->countryId, 'type' => 'company',
        ])->assertOk()->assertJson(['message' => 'Applicant created'])->json('id');

        // "name" is the English name when given
        $this->assertDatabaseHas('pt_applicants', ['id' => $id, 'name' => 'Applicant ' . $token, 'added_by' => $this->user->id]);

        // the name filter also searches the Arabic name
        $this->getJson(route('patent.applicants.data', ['name' => 'شركة ' . $token, 'country_id' => $this->countryId]))->assertOk()
            ->assertJsonCount(1)->assertJsonFragment(['name_en' => 'Applicant ' . $token, 'country_name' => 'Partyland']);

        $this->getJson(route('patent.applicants.edit', $id))->assertOk()->assertJson(['name_en' => 'Applicant ' . $token]);

        $this->putJson(route('patent.applicants.update', $id), ['name_en' => 'Renamed ' . $token, 'type' => 'individual'])
            ->assertOk()->assertJson(['message' => 'Applicant updated']);
        $this->assertDatabaseHas('pt_applicants', ['id' => $id, 'name' => 'Renamed ' . $token, 'name_ar' => null, 'country_id' => null, 'type' => 'individual']);

        $this->deleteJson(route('patent.applicants.destroy', $id))->assertOk();
        $this->assertDatabaseMissing('pt_applicants', ['id' => $id]);
    }

    public function test_clients_crud_and_fetch(): void
    {
        $typeId = $this->clientType();
        $name = $this->uniqueRef('Client');

        $this->get(route('patent.clients.index'))->assertOk();
        // patent.clients.create is not covered: its view patent::clients.create does not exist (P-19).
        // The same form options (countries, client types) are checked through the fetch endpoint below.

        $id = $this->postJson(route('patent.clients.store'), ['client_name' => $name, 'country_id' => $this->countryId, 'type_clients_id' => $typeId])
            ->assertOk()->assertJson(['message' => 'Client added successfully'])->json('id');
        $this->assertDatabaseHas('pt_clients', ['id' => $id, 'client_name' => $name, 'added_by' => $this->user->id]);

        $fetch = $this->getJson(route('patent.clients.fetch'))->assertOk()->assertJsonStructure(['clients', 'countries', 'clientTypes']);
        $this->assertTrue(collect($fetch->json('clients'))->contains('client_name', $name));
        $this->assertTrue(collect($fetch->json('countries'))->contains('id', $this->countryId));
        $this->assertTrue(collect($fetch->json('clientTypes'))->contains('id', $typeId));

        $this->getJson(route('patent.clients.edit', $id))->assertOk()->assertJson(['client_name' => $name]);
        $this->getJson(route('patent.clients.edit', 999999999))->assertNotFound()->assertJson(['message' => 'Client not found']);

        $this->putJson(route('patent.clients.update', $id), ['client_name' => $name . ' v2', 'country_id' => $this->countryId, 'type_clients_id' => $typeId])
            ->assertOk()->assertJson(['message' => 'Client updated successfully']);
        $this->assertDatabaseHas('pt_clients', ['id' => $id, 'client_name' => $name . ' v2']);

        $this->deleteJson(route('patent.clients.destroy', $id))->assertOk();
        $this->assertDatabaseMissing('pt_clients', ['id' => $id]);
    }

    public function test_client_consolidation_moves_links_and_deletes_sources(): void
    {
        $typeId = $this->clientType();
        $keep = $this->client('Keep', $typeId);
        $merge = $this->client('Merge', $typeId);
        $patentId = $this->makePatent($this->uniqueRef('CLC'));
        DB::table('pt_clients_fks')->insert(['table_id' => $patentId, 'table_type' => 'pt_patent_tkts', 'pt_client_id' => $merge]);

        $this->get(route('patent.clients.consolidate.show'))->assertOk()
            ->assertViewHas('clients', fn ($clients) => $clients->contains('id', $keep));

        $this->post(route('patent.clients.consolidate'), ['target_client_id' => $keep, 'source_client_ids' => [$merge]])
            ->assertRedirect(route('patent.clients.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('pt_clients_fks', ['table_id' => $patentId, 'pt_client_id' => $keep]);
        $this->assertDatabaseMissing('pt_clients', ['id' => $merge]);
    }

    public function test_applicant_consolidation_moves_links_and_deletes_sources(): void
    {
        // P-11: the success message read client_name, which applicants do not have (500 after the merge was saved).
        $keep = $this->applicant('Keep');
        $merge = $this->applicant('Merge');
        $patentId = $this->makePatent($this->uniqueRef('APC'));
        DB::table('pt_applicants_fks')->insert(['table_id' => $patentId, 'table_type' => 'pt_patent_tkts', 'pt_applicant_id' => $merge]);
        $keepName = DB::table('pt_applicants')->where('id', $keep)->value('name');

        $this->post(route('patent.applicants.consolidate'), ['target_client_id' => $keep, 'source_client_ids' => [$merge]])
            ->assertRedirect(route('patent.applicants.index'))
            ->assertSessionHas('success', fn ($message) => str_contains($message, $keepName));

        $this->assertDatabaseHas('pt_applicants_fks', ['table_id' => $patentId, 'pt_applicant_id' => $keep]);
        $this->assertDatabaseMissing('pt_applicants', ['id' => $merge]);
    }

    public function test_associate_consolidation_moves_links_and_deletes_sources(): void
    {
        // P-09: it validated, read and deleted in pt_applicants, so the wrong associate stayed and the applicant with the
        // same id was deleted (and its links, ON DELETE CASCADE).
        $keep = $this->associate('Keep');
        $merge = $this->associate('Merge');
        $keepName = DB::table('pt_associates')->where('id', $keep)->value('associate_name');

        // An applicant with the same id as the merged associate: it must not be touched.
        DB::table('pt_applicants')->updateOrInsert(['id' => $merge], ['name' => 'Same id ' . $merge, 'type' => 'company']);
        $patentId = $this->makePatent($this->uniqueRef('ASC'), ['associate_id' => $merge]);
        DB::table('pt_applicants_fks')->insert(['table_id' => $patentId, 'table_type' => 'pt_patent_tkts', 'pt_applicant_id' => $merge]);
        DB::table('pt_associates_fks')->insert(['table_id' => $patentId, 'table_type' => 'pt_patent_tkts', 'associate_id' => $merge]);
        $detailId = $this->makeCountryDetail($patentId, $this->countryId, ['associate_id' => $merge]);

        $this->post(route('patent.associates.consolidate'), ['target_client_id' => $keep, 'source_client_ids' => [$merge]])
            ->assertRedirect(route('patent.associates.index'))
            ->assertSessionHas('success', fn ($message) => str_contains($message, $keepName));

        $this->assertDatabaseMissing('pt_associates', ['id' => $merge]);
        $this->assertDatabaseHas('pt_associates_fks', ['table_id' => $patentId, 'associate_id' => $keep]);
        $this->assertDatabaseHas('pt_country_details_tkts', ['id' => $detailId, 'associate_id' => $keep]);
        $this->assertDatabaseHas('pt_patent_tkts', ['id' => $patentId, 'associate_id' => $keep]);
        $this->assertDatabaseHas('pt_applicants', ['id' => $merge]);
        $this->assertDatabaseHas('pt_applicants_fks', ['table_id' => $patentId, 'pt_applicant_id' => $merge]);
    }

    public function test_merges_reject_non_numeric_ids(): void
    {
        // Review: target 5 + source "5abc" passed exists: (MySQL reads it as 5) and the loose in_array, then the DELETE
        // removed the kept row 5. The numeric.ids middleware sends the form back before the controller runs.
        $typeId = $this->clientType();
        $merges = [
            'applicants' => ['pt_applicants', $this->applicant('Keep')],
            'clients' => ['pt_clients', $this->client('Keep', $typeId)],
            'associates' => ['pt_associates', $this->associate('Keep')],
        ];

        foreach ($merges as $entity => [$table, $keep]) {
            $this->from(route("patent.$entity.index"))
                ->post(route("patent.$entity.consolidate"), ['target_client_id' => $keep, 'source_client_ids' => [$keep . 'abc']])
                ->assertRedirect(route("patent.$entity.index"))
                ->assertSessionHas('error', 'The source_client_ids must be a number.');

            $this->from(route("patent.$entity.index"))
                ->post(route("patent.$entity.consolidate"), ['target_client_id' => $keep . 'abc', 'source_client_ids' => [$keep]])
                ->assertSessionHas('error', 'The target_client_id must be a number.');

            $this->assertDatabaseHas($table, ['id' => $keep]);
        }
    }

    public function test_associates_crud_and_filters(): void
    {
        $name = $this->uniqueRef('Associate');
        $otherCountry = $this->makeCountry('Elsewhere');

        $this->get(route('patent.associates.index'))->assertOk()
            ->assertViewHas('countries', fn ($countries) => $countries->contains('id', $this->countryId));

        $this->postJson(route('patent.associates.store'), ['associate_name' => $name, 'country_id' => $this->countryId])
            ->assertOk()->assertJson(['message' => 'Associate created successfully']);
        $id = (int) DB::table('pt_associates')->where('associate_name', $name)->value('id');
        $this->assertDatabaseHas('pt_associates', ['id' => $id, 'country_id' => $this->countryId, 'added_by' => $this->user->id]);

        $this->getJson(route('patent.associates.data', ['name' => $name]))->assertOk()
            ->assertJsonCount(1)->assertJsonFragment(['associate_name' => $name, 'country_name' => 'Partyland']);
        $this->getJson(route('patent.associates.data', ['name' => $name, 'country' => $otherCountry]))->assertOk()->assertJsonCount(0);

        $this->getJson(route('patent.associates.edit', $id))->assertOk()->assertJson(['associate_name' => $name]);

        $this->putJson(route('patent.associates.update', $id), ['associate_name' => $name . ' v2', 'country_id' => $otherCountry])
            ->assertOk()->assertJson(['message' => 'Associate updated successfully']);
        $this->assertDatabaseHas('pt_associates', ['id' => $id, 'associate_name' => $name . ' v2', 'country_id' => $otherCountry]);

        $this->deleteJson(route('patent.associates.destroy', $id))->assertOk();
        $this->assertDatabaseMissing('pt_associates', ['id' => $id]);
    }

    private function clientType(): int
    {
        return (int) DB::table('pt_client_types')->insertGetId([
            'type_client_name' => $this->uniqueRef('Type'), 'added_by' => $this->user->id,
        ]);
    }

    private function associate(string $label): int
    {
        return (int) DB::table('pt_associates')->insertGetId([
            'associate_name' => $this->uniqueRef($label), 'email' => '', 'country_id' => $this->countryId,
            'added_by' => $this->user->id, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function applicant(string $label): int
    {
        $name = $this->uniqueRef($label);

        return (int) DB::table('pt_applicants')->insertGetId([
            'name' => $name, 'name_en' => $name, 'country_id' => $this->countryId, 'type' => 'company',
            'added_by' => $this->user->id, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function client(string $label, int $typeId): int
    {
        return (int) DB::table('pt_clients')->insertGetId([
            'client_name' => $this->uniqueRef($label), 'email' => '', 'country_id' => $this->countryId,
            'type_clients_id' => $typeId, 'added_by' => $this->user->id, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }
}
