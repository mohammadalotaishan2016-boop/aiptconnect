<?php

namespace Modules\Litigation\Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Modules\Litigation\Entities\LiCases;
use Modules\Litigation\Entities\LiClient;
use Modules\Litigation\Entities\LiCountry;
use Modules\Litigation\Entities\LiCourtHearing;
use Modules\Litigation\Entities\LiMethode;
use Modules\Litigation\Entities\LiProcedure;
use Modules\Litigation\Tests\LitigationTestCase;

/**
 * SCRUM-59: the filters of the four Litigation reports, pinned on the code BEFORE they are moved into one place:
 * cases (/reportresult), deadlines (/deadlines-report-result), procedures (/procedure_report) and opponent trademarks.
 * Every row created here has the marker in its title / name, and the results are read through it.
 *
 * Two deadlines report cases failed before the refactor (500) and are covered since: the country filter without a search,
 * and the creation date range.
 *
 * Fixed after the refactor (see "all reports" below): a date range keeps its last day, and the page links keep the filters.
 */
class ReportFiltersTest extends LitigationTestCase
{
    private string $marker;

    protected function setUp(): void
    {
        parent::setUp();
        $this->marker = 'RF' . uniqid();
    }

    // ---- cases report: ReportsController::result ----

    public function test_cases_report_filters_by_country_status_client_and_attorney(): void
    {
        foreach ($this->idFilters() as $field => [$column, $make]) {
            $hit = $make();
            $this->makeCase("$field-hit", [$column => $hit]);
            $this->makeCase("$field-miss", [$column => $make()]);

            $this->assertSame(["$field-hit"], $this->names($this->casesReport([$field => $hit])), "filter $field");
        }
    }

    public function test_cases_report_filters_by_filing_and_creation_date(): void
    {
        $this->makeCase('in', ['filing_date' => '2021-06-15', 'created_at' => '2021-06-15 10:00:00']);
        $this->makeCase('out', ['filing_date' => '2019-06-15', 'created_at' => '2019-06-15 10:00:00']);

        $this->assertSame(['in'], $this->names($this->casesReport(['starts_at' => '2021-01-01', 'ends_at' => '2021-12-31'])));
        $this->assertSame(['in'], $this->names($this->casesReport(['starts_create_at' => '2021-01-01', 'ends_create_at' => '2021-12-31'])));
    }

    public function test_cases_report_searches_by_title_aiptref_and_case_number(): void
    {
        $this->makeCase('hit', ['aiptref' => "{$this->marker}-REF", 'case_number' => "{$this->marker}-NUM"]);
        $this->makeCase('miss');

        $this->assertSame(['hit'], $this->names($this->casesReport(['search' => "{$this->marker}-hit", 'type' => 1])));
        $this->assertSame(['hit'], $this->names($this->casesReport(['search' => "{$this->marker}-REF", 'type' => 2])));
        $this->assertSame(['hit'], $this->names($this->casesReport(['search' => "{$this->marker}-NUM", 'type' => 3])));
    }

    public function test_cases_report_does_not_search_without_a_type(): void
    {
        $this->makeCase('a');
        $this->makeCase('b');

        $form = $this->reportForm(['search' => "{$this->marker}-a"]);
        unset($form['type']);
        $response = $this->actingAs($this->userWith('litigation-reports-cases-result'))
            ->get(route('litigation.cases.reportresult', $form))->assertOk();

        $this->assertSame(['a', 'b'], $this->names($response));
    }

    public function test_cases_report_without_filters_lists_every_case_and_names_the_country(): void
    {
        $country = LiCountry::factory()->create();
        $this->makeCase('a', ['country_id' => $country->id]);
        $this->makeCase('b');

        $this->assertSame(['a', 'b'], $this->names($this->casesReport()));
        $this->casesReport(['countries' => $country->id])->assertViewHas('countries', $country->name);
    }

    // ---- deadlines report: HearingsController::result ----

    public function test_deadlines_report_filters_by_status_client_and_attorney(): void
    {
        foreach ($this->idFilters(['countries']) as $field => [$column, $make]) {
            $hit = $make();
            $this->makeCase("$field-hit", [$column => $hit]);
            $this->makeCase("$field-miss", [$column => $make()]);

            $this->assertSame(["$field-hit"], $this->names($this->deadlinesReport([$field => $hit])), "filter $field");
        }
    }

    public function test_deadlines_report_filters_by_country_with_a_search_and_names_it(): void
    {
        $country = LiCountry::factory()->create();
        $this->makeCase('hit', ['country_id' => $country->id]);
        $this->makeCase('miss', ['country_id' => LiCountry::factory()->create()->id]);

        $response = $this->deadlinesReport(['search' => $this->marker, 'type' => 1, 'countries' => $country->id]);

        $this->assertSame(['hit'], $this->names($response));
        $response->assertViewHas('countries', $country->name);
    }

