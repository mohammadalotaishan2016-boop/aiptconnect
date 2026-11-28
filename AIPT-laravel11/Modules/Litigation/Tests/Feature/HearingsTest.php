<?php

namespace Modules\Litigation\Tests\Feature;

use Modules\Litigation\Entities\LiCases;
use Modules\Litigation\Entities\LiClient;
use Modules\Litigation\Entities\LiCountry;
use Modules\Litigation\Entities\LiMethode;
use Modules\Litigation\Entities\LiCourtHearing;
use Modules\Litigation\Entities\LiProcedure;
use Modules\Litigation\Tests\LitigationTestCase;

class HearingsTest extends LitigationTestCase
{
    public function test_index_lists_the_case_hearings(): void
    {
        $case = LiCases::factory()->create();
        LiCourtHearing::factory()->create(['case_id' => $case->id, 'court_name' => 'Cairo Economic Court']);

        $this->actingAs($this->userWith('litigation-hearings-list'))
            ->get(route('litigation.hearing.index', $case->id))
            ->assertOk()
            ->assertSee('Cairo Economic Court');
    }

    public function test_index_needs_permission(): void
    {
        $case = LiCases::factory()->create();

        $this->actingAs($this->userWith())
            ->get(route('litigation.hearing.index', $case->id))
            ->assertForbidden();
    }

    public function test_store_creates_a_hearing(): void
    {
        $case = LiCases::factory()->create();
        $user = $this->userWith('litigation-hearings-create');

        $this->actingAs($user)
            ->post(route('litigation.hearing.store'), [
                'id' => $case->id,
                'hearing_date' => '2030-05-01',
                'court_name' => 'Court A',
                'judge_name' => 'Judge B',
                'type' => 'Scheduled',
                'notes' => 'bring originals',
            ])
            ->assertRedirect(route('litigation.hearing.index', ['id' => $case->id]));

        $this->assertDatabaseHas('li_court_hearings', [
            'case_id' => $case->id, 'court_name' => 'Court A', 'status' => 'Scheduled',
            'added_by' => $user->id, 'completed_at' => null,
        ]);
    }

    public function test_store_requires_a_hearing_date(): void
    {
        $case = LiCases::factory()->create();

        $this->actingAs($this->userWith('litigation-hearings-create'))
            ->post(route('litigation.hearing.store'), ['id' => $case->id, 'court_name' => 'Court A', 'type' => 'Scheduled'])
            ->assertSessionHasErrors('hearing_date');

        $this->assertDatabaseMissing('li_court_hearings', ['case_id' => $case->id]);
    }

    public function test_store_needs_permission(): void
    {
        $case = LiCases::factory()->create();

        $this->actingAs($this->userWith('litigation-hearings-list'))
            ->post(route('litigation.hearing.store'), ['id' => $case->id, 'hearing_date' => '2030-05-01', 'type' => 'Scheduled'])
            ->assertForbidden();
    }

    public function test_update_changing_the_date_adds_a_case_note(): void
    {
        $hearing = LiCourtHearing::factory()->create(['hearing_date' => '2030-01-01 00:00:00']);

        $this->actingAs($this->userWith('litigation-hearings-edit'))
            ->put(route('litigation.hearing.update', $hearing->id), [
                'id' => $hearing->case_id,
                'hearing_date' => '2030-02-02',
                'court_name' => 'Moved Court',
                'type' => 'Rescheduled',
            ])
            ->assertRedirect(route('litigation.hearing.index', ['id' => $hearing->case_id]));

        $this->assertDatabaseHas('li_court_hearings', ['id' => $hearing->id, 'court_name' => 'Moved Court', 'status' => 'Rescheduled']);
        $this->assertDatabaseHas('li_case_note', ['case_id' => $hearing->case_id]);
    }

    public function test_updating_a_hearing_does_not_mark_it_done(): void
    {
        $hearing = LiCourtHearing::factory()->create();

        $this->actingAs($this->userWith('litigation-hearings-edit'))
            ->put(route('litigation.hearing.update', $hearing->id), [
                'id' => $hearing->case_id,
                'hearing_date' => $hearing->hearing_date,
                'court_name' => 'Edited',
                'type' => 'Scheduled',
            ]);

        $this->assertDatabaseHas('li_court_hearings', ['id' => $hearing->id, 'court_name' => 'Edited', 'completed_at' => null]);
    }

    public function test_update_needs_permission(): void
    {
        $hearing = LiCourtHearing::factory()->create(['court_name' => 'Original']);

        $this->actingAs($this->userWith('litigation-hearings-list'))
            ->put(route('litigation.hearing.update', $hearing->id), ['id' => $hearing->case_id, 'court_name' => 'Changed'])
            ->assertForbidden();

        $this->assertDatabaseHas('li_court_hearings', ['id' => $hearing->id, 'court_name' => 'Original']);
    }

