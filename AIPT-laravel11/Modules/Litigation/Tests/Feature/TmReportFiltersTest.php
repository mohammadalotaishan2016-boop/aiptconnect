<?php

namespace Modules\Litigation\Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Modules\Litigation\Tests\LitigationTestCase;

/**
 * The trademark report (ReportsController::tm_report) applies the Country and Class filters of its form.
 * It used to apply the text search only and still print the chosen country, so the report looked filtered.
 * Runs inside a rolled-back transaction (LitigationTestCase). Never add RefreshDatabase here.
 */
class TmReportFiltersTest extends LitigationTestCase
{
    private string $marker;

    protected function setUp(): void
    {
        parent::setUp();
        $this->marker = 'TMR' . uniqid();
    }

    // ---- country ----

    public function test_a_country_returns_only_its_trademarks(): void
    {
        $chosen = $this->makeCountry();
        $this->makeTrademark('in', $chosen);
        $this->makeTrademark('out', $this->makeCountry());

        $response = $this->report(['countries' => $chosen]);

        $this->assertSame(['in'], $this->names($response));
        $response->assertViewHas('countries', DB::table('countries')->where('id', $chosen)->value('country_name'));
    }

    public function test_all_countries_returns_every_match(): void
    {
        $this->makeTrademark('a', $this->makeCountry());
        $this->makeTrademark('b', $this->makeCountry());

        $response = $this->report(['countries' => 0]);

        $this->assertSame(['a', 'b'], $this->names($response));
        $response->assertViewHas('countries', null);
    }

    public function test_an_unknown_country_does_not_fail(): void
    {
        $this->makeTrademark('a', $this->makeCountry());

        $response = $this->report(['countries' => 999999999]);

        $this->assertSame([], $this->names($response));
        $response->assertViewHas('countries', null);
    }

    // ---- class ----

    public function test_a_class_returns_only_its_trademarks(): void
    {
        $country = $this->makeCountry();
        $this->makeTrademark('in', $country, '9');
        $this->makeTrademark('out', $country, '35');

        $response = $this->report(['class' => 9]);

        $this->assertSame(['in'], $this->names($response));
        $response->assertViewHas('tmClass', 9);
    }

    public function test_country_and_class_together(): void
    {
        $chosen = $this->makeCountry();
        $other = $this->makeCountry();
        $this->makeTrademark('in', $chosen, '9');
        $this->makeTrademark('other-class', $chosen, '35');
        $this->makeTrademark('other-country', $other, '9');

        $this->assertSame(['in'], $this->names($this->report(['countries' => $chosen, 'class' => 9])));
    }

    public function test_all_classes_or_a_class_outside_1_45_is_not_a_filter(): void
    {
        $country = $this->makeCountry();
        $this->makeTrademark('a', $country, '9');
        $this->makeTrademark('b', $country, '35');

        foreach ([0, 46, -1] as $class) {
            $response = $this->report(['class' => $class]);
            $this->assertSame(['a', 'b'], $this->names($response), "class $class");
            $response->assertViewHas('tmClass', null);
        }
    }

    // ---- form ----

    public function test_the_form_offers_the_countries_and_the_classes(): void
    {
        $country = $this->makeCountry();

        $this->actingAs($this->userWith('litigation-reports-tm-request'))
            ->get(route('litigation.reports.tmsearch.request_report'))
            ->assertOk()
            ->assertViewHas('countries', fn ($countries) => $countries->contains('id', $country))
            ->assertSee('<option value="45"', false)
            ->assertSee('All Classes');
    }

    // ---- helpers ----

    private function report(array $filters): TestResponse
    {
        return $this->actingAs($this->userWith('litigation-reports-tm-report'))
            ->get(route('litigation.reports.tmsearch.report', $filters + ['search' => $this->marker, 'type' => 1]))
            ->assertOk();
    }

    private function makeCountry(): int
    {
        return (int) DB::table('countries')->insertGetId(['country_name' => 'Country ' . uniqid(), 'created_at' => now()]);
    }

    private function makeTrademark(string $name, int $countryId, ?string $class = null): void
    {
        DB::table('trade_mark_tickets')->insert([
            // assigned_to defaults to user 1, which may not exist (foreign key)
            'trademark_name' => "{$this->marker}-$name", 'country_id' => $countryId, 'class' => $class,
            'assigned_to' => null, 'created_at' => now(),
        ]);
    }

    /** the marked trademarks of the result page, without the marker, sorted */
    private function names(TestResponse $response): array
    {
        return collect($response->viewData('paginatedItems')->items())
            ->pluck('trademark_name')
            ->map(fn ($name) => substr($name, strlen($this->marker) + 1))
            ->sort()->values()->all();
    }
}