    public function test_deadlines_report_filters_by_filing_date_and_searches(): void
    {
        $this->makeCase('in', ['filing_date' => '2021-06-15', 'aiptref' => "{$this->marker}-REF", 'case_number' => "{$this->marker}-NUM"]);
        $this->makeCase('out', ['filing_date' => '2019-06-15']);

        $this->assertSame(['in'], $this->names($this->deadlinesReport(['starts_at' => '2021-01-01', 'ends_at' => '2021-12-31'])));
        $this->assertSame(['in'], $this->names($this->deadlinesReport(['search' => "{$this->marker}-in", 'type' => 1])));
        $this->assertSame(['in'], $this->names($this->deadlinesReport(['search' => "{$this->marker}-REF", 'type' => 2])));
        $this->assertSame(['in'], $this->names($this->deadlinesReport(['search' => "{$this->marker}-NUM", 'type' => 3])));
    }

    public function test_deadlines_report_has_one_row_per_hearing(): void
    {
        $case = $this->makeCase('two-hearings');
        foreach (['2030-01-10', '2030-02-10'] as $date) {
            LiCourtHearing::factory()->create(['case_id' => $case, 'hearing_date' => $date]);
        }

        $response = $this->deadlinesReport(['search' => "{$this->marker}-two-hearings", 'type' => 1]);

        $this->assertSame(['two-hearings', 'two-hearings'], $this->names($response));
        $response->assertViewHas('count', 2);
    }

    /** failed before SCRUM-59: the label was read from `countries` with an li_countries id (500 "Undefined array key 0") */
    public function test_deadlines_report_filters_by_country_without_a_search_and_names_it(): void
    {
        $country = LiCountry::factory()->create();
        $this->makeCase('hit', ['country_id' => $country->id]);
        $this->makeCase('miss', ['country_id' => LiCountry::factory()->create()->id]);

        $response = $this->deadlinesReport(['countries' => $country->id]);

        $this->assertSame(['hit'], $this->names($response));
        $response->assertViewHas('countries', $country->name);
    }

    /** failed before SCRUM-59: `created_at` was ambiguous once li_court_hearings is joined (500, SQLSTATE 1052) */
    public function test_deadlines_report_filters_by_creation_date(): void
    {
        $this->makeCase('in', ['created_at' => '2021-06-15 10:00:00']);
        $this->makeCase('out', ['created_at' => '2019-06-15 10:00:00']);

        $this->assertSame(['in'], $this->names($this->deadlinesReport(['starts_create_at' => '2021-01-01', 'ends_create_at' => '2021-12-31'])));
    }

    // ---- procedure report: ReportsController::procedure_report ----

    public function test_procedure_report_filters_by_country_status_client_attorney_and_procedure(): void
    {
        $filters = $this->idFilters() + ['procedures' => ['procedure_id', fn () => LiProcedure::factory()->create()->id]];
        foreach ($filters as $field => [$column, $make]) {
            $hit = $make();
            $this->makeProcedureCase("$field-hit", [$column => $hit]);
            $this->makeProcedureCase("$field-miss", [$column => $make()]);

            $this->assertSame(["$field-hit"], $this->names($this->procedureReport([$field => $hit])), "filter $field");
        }
    }

    public function test_procedure_report_filters_by_next_procedure_date_and_creation_date(): void
    {
        $this->makeProcedureCase('in', ['next_procedure_date' => '2031-06-15 09:00:00', 'created_at' => '2021-06-15 10:00:00']);
        $this->makeProcedureCase('out', ['next_procedure_date' => '2035-06-15 09:00:00', 'created_at' => '2019-06-15 10:00:00']);

        $this->assertSame(['in'], $this->names($this->procedureReport(['starts_at' => '2031-01-01', 'ends_at' => '2031-12-31'])));
        $this->assertSame(['in'], $this->names($this->procedureReport(['starts_create_at' => '2021-01-01', 'ends_create_at' => '2021-12-31'])));
    }

    public function test_procedure_report_searches_and_uses_the_title_without_a_type(): void
    {
        $this->makeProcedureCase('hit', ['aiptref' => "{$this->marker}-REF", 'case_number' => "{$this->marker}-NUM"]);
        $this->makeProcedureCase('miss');

        $this->assertSame(['hit'], $this->names($this->procedureReport(['search' => "{$this->marker}-hit"])));
        $this->assertSame(['hit'], $this->names($this->procedureReport(['search' => "{$this->marker}-REF", 'type' => 2])));
        $this->assertSame(['hit'], $this->names($this->procedureReport(['search' => "{$this->marker}-NUM", 'type' => 3])));
    }