    public function test_done_marks_the_hearing_completed(): void
    {
        $hearing = LiCourtHearing::factory()->create();
        $user = $this->userWith('litigation-hearings-done');

        $this->actingAs($user)
            ->post(route('litigation.hearing.done', ['id' => $hearing->id, 'case_id' => $hearing->case_id]))
            ->assertRedirect()
            ->assertSessionHas('success', 'court hearing marked as done successfully');

        $this->assertDatabaseHas('li_court_hearings', ['id' => $hearing->id, 'completed_by' => $user->id]);
        $this->assertNotNull(LiCourtHearing::find($hearing->id)->completed_at);
        $this->assertDatabaseHas('li_case_note', ['case_id' => $hearing->case_id]);
    }

    public function test_done_does_not_overwrite_an_earlier_completion(): void
    {
        $first = $this->userWith();
        $hearing = LiCourtHearing::factory()->completed($first->id)->create(['completed_at' => '2030-01-01 10:00:00']);

        $this->actingAs($this->userWith('litigation-hearings-done'))
            ->post(route('litigation.hearing.done', ['id' => $hearing->id, 'case_id' => $hearing->case_id]));

        $this->assertDatabaseHas('li_court_hearings', [
            'id' => $hearing->id, 'completed_by' => $first->id, 'completed_at' => '2030-01-01 10:00:00',
        ]);
    }

    public function test_done_needs_permission(): void
    {
        $hearing = LiCourtHearing::factory()->create();

        $this->actingAs($this->userWith('litigation-hearings-edit'))
            ->post(route('litigation.hearing.done', ['id' => $hearing->id, 'case_id' => $hearing->case_id]))
            ->assertForbidden();

        $this->assertDatabaseHas('li_court_hearings', ['id' => $hearing->id, 'completed_at' => null]);
    }

    public function test_destroy_deletes_the_hearing(): void
    {
        $hearing = LiCourtHearing::factory()->create();

        $this->actingAs($this->userWith('litigation-hearings-delete'))
            ->delete(route('litigation.hearing.delete', $hearing->id))
            ->assertRedirect();

        $this->assertDatabaseMissing('li_court_hearings', ['id' => $hearing->id]);
    }

    public function test_destroy_needs_permission(): void
    {
        $hearing = LiCourtHearing::factory()->create();

        $this->actingAs($this->userWith('litigation-hearings-edit'))
            ->delete(route('litigation.hearing.delete', $hearing->id))
            ->assertForbidden();

        $this->assertDatabaseHas('li_court_hearings', ['id' => $hearing->id]);
    }

    public function test_deadlines_list_pending_hearings_only(): void
    {
        $procedure = LiProcedure::factory()->create();
        $case = LiCases::factory()->withProcedure($procedure->id)->create();
        LiCourtHearing::factory()->create(['case_id' => $case->id, 'court_name' => 'Pending Court']);
        LiCourtHearing::factory()->completed()->create(['case_id' => $case->id, 'court_name' => 'Finished Court']);
        LiCourtHearing::factory()->create(['case_id' => $case->id, 'court_name' => 'Closed Court', 'status' => 'Completed']);

        $response = $this->actingAs($this->userWith('litigation-deadlines-list'))
            ->get(route('litigation.hearing.deadlines.index'))
            ->assertOk();

        $names = $response->viewData('deadlines')->pluck('court_name')->all();
        $this->assertContains('Pending Court', $names);
        $this->assertNotContains('Finished Court', $names);
        $this->assertNotContains('Closed Court', $names);
    }

    public function test_deadlines_need_permission(): void
    {
        $this->actingAs($this->userWith('litigation-hearings-list'))
            ->get(route('litigation.hearing.deadlines.index'))
            ->assertForbidden();
    }

    public function test_deadlines_report_pages(): void
    {
        $case = LiCases::factory()->create([
            'title' => 'Deadline Report Case',
            'client_id' => LiClient::factory()->create()->id,
            'country_id' => LiCountry::factory()->create()->id,
            'methode_id' => LiMethode::factory()->create()->id,
            'attorney_id' => $this->userWith()->id,
        ]);
        LiCourtHearing::factory()->create(['case_id' => $case->id]);
        $user = $this->userWith('litigation-deadlines-report-index', 'litigation-deadlines-report-result');

        $this->actingAs($user)->get(route('litigation.hearing.report_deadlines.index'))->assertOk();

        $this->actingAs($user)
            ->get(route('litigation.hearing.report_deadlines_result.index', $this->deadlinesReportForm('Deadline Report')))
            ->assertOk()
            ->assertViewHas('count', 1);
    }

    public function test_deadlines_report_handles_a_case_without_client_or_country(): void
    {
        $case = LiCases::factory()->create(['title' => 'Bare Deadline Case']);
        LiCourtHearing::factory()->create(['case_id' => $case->id]);

        $this->actingAs($this->userWith('litigation-deadlines-report-result'))
            ->get(route('litigation.hearing.report_deadlines_result.index', $this->deadlinesReportForm('Bare Deadline')))
            ->assertOk();
    }

