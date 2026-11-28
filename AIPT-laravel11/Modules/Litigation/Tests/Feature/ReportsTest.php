<?php

namespace Modules\Litigation\Tests\Feature;

use Illuminate\Support\Facades\DB;
use Modules\Litigation\Entities\LiCaseNote;
use Modules\Litigation\Entities\LiCases;
use Modules\Litigation\Entities\LiClient;
use Modules\Litigation\Entities\LiCountry;
use Modules\Litigation\Entities\LiDocument;
use Modules\Litigation\Entities\LiProcedure;
use Modules\Litigation\Tests\LitigationTestCase;

class ReportsTest extends LitigationTestCase
{
    public function test_cases_report_filters_by_client(): void
    {
        $client = LiClient::factory()->create();
        LiCases::factory()->create(['client_id' => $client->id, 'title' => 'Client Case']);
        LiCases::factory()->create(['client_id' => LiClient::factory()->create()->id, 'title' => 'Other Case']);
        $user = $this->userWith('litigation-reports-cases-select', 'litigation-reports-cases-result');

        $this->actingAs($user)->get(route('litigation.cases.select'))->assertOk();

        $response = $this->actingAs($user)
            ->get(route('litigation.cases.reportresult', $this->casesReportForm(['clients' => $client->id])))
            ->assertOk()
            ->assertViewHas('count', 1);
        $this->assertSame(['Client Case'], $response->viewData('cases')->pluck('title')->all());
    }

    public function test_cases_report_searches_by_title(): void
    {
        LiCases::factory()->create(['title' => 'Searchable Unique Title']);

        $this->actingAs($this->userWith('litigation-reports-cases-result'))
            ->get(route('litigation.cases.reportresult', $this->casesReportForm(['search' => 'Searchable Unique', 'type' => 1])))
            ->assertOk()
            ->assertViewHas('count', 1);
    }

    public function test_cases_report_needs_permission(): void
    {
        $user = $this->userWith('litigation-cases-list');

        $this->actingAs($user)->get(route('litigation.cases.select'))->assertForbidden();
        $this->actingAs($user)->get(route('litigation.cases.reportresult', $this->casesReportForm()))->assertForbidden();
    }

    public function test_procedure_report_lists_cases_with_a_pending_procedure(): void
    {
        $procedure = LiProcedure::factory()->create();
        LiCases::factory()->withProcedure($procedure->id)->create(['title' => 'Pending Procedure Case']);
        LiCases::factory()->create(['title' => 'No Procedure Case', 'procedure_id' => null]);
        $user = $this->userWith('litigation-reports-procedure-request', 'litigation-reports-procedure-report');

        $this->actingAs($user)->get(route('litigation.reports.procedure.request_report'))->assertOk();

        $response = $this->actingAs($user)
            ->get(route('litigation.reports.procedure.report', ['procedures' => $procedure->id]))
            ->assertOk();
        $this->assertSame(['Pending Procedure Case'], collect($response->viewData('cases')->items())->pluck('title')->all());
    }

    public function test_procedure_report_needs_permission(): void
    {
        $user = $this->userWith('litigation-cases-list');

        $this->actingAs($user)->get(route('litigation.reports.procedure.request_report'))->assertForbidden();
        $this->actingAs($user)->get(route('litigation.reports.procedure.report'))->assertForbidden();
    }

    public function test_procedure_done_clears_the_procedure_and_logs_it(): void
    {
        $procedure = LiProcedure::factory()->create(['procedure_name' => 'File appeal']);
        $case = LiCases::factory()->withProcedure($procedure->id)->create();

        $this->actingAs($this->userWith('litigation-reports-procedure-done'))
            ->post(route('litigation.reports.procedure.done', $case->id))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('li_cases', ['id' => $case->id, 'procedure_id' => null]);
        $this->assertTrue(LiCaseNote::where('case_id', $case->id)->where('note', 'like', '%File appeal%')->exists());
        $this->assertDatabaseHas('li_case_audit_logs', ['case_id' => $case->id, 'action' => 'procedure_completed']);
    }

    public function test_procedure_done_on_a_missing_case_reports_an_error(): void
    {
        $this->actingAs($this->userWith('litigation-reports-procedure-done'))
            ->post(route('litigation.reports.procedure.done', 999999999))
            ->assertRedirect()
            ->assertSessionHas('error', 'Case not found');
    }