    // ---- opponent trademarks report: OpponentTrademarkController::reportResult ----

    public function test_opponent_report_takes_the_country_from_the_case_or_from_the_trademark(): void
    {
        $country = LiCountry::factory()->create();
        $case = $this->makeCase('case', ['country_id' => $country->id]);
        $this->makeOpponent('via-case', ['case_id' => $case]);
        $this->makeOpponent('own', ['country_id' => $country->id]);
        $this->makeOpponent('miss', ['country_id' => LiCountry::factory()->create()->id]);

        $this->assertSame(['own', 'via-case'], $this->names($this->opponentReport(['countries' => $country->id]), 'trademarks', 'opponent_name'));
    }

    public function test_opponent_report_filters_by_status_client_attorney_procedure_and_case(): void
    {
        $filters = [
            'methodes' => ['methode_id', fn () => LiMethode::factory()->create()->id],
            'clients' => ['client_id', fn () => LiClient::factory()->create()->id],
            'users' => ['assigned_to', fn () => $this->userWith()->id],
            'procedures' => ['procedure_id', fn () => LiProcedure::factory()->create()->id],
            'cases' => ['case_id', fn () => $this->makeCase('owner-' . uniqid())],
        ];
        foreach ($filters as $field => [$column, $make]) {
            $hit = $make();
            $this->makeOpponent("$field-hit", [$column => $hit]);
            $this->makeOpponent("$field-miss", [$column => $make()]);

            $this->assertSame(["$field-hit"], $this->names($this->opponentReport([$field => $hit]), 'trademarks', 'opponent_name'), "filter $field");
        }
    }

    public function test_opponent_report_filters_by_dates_and_searches(): void
    {
        $this->makeOpponent('in', ['filing_date' => '2021-06-15', 'created_at' => '2021-06-15 10:00:00',
            'reference' => "{$this->marker}-REF", 'filing_no' => "{$this->marker}-NO"]);
        $this->makeOpponent('out', ['filing_date' => '2019-06-15', 'created_at' => '2019-06-15 10:00:00']);

        $names = fn (array $form) => $this->names($this->opponentReport($form), 'trademarks', 'opponent_name');
        $this->assertSame(['in'], $names(['starts_at' => '2021-01-01', 'ends_at' => '2021-12-31']));
        $this->assertSame(['in'], $names(['starts_create_at' => '2021-01-01', 'ends_create_at' => '2021-12-31']));
        $this->assertSame(['in'], $names(['search' => "{$this->marker}-in"]));
        $this->assertSame(['in'], $names(['search' => "{$this->marker}-REF", 'type' => 2]));
        $this->assertSame(['in'], $names(['search' => "{$this->marker}-NO", 'type' => 3]));
    }

    // ---- all reports ----

    /**
     * The form sends days. On a timestamp / datetime column, whereBetween('...', ['2021-06-15', '2021-06-15']) stopped at
     * 2021-06-15 00:00:00, so a range never had its last day (a one-day range was always empty).
     */
    public function test_a_creation_date_range_keeps_its_first_and_last_day(): void
    {
        $times = ['before' => '2021-06-14 23:59:59', 'first' => '2021-06-15 00:00:00', 'last' => '2021-06-15 23:59:59', 'after' => '2021-06-16 00:00:00'];
        foreach ($times as $name => $time) {
            $this->makeCase($name, ['created_at' => $time]);
            $this->makeProcedureCase("procedure-$name", ['created_at' => $time]);
            $this->makeOpponent($name, ['created_at' => $time]);
        }
        $oneDay = ['starts_create_at' => '2021-06-15', 'ends_create_at' => '2021-06-15'];

        $this->assertSame(['first', 'last', 'procedure-first', 'procedure-last'], $this->names($this->casesReport($oneDay)), 'cases report');
        $this->assertSame(['first', 'last', 'procedure-first', 'procedure-last'], $this->names($this->deadlinesReport($oneDay)), 'deadlines report');
        $this->assertSame(['procedure-first', 'procedure-last'], $this->names($this->procedureReport($oneDay)), 'procedure report');
        $this->assertSame(['first', 'last'], $this->names($this->opponentReport($oneDay), 'trademarks', 'opponent_name'), 'opponent report');
    }

    /** next_procedure_date is a datetime: same fix as the creation date */
    public function test_procedure_report_next_procedure_date_range_keeps_its_last_day(): void
    {
        $this->makeProcedureCase('in', ['next_procedure_date' => '2031-06-15 16:00:00']);
        $this->makeProcedureCase('out', ['next_procedure_date' => '2031-06-16 09:00:00']);

        $this->assertSame(['in'], $this->names($this->procedureReport(['starts_at' => '2031-06-15', 'ends_at' => '2031-06-15'])));
    }