    public function test_deadlines_report_rows_keep_the_case_id_and_name_the_hearing_separately(): void
    {
        $case = LiCases::factory()->create(['title' => 'Id Collision Case']);
        $first = LiCourtHearing::factory()->create(['case_id' => $case->id, 'court_name' => 'First Court']);
        $second = LiCourtHearing::factory()->create(['case_id' => $case->id, 'court_name' => 'Second Court']);

        $rows = $this->actingAs($this->userWith('litigation-deadlines-report-result'))
            ->get(route('litigation.hearing.report_deadlines_result.index', $this->deadlinesReportForm('Id Collision')))
            ->assertOk()
            ->assertViewHas('count', 2)
            ->viewData('cases');

        // Two hearings have two different ids, so at least one differs from the case id;
        // before the fix that hearing id replaced the case id on its row.
        $this->assertSame([$case->id, $case->id], $rows->pluck('id')->map(fn ($id) => (int) $id)->all());
        $this->assertEqualsCanonicalizing([$first->id, $second->id], $rows->pluck('hearing_id')->map(fn ($id) => (int) $id)->all());
        $this->assertEqualsCanonicalizing(['First Court', 'Second Court'], $rows->pluck('court_name')->all());
        $this->assertSame(['Open', 'Open'], $rows->pluck('status')->all());
    }

    public function test_deadlines_report_keeps_the_id_of_a_case_without_hearings(): void
    {
        $case = LiCases::factory()->create(['title' => 'No Hearing Case']);

        $rows = $this->actingAs($this->userWith('litigation-deadlines-report-result'))
            ->get(route('litigation.hearing.report_deadlines_result.index', $this->deadlinesReportForm('No Hearing Case')))
            ->assertOk()
            ->viewData('cases');

        $this->assertSame([$case->id], $rows->pluck('id')->map(fn ($id) => (int) $id)->all());
        $this->assertNull($rows->first()->hearing_id);
    }

    public function test_deadlines_report_with_an_unknown_country_does_not_crash(): void
    {
        $user = $this->userWith('litigation-deadlines-report-result');

        // With a search (first branch) and without one (second branch).
        $this->actingAs($user)
            ->get(route('litigation.hearing.report_deadlines_result.index', ['countries' => 999999999] + $this->deadlinesReportForm('anything')))
            ->assertOk()
            ->assertViewHas('countries', null);

        $this->actingAs($user)
            ->get(route('litigation.hearing.report_deadlines_result.index', ['countries' => 999999999, 'methodes' => 0, 'clients' => 0, 'users' => 0]))
            ->assertOk()
            ->assertViewHas('countries', null);
    }

    public function test_deadlines_report_names_a_known_country(): void
    {
        $country = LiCountry::factory()->create();
        $case = LiCases::factory()->create(['title' => 'Country Deadline Case', 'country_id' => $country->id]);
        LiCourtHearing::factory()->create(['case_id' => $case->id]);

        $this->actingAs($this->userWith('litigation-deadlines-report-result'))
            ->get(route('litigation.hearing.report_deadlines_result.index', ['countries' => $country->id] + $this->deadlinesReportForm('Country Deadline')))
            ->assertOk()
            ->assertViewHas('countries', $country->name)
            ->assertViewHas('count', 1);
    }

    public function test_deadlines_report_filters_by_creation_date(): void
    {
        $case = LiCases::factory()->create(['title' => 'Created Filter Case']);
        LiCourtHearing::factory()->create(['case_id' => $case->id]);

        // created_at exists on both joined tables; the filter must name the case's column.
        $rows = $this->actingAs($this->userWith('litigation-deadlines-report-result'))
            ->get(route('litigation.hearing.report_deadlines_result.index', [
                'countries' => 0, 'methodes' => 0, 'clients' => 0, 'users' => 0,
                'starts_create_at' => now()->subDay()->toDateString(),
                'ends_create_at' => now()->addDay()->toDateString(),
            ]))
            ->assertOk()
            ->viewData('cases');

        $this->assertContains($case->id, $rows->pluck('id')->map(fn ($id) => (int) $id)->all());
    }

    /** Same fields the report form submits (unused selects are sent as 0). */
    private function deadlinesReportForm(string $search): array
    {
        return ['search' => $search, 'type' => 1, 'methodes' => 0, 'countries' => 0, 'clients' => 0, 'users' => 0];
    }

    public function test_deadlines_report_needs_permission(): void
    {
        $user = $this->userWith('litigation-deadlines-list');

        $this->actingAs($user)->get(route('litigation.hearing.report_deadlines.index'))->assertForbidden();
        $this->actingAs($user)->get(route('litigation.hearing.report_deadlines_result.index'))->assertForbidden();
    }
}
