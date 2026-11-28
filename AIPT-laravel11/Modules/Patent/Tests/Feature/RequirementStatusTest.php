<?php

namespace Modules\Patent\Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\Patent\Tests\Concerns\RollsBackDatabase;
use Tests\TestCase;

/**
 * Requirements + statuses (methodes) pages, after moving their queries into
 * RequirementService / StatusService. Everything runs inside a rolled-back transaction.
 */
class RequirementStatusTest extends TestCase
{
    use RollsBackDatabase;

    private User $user;

    private int $countryId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->beginRolledBackTransaction(['pt_requirments', 'pt_procedures', 'pt_methodes', 'pt_country_deadlines', 'pt_countries', 'users']);
        config(['access_control.enabled' => false]);

        $this->user = $this->makeUser();
        $this->countryId = $this->makeCountry('Reqland');
        $this->actingAs($this->user)->withSession(['patent_locale' => 'en']);
    }

    protected function tearDown(): void
    {
        $this->rollBackTransaction();
        parent::tearDown();
    }

    public function test_requirement_store(): void
    {
        if (! Schema::hasColumn('pt_requirments', 'added_by')) {
            $this->markTestSkipped('P-16: pt_requirments has no added_by column, so storing a requirement fails in this database.');
        }

        $procedureId = $this->procedure();

        $this->postJson(route('patent.requirements.store'), [
            'requirements' => 'Bring POA', 'country_id' => $this->countryId, 'procedure_id' => $procedureId,
        ])->assertOk()->assertJson(['success' => true]);

        $this->assertDatabaseHas('pt_requirments', [
            'country_id' => $this->countryId, 'procedure_id' => $procedureId, 'added_by' => $this->user->id,
        ]);
    }

    public function test_requirement_store_validation(): void
    {
        $this->postJson(route('patent.requirements.store'), ['requirements' => 'Bring POA'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['country_id', 'procedure_id']);
    }

    public function test_requirements_list_edit_approve_and_delete(): void
    {
        $procedureId = $this->procedure();
        $id = (int) DB::table('pt_requirments')->insertGetId([
            'requirements' => 'Bring POA', 'country_id' => $this->countryId, 'procedure_id' => $procedureId, 'created_at' => now(),
        ]);

        $this->get(route('patent.requirements.index'))->assertOk()
            ->assertViewHas('countries', fn ($countries) => $countries->contains('id', $this->countryId))
            ->assertViewHas('procedures', fn ($procedures) => $procedures->contains('id', $procedureId));

        $this->getJson(route('patent.requirements.data', ['country_id' => $this->countryId]))->assertOk()
            ->assertJsonCount(1)
            ->assertJsonFragment(['requirements' => 'Bring POA', 'country_name' => 'Reqland']);

        $this->getJson(route('patent.requirements.edit', $id))->assertOk()->assertJson(['id' => $id]);

        $this->postJson(route('patent.requirements.approve', $id))->assertOk()->assertJson(['success' => true]);
        $this->assertDatabaseHas('pt_requirments', ['id' => $id, 'approval_status' => 'approved', 'approved_by' => $this->user->id]);

        $this->postJson(route('patent.requirements.disapprove', $id), ['reason' => 'Missing stamp'])->assertOk();
        $this->assertDatabaseHas('pt_requirments', ['id' => $id, 'approval_status' => 'disapproved', 'disapproval_reason' => 'Missing stamp']);

        // Editing sends it back for approval
        $this->putJson(route('patent.requirements.update', $id), [
            'requirements' => 'Bring POA and DOA', 'country_id' => $this->countryId, 'procedure_id' => $procedureId,
        ])->assertOk();
        $this->assertDatabaseHas('pt_requirments', [
            'id' => $id, 'requirements' => 'Bring POA and DOA', 'approval_status' => 'pending', 'approved_by' => null, 'disapproval_reason' => null,
        ]);

        $this->deleteJson(route('patent.requirements.destroy', $id))->assertOk();
        $this->assertDatabaseMissing('pt_requirments', ['id' => $id]);
    }

    public function test_statuses_keep_their_country_deadline_rows_in_sync(): void
    {
        $name = $this->uniqueRef('Status');
        $countries = DB::table('pt_countries')->count();

        $this->get(route('patent.methodes.index'))->assertOk();

        // With a deadline: one '0day' row per country
        $this->postJson(route('patent.methodes.store'), [
            'methode_name' => $name, 'color' => '#ff0000', 'table_type' => 'pt_patent_tkts', 'has_deadline' => 1,
        ])->assertOk()->assertJson(['message' => 'Status created successfully']);

        $id = (int) DB::table('pt_methodes')->where('methode_name', $name)->value('id');
        $this->assertDatabaseHas('pt_methodes', ['id' => $id, 'has_deadline' => 1, 'added_by' => $this->user->id]);
        $this->assertDatabaseHas('pt_country_deadlines', ['methode_id' => $id, 'country_id' => $this->countryId, 'deadline_value' => '0day']);
        $this->assertSame($countries, DB::table('pt_country_deadlines')->where('methode_id', $id)->count());

        // Same name + table type again
        $this->postJson(route('patent.methodes.store'), ['methode_name' => $name, 'color' => '#000000', 'table_type' => 'pt_patent_tkts'])
            ->assertStatus(422)->assertJsonValidationErrors(['methode_name']);

        $this->getJson(route('patent.methodes.data'))->assertOk()
            ->assertJsonFragment(['methode_name' => $name, 'table_type_display' => 'Patents']);
        $this->getJson(route('patent.methodes.edit', $id))->assertOk()->assertJson(['methode_name' => $name]);

        // Without a deadline: the rows are removed
        $this->putJson(route('patent.methodes.update', $id), ['methode_name' => $name, 'color' => '#00ff00', 'table_type' => 'pt_patent_tkts'])
            ->assertOk()->assertJson(['message' => 'Status updated successfully']);
        $this->assertSame(0, DB::table('pt_country_deadlines')->where('methode_id', $id)->count());

        // With a deadline again, twice: rows come back without duplicates
        foreach ([1, 2] as $ignored) {
            $this->putJson(route('patent.methodes.update', $id), [
                'methode_name' => $name, 'color' => '#00ff00', 'table_type' => 'pt_patent_tkts', 'has_deadline' => 1,
            ])->assertOk();
        }
        $this->assertSame($countries, DB::table('pt_country_deadlines')->where('methode_id', $id)->count());

        $this->deleteJson(route('patent.methodes.destroy', $id))->assertOk()->assertJson(['message' => 'Status deleted successfully']);
        $this->assertDatabaseMissing('pt_methodes', ['id' => $id]);
        $this->assertSame(0, DB::table('pt_country_deadlines')->where('methode_id', $id)->count());
    }

    private function procedure(): int
    {
        return (int) DB::table('pt_procedures')->insertGetId([
            'procedure_name' => $this->uniqueRef('Procedure'), 'table_type' => 'pt_patent_tkts', 'added_by' => $this->user->id,
        ]);
    }
}
