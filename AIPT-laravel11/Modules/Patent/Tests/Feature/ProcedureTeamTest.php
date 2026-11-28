<?php

namespace Modules\Patent\Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Modules\Patent\Tests\Concerns\RollsBackDatabase;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Tests\TestCase;

/**
 * Procedures + teams pages, after moving their queries into ProcedureService / TeamService.
 * Everything runs inside a rolled-back transaction.
 */
class ProcedureTeamTest extends TestCase
{
    use RollsBackDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->beginRolledBackTransaction(['pt_procedures', 'pt_methodes', 'pt_patent_tkts', 'pt_teams', 'pt_team_users', 'pt_team_filters', 'pt_countries', 'users']);
        config(['access_control.enabled' => false]);
        // Procedure routes check patents-procedure-* permissions; permissions are not part of this refactor.
        $this->withoutMiddleware(PermissionMiddleware::class);

        $this->user = $this->makeUser();
        $this->actingAs($this->user)->withSession(['patent_locale' => 'en']);
    }

    protected function tearDown(): void
    {
        $this->rollBackTransaction();
        parent::tearDown();
    }

    public function test_procedures_crud_filter_and_by_method(): void
    {
        $methodName = $this->uniqueRef('Method');
        $methodId = $this->makeMethod($methodName);
        $name = $this->uniqueRef('Procedure');

        $this->get(route('patent.procedures.index'))->assertOk()
            ->assertViewHas('tableTypes', fn ($types) => ($types['pt_design_tkts'] ?? null) === 'Designs')
            ->assertViewHas('methods', fn ($methods) => $methods->contains('id', $methodId));

        $this->postJson(route('patent.procedures.store'), ['procedure_name' => $name, 'method_id' => $methodId, 'table_type' => 'pt_design_tkts'])
            ->assertOk()->assertJson(['message' => 'Procedure created successfully']);
        $id = (int) DB::table('pt_procedures')->where('procedure_name', $name)->value('id');
        $this->assertDatabaseHas('pt_procedures', ['id' => $id, 'method_id' => $methodId, 'added_by' => $this->user->id]);

        $this->postJson(route('patent.procedures.store'), ['procedure_name' => $name, 'table_type' => 'pt_design_tkts'])
            ->assertStatus(422)->assertJsonValidationErrors(['procedure_name']);

        $this->getJson(route('patent.procedures.data', ['table_type' => 'pt_design_tkts']))->assertOk()
            ->assertJsonFragment(['procedure_name' => $name, 'methode_name' => $methodName, 'table_type_display' => 'Designs']);

        $this->getJson(route('patent.procedures.by_method', $methodId))->assertOk()
            ->assertJsonCount(1)->assertJsonFragment(['procedure_name' => $name]);

        $this->getJson(route('patent.procedures.edit', $id))->assertOk()->assertJson(['procedure_name' => $name]);

        $this->putJson(route('patent.procedures.update', $id), ['procedure_name' => $name . ' v2', 'table_type' => 'pt_patent_tkts'])
            ->assertOk()->assertJson(['message' => 'Procedure updated successfully']);
        $this->assertDatabaseHas('pt_procedures', ['id' => $id, 'procedure_name' => $name . ' v2', 'method_id' => null, 'table_type' => 'pt_patent_tkts']);

        $this->deleteJson(route('patent.procedures.destroy', $id))->assertOk();
        $this->assertDatabaseMissing('pt_procedures', ['id' => $id]);
    }

    public function test_procedure_consolidation_moves_patents_and_deletes_sources(): void
    {
        $keep = $this->procedure('Keep');
        $merge = $this->procedure('Merge');
        $patentId = $this->makePatent($this->uniqueRef('PRC'), ['procedure_id' => $merge]);

        $this->get(route('patent.procedures.consolidate'))->assertOk()
            ->assertViewHas('procedures', fn ($procedures) => $procedures->contains('id', $keep));

        $this->post(route('patent.procedures.consolidate'), ['target_procedure_id' => $keep, 'source_procedure_ids' => [$merge]])
            ->assertRedirect(route('patent.procedures.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('pt_patent_tkts', ['id' => $patentId, 'procedure_id' => $keep]);
        $this->assertDatabaseMissing('pt_procedures', ['id' => $merge]);
    }

    public function test_procedure_consolidation_rejects_the_target_in_the_sources(): void
    {
        $keep = $this->procedure('Keep');

        $this->post(route('patent.procedures.consolidate'), ['target_procedure_id' => $keep, 'source_procedure_ids' => [$keep]])
            ->assertRedirect()
            ->assertSessionHas('error', 'Target procedure cannot be in source list');

        $this->assertDatabaseHas('pt_procedures', ['id' => $keep]);
    }

    public function test_procedure_consolidation_rejects_non_numeric_ids(): void
    {
        // Review: "5abc" passed exists: (MySQL reads it as 5) and the loose in_array, then the DELETE removed the kept
        // procedure. The numeric.ids middleware sends the form back before the controller runs.
        $keep = $this->procedure('Keep');

        $this->from(route('patent.procedures.index'))
            ->post(route('patent.procedures.consolidate'), ['target_procedure_id' => $keep, 'source_procedure_ids' => [$keep . 'abc']])
            ->assertRedirect(route('patent.procedures.index'))
            ->assertSessionHas('error', 'The source_procedure_ids must be a number.');

        $this->assertDatabaseHas('pt_procedures', ['id' => $keep]);
    }

    public function test_team_create_list_edit_update_and_delete(): void
    {
        $member = $this->makeUser(['name' => 'Team Member']);
        $countryA = $this->makeCountry('Teamland');
        $countryB = $this->makeCountry('Otherteamland');
        $methodA = $this->makeMethod($this->uniqueRef('TeamMethod'));
        $methodB = $this->makeMethod($this->uniqueRef('TeamMethod'));
        $name = $this->uniqueRef('Team');

        $this->get(route('patent.teams.create'))->assertOk()
            ->assertViewHas('users', fn ($users) => $users->contains('id', $member->id))
            ->assertViewHas('methods', fn ($methods) => $methods->contains('id', $methodA))
            ->assertViewHas('countries', fn ($countries) => $countries->contains('id', $countryA));

        $this->post(route('patent.teams.store'), [
            'name' => $name, 'table_type' => 'pt_patent_tkts', 'users' => [$member->id],
            'filters' => [['method_id' => $methodA, 'country_id' => $countryA]],
        ])->assertRedirect(route('patent.teams.index'));

        $teamId = (int) DB::table('pt_teams')->where('name', $name)->value('id');
        $this->assertDatabaseHas('pt_teams', ['id' => $teamId, 'created_by' => $this->user->id]);
        $this->assertDatabaseHas('pt_team_users', ['team_id' => $teamId, 'user_id' => $member->id]);
        $this->assertDatabaseHas('pt_team_filters', ['team_id' => $teamId, 'method_id' => $methodA, 'country_id' => $countryA]);

        $this->get(route('patent.teams.index'))->assertOk()
            ->assertViewHas('teams', fn ($teams) => $teams->contains('id', $teamId))
            ->assertViewHas('teamUsers', fn ($groups) => $groups->has($teamId) && $groups[$teamId]->contains('name', 'Team Member'))
            ->assertViewHas('teamFilters', fn ($groups) => $groups->has($teamId) && $groups[$teamId]->contains('country_name', 'Teamland'));

        $this->get(route('patent.teams.edit', $teamId))->assertOk()
            ->assertViewHas('team', fn ($team) => $team->id == $teamId)
            ->assertViewHas('selectedUsers', fn ($ids) => in_array($member->id, $ids));
        $this->get(route('patent.teams.edit', 999999999))->assertNotFound();

        // Methods + countries: every combination
        $this->put(route('patent.teams.update', $teamId), [
            'name' => $name, 'table_type' => 'pt_patent_tkts', 'users' => [$member->id],
            'method_ids' => [$methodA, $methodB], 'country_ids' => [$countryA, $countryB],
        ])->assertRedirect();
        $this->assertSame(4, DB::table('pt_team_filters')->where('team_id', $teamId)->count());

        // Methods only: one row per method, no country
        $this->put(route('patent.teams.update', $teamId), [
            'name' => $name, 'table_type' => 'pt_patent_tkts', 'users' => [$member->id], 'method_ids' => [$methodA],
        ])->assertRedirect();
        $this->assertSame(1, DB::table('pt_team_filters')->where('team_id', $teamId)->count());
        $this->assertDatabaseHas('pt_team_filters', ['team_id' => $teamId, 'method_id' => $methodA, 'country_id' => null]);

        $this->delete(route('patent.teams.destroy', $teamId))->assertRedirect();
        $this->assertDatabaseMissing('pt_teams', ['id' => $teamId]);
        $this->assertSame(0, DB::table('pt_team_users')->where('team_id', $teamId)->count());
        $this->assertSame(0, DB::table('pt_team_filters')->where('team_id', $teamId)->count());
    }

    private function procedure(string $label): int
    {
        return (int) DB::table('pt_procedures')->insertGetId([
            'procedure_name' => $this->uniqueRef($label), 'table_type' => 'pt_patent_tkts', 'added_by' => $this->user->id,
        ]);
    }
}
