<?php

namespace Modules\Patent\Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Modules\Patent\Tests\Concerns\RollsBackDatabase;
use Tests\TestCase;

/**
 * Dashboard, staff work and search pages, after moving their queries into
 * DashboardService / StaffWorkService / SearchService. Everything runs inside a rolled-back transaction.
 */
class DashboardStaffWorkSearchTest extends TestCase
{
    use RollsBackDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->beginRolledBackTransaction(['pt_patent_tkts', 'pt_country_details_tkts', 'pt_country_fks', 'pt_countries', 'pt_methodes',
            'pt_country_deadlines', 'pt_method_deadline_fks', 'pt_teams', 'pt_team_users', 'pt_team_filters', 'users']);
        config(['access_control.enabled' => false]);

        $this->user = $this->makeUser();
        $this->actingAs($this->user)->withSession(['patent_locale' => 'en']);
    }

    protected function tearDown(): void
    {
        $this->rollBackTransaction();
        parent::tearDown();
    }

    public function test_manager_dashboard_and_stats_show_counts(): void
    {
        $this->makePatent($this->uniqueRef('DSH'));
        $patents = DB::table('pt_patent_tkts')->count();

        $this->get(route('patent.dashboard'))->assertOk()
            ->assertViewIs('patent::dashboard')
            ->assertViewHas('ticketsCount', $patents);

        $this->getJson(route('patent.dashboard.stats'))->assertOk()
            ->assertJsonStructure(['counts' => ['patent_tickets', 'clients', 'applicants', 'associates'], 'chartData' => ['Patents', 'Designs']])
            ->assertJsonPath('counts.patent_tickets', $patents);
    }

    public function test_team_user_without_a_team_sees_the_no_team_page(): void
    {
        $this->actingAs($this->makeUser(['role_id' => 9]))
            ->get(route('patent.dashboard'))->assertOk()
            ->assertViewIs('patent::no-team');
    }

    public function test_team_user_sees_the_deadlines_and_applications_of_the_team_scope(): void
    {
        $teamUser = $this->makeUser(['role_id' => 9]);
        $countryId = $this->makeCountry('Dashland');
        $methodId = $this->makeMethod($this->uniqueRef('DashMethod'), 1);
        DB::table('pt_country_deadlines')->insert(['country_id' => $countryId, 'methode_id' => $methodId, 'deadline_value' => '15 days']);

        $ref = $this->uniqueRef('TEAM');
        $patentId = $this->makePatent($ref);
        $detailId = $this->makeCountryDetail($patentId, $countryId, ['methode_id' => $methodId]);
        DB::table('pt_method_deadline_fks')->insert([
            'table_id' => $detailId, 'table_type' => 'pt_country_details_tkts', 'method_id' => $methodId, 'country_id' => $countryId,
            'date_type' => 'manual', 'date' => '2026-01-01', 'is_done' => 0, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $teamId = (int) DB::table('pt_teams')->insertGetId(['name' => $this->uniqueRef('Team'), 'table_type' => 'pt_patent_tkts', 'created_by' => $this->user->id]);
        DB::table('pt_team_users')->insert(['team_id' => $teamId, 'user_id' => $teamUser->id]);
        DB::table('pt_team_filters')->insert(['team_id' => $teamId, 'method_id' => $methodId, 'country_id' => $countryId]);

        $this->actingAs($teamUser)
            ->get(route('patent.dashboard', ['aipt_ref' => $ref]))->assertOk()
            ->assertViewIs('patent::dashboard2')
            ->assertViewHas('results', fn ($results) => count($results) === 1
                && $results[0]['deadline_date'] === '2026-01-16'
                && $results[0]['deadline_value'] === '15 days'
                && $results[0]['country'] === 'Dashland')
            ->assertViewHas('applications', fn ($applications) => $applications->contains('id', $patentId));
    }

    public function test_staff_work_counts_patents_per_staff_member(): void
    {
        $staff = $this->makeUser(['role_id' => 9, 'name' => 'Staff Member']);
        $this->makePatent($this->uniqueRef('STF'), ['added_by' => $staff->id]);

        $hasStaffRow = function ($stats) use ($staff) {
            $row = $stats->firstWhere('user_id', $staff->id);

            return $row && (int) $row->total_tickets === 1 && (int) $row->adds_today === 1;
        };

        $this->get(route('patent.staff-work'))->assertOk()->assertViewHas('staffStats', $hasStaffRow);
        $this->get(route('patent.staff-work', ['today' => 1]))->assertOk()->assertViewHas('staffStats', $hasStaffRow);

        $this->get(route('patent.staff.work.pdf'))->assertOk()->assertHeader('content-type', 'application/pdf');
    }

    public function test_search_without_filters_shows_no_results(): void
    {
        $this->get(route('patent.search'))->assertOk()->assertViewMissing('results');
    }

    public function test_search_by_reference_country_and_free_text(): void
    {
        $countryId = $this->makeCountry('Searchland');
        $ref = $this->uniqueRef('SRCH');
        $patentId = $this->makePatent($ref);
        $this->makeCountryDetail($patentId, $countryId, ['aipt_ref' => $ref, 'filing_no' => 'SRCH/1']);
        DB::table('pt_country_fks')->insert(['table_id' => $patentId, 'table_type' => 'pt_patent_tkts', 'country_id' => $countryId]);

        $this->get(route('patent.search', ['aipt_ref' => $ref]))->assertOk()
            ->assertViewHas('results', fn ($results) => $results->total() === 1 && $results->first()->filing_no === 'SRCH/1')
            ->assertSessionHas('patent_search_ids', [$patentId]);

        $this->get(route('patent.search', ['country_id' => $countryId]))->assertOk()
            ->assertViewHas('results', fn ($results) => $results->total() === 1 && $results->first()->country_name === 'Searchland');

        // A country without patents gives an empty page, not an error
        $this->get(route('patent.search', ['country_id' => $this->makeCountry('Emptyland')]))->assertOk()
            ->assertViewHas('results', fn ($results) => $results->total() === 0)
            ->assertSessionHas('patent_search_ids', []);

        $this->get(route('patent.search', ['search' => $ref]))->assertOk()
            ->assertViewHas('results', fn ($results) => collect($results->items())->contains('id', $patentId));

        $this->get(route('patent.search.export.excel', ['aipt_ref' => $ref]))->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }
}