    public function test_procedure_done_needs_permission(): void
    {
        $procedure = LiProcedure::factory()->create();
        $case = LiCases::factory()->withProcedure($procedure->id)->create();

        $this->actingAs($this->userWith('litigation-cases-edit'))
            ->post(route('litigation.reports.procedure.done', $case->id))
            ->assertForbidden();

        $this->assertDatabaseHas('li_cases', ['id' => $case->id, 'procedure_id' => $procedure->id]);
    }

    public function test_statistics_page_renders_the_summary(): void
    {
        $case = LiCases::factory()->create();
        LiDocument::factory()->create(['case_id' => $case->id]);
        LiDocument::factory()->deleted()->create(['case_id' => $case->id]);

        $response = $this->actingAs($this->userWith('litigation-dashboard-view'))
            ->get(route('litigation.reports.statistics'))
            ->assertOk();

        // The controller swallows errors and renders an empty summary, so check it was really built.
        $summary = $response->viewData('summary');
        $this->assertArrayHasKey('totalDocuments', $summary);
        // Deleted documents are still counted, as before soft deletes were introduced.
        $this->assertSame(LiDocument::withTrashed()->count(), $summary['totalDocuments']);
    }

    public function test_statistics_needs_permission(): void
    {
        $this->actingAs($this->userWith('litigation-cases-list'))
            ->get(route('litigation.reports.statistics'))
            ->assertForbidden();
    }

    public function test_trademark_report_request_page(): void
    {
        $this->actingAs($this->userWith('litigation-reports-tm-request'))
            ->get(route('litigation.reports.tmsearch.request_report'))
            ->assertOk();

        $this->actingAs($this->userWith('litigation-cases-list'))
            ->get(route('litigation.reports.tmsearch.request_report'))
            ->assertForbidden();
    }

    /** Same fields the cases report form submits (unused selects are sent as 0). */

    public function test_pt_report_works_without_a_country(): void
    {
        $this->makePatentTicket('PT-NOCOUNTRY-1', 'Widget Patent');

        $this->actingAs($this->userWith('litigation-reports-pt-report'))
            ->get(route('litigation.reports.ptsearch.report', ['search' => 'PT-NOCOUNTRY-1', 'countries' => 0]))
            ->assertOk()
            ->assertViewHas('countries', null)
            ->assertSee('Widget Patent');
    }

    public function test_pt_report_works_with_a_country(): void
    {
        $this->makePatentTicket('PT-COUNTRY-1', 'Gadget Patent');
        $countryId = DB::table('pt_countries')->insertGetId([
            'name' => 'Patentland '.uniqid(), 'code' => 'PL', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $name = DB::table('pt_countries')->where('id', $countryId)->value('name');

        $this->actingAs($this->userWith('litigation-reports-pt-report'))
            ->get(route('litigation.reports.ptsearch.report', ['search' => 'PT-COUNTRY-1', 'countries' => $countryId]))
            ->assertOk()
            ->assertViewHas('countries', $name)
            ->assertSee('Gadget Patent');
    }

    public function test_pt_report_with_an_unknown_country_still_works(): void
    {
        $this->actingAs($this->userWith('litigation-reports-pt-report'))
            ->get(route('litigation.reports.ptsearch.report', ['search' => 'x', 'countries' => 999999999]))
            ->assertOk()
            ->assertViewHas('countries', null);
    }

    public function test_pt_report_needs_permission(): void
    {
        $this->actingAs($this->userWith())
            ->get(route('litigation.reports.ptsearch.report', ['search' => 'x']))
            ->assertForbidden();
    }

    private function makePatentTicket(string $ref, string $title): void
    {
        DB::table('pt_patent_tkts')->insert([
            'aipt_ref' => $ref, 'application_title' => $title, 'route' => 1, 'application_status' => 1,
            'created_at' => now(), 'updated_at' => now(),
        ]);

    }

    private function casesReportForm(array $overrides = []): array
    {
        return array_merge(['search' => null, 'type' => 1, 'methodes' => 0, 'countries' => 0, 'clients' => 0, 'users' => 0], $overrides);
    }
}