    /** page 2 was the whole list: paginate() without withQueryString() made "?page=2" links that dropped the filters */
    public function test_page_links_keep_the_filters(): void
    {
        $client = LiClient::factory()->create()->id;

        foreach ([
            'cases report' => $this->casesReport(['clients' => $client])->viewData('cases'),
            'deadlines report' => $this->deadlinesReport(['clients' => $client])->viewData('cases'),
            'procedure report' => $this->procedureReport(['clients' => $client])->viewData('cases'),
            'opponent report' => $this->opponentReport(['clients' => $client])->viewData('trademarks'),
        ] as $report => $page) {
            $this->assertStringContainsString("clients=$client", $page->url(2), $report);
        }
    }

    /** the deadlines form's "choose" sent the text "choose" as the search type; now it sends no type */
    public function test_deadlines_form_choose_option_sends_no_search_type(): void
    {
        $this->actingAs($this->userWith('litigation-deadlines-report-index'))
            ->get(route('litigation.hearing.report_deadlines.index'))
            ->assertOk()
            ->assertSee('<option value="" selected>choose</option>', false)
            ->assertDontSee('<option selected>choose</option>', false);
    }

    // ---- helpers ----

    /** form field => [li_cases column, makes a value]; the fields to skip are left out */
    private function idFilters(array $skip = []): array
    {
        $filters = [
            'countries' => ['country_id', fn () => LiCountry::factory()->create()->id],
            'methodes' => ['methode_id', fn () => LiMethode::factory()->create()->id],
            'clients' => ['client_id', fn () => LiClient::factory()->create()->id],
            'users' => ['attorney_id', fn () => $this->userWith()->id],
        ];

        return array_diff_key($filters, array_flip($skip));
    }

    /** the cases / deadlines forms send every select, 0 meaning "any" */
    private function reportForm(array $overrides = []): array
    {
        return array_merge(['search' => null, 'type' => 1, 'methodes' => 0, 'countries' => 0, 'clients' => 0, 'users' => 0], $overrides);
    }

    private function casesReport(array $overrides = []): TestResponse
    {
        return $this->actingAs($this->userWith('litigation-reports-cases-result'))
            ->get(route('litigation.cases.reportresult', $this->reportForm($overrides)))
            ->assertOk();
    }

    private function deadlinesReport(array $overrides = []): TestResponse
    {
        return $this->actingAs($this->userWith('litigation-deadlines-report-result'))
            ->get(route('litigation.hearing.report_deadlines_result.index', $this->reportForm($overrides)))
            ->assertOk();
    }

    private function procedureReport(array $form = []): TestResponse
    {
        return $this->actingAs($this->userWith('litigation-reports-procedure-report'))
            ->get(route('litigation.reports.procedure.report', $form))
            ->assertOk();
    }

    private function opponentReport(array $form = []): TestResponse
    {
        return $this->actingAs($this->userWith('litigation-opponent-trademarks-list'))
            ->get(route('litigation.opponent-trademarks.report.result', $form))
            ->assertOk();
    }

    /** a case titled "<marker>-<name>"; the other columns are written directly so dates and ids are exact */
    private function makeCase(string $name, array $columns = []): int
    {
        $id = LiCases::factory()->create(['title' => "{$this->marker}-$name"])->id;
        if ($columns) {
            DB::table('li_cases')->where('id', $id)->update($columns);
        }

        return $id;
    }

    /** a case that the procedure report lists: a procedure and a next procedure date */
    private function makeProcedureCase(string $name, array $columns = []): int
    {
        return $this->makeCase($name, $columns + [
            'procedure_id' => LiProcedure::factory()->create()->id,
            'next_procedure_date' => '2030-01-10 09:00:00',
        ]);
    }

    private function makeOpponent(string $name, array $columns = []): int
    {
        return (int) DB::table('li_opponent_trademarks')->insertGetId($columns + [
            'opponent_name' => "{$this->marker}-$name",
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /** the marked rows of a report page, without the marker, sorted */
    private function names(TestResponse $response, string $key = 'cases', string $field = 'title'): array
    {
        $rows = $response->viewData($key);
        $rows = method_exists($rows, 'items') ? $rows->items() : $rows;

        $names = collect($rows)
            ->pluck($field)
            ->filter(fn ($value) => str_starts_with((string) $value, $this->marker . '-'))
            ->map(fn ($value) => substr($value, strlen($this->marker) + 1))
            ->sort()
            ->values()
            ->all();

        return $names;
    }
}
