<?php

namespace Modules\TradeMarks\Tests\Statistics;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Modules\TradeMarks\Support\TrademarkStatisticsLayout as Layout;

class TrademarkStatisticsServiceTest extends StatisticsTestCase
{
    /** Insert rows with zero dates, which strict mode rejects but production contains. */
    private function withLooseSqlMode(callable $callback): void
    {
        $mode = DB::selectOne('SELECT @@SESSION.sql_mode AS m')->m;
        DB::statement("SET SESSION sql_mode = ''");
        try {
            $callback();
        } finally {
            DB::statement('SET SESSION sql_mode = ' . DB::getPdo()->quote($mode));
        }
    }

    // ------------------------------------------------------------ empty / shape

    public function test_empty_database_gives_zero_filled_consistent_sheets(): void
    {
        $book = $this->service()->buildWorkbook(2026);

        $this->assertSame(array_keys(Layout::sheets()), array_keys($book));
        foreach ($book as $key => $report) {
            $this->assertSame(0, $report['grand_total'], $key);
            $this->assertSame(array_fill(1, 12, 0), $report['row_totals']);
            $this->assertReportConsistent($report);
            $this->assertNotContains(Layout::REGION_OTHER, $this->groupKeys($report), 'Empty Other group must be dropped');
            $this->assertSame([], array_filter($report['notices'], fn ($n) => $n['level'] === 'warning'), "{$key} warnings");
            $this->assertSame(10, $report['elapsed_months']);
            $this->assertSame(Layout::dateRule()['label'], $report['date_label']);
        }
        $this->assertSame([Layout::REGION_LOCAL, Layout::REGION_INTERNATIONAL, Layout::REGION_AFRICA], $this->groupKeys($book['general']));
        $this->assertCount(13, $book['local_filing']['groups'][0]['columns']);
    }

    public function test_layout_has_no_duplicate_countries_or_labels(): void
    {
        $seen = [];
        foreach (Layout::regions() as $region => $countries) {
            foreach ($countries as $id => $label) {
                $this->assertArrayNotHasKey($id, $seen, "Country {$id} is in {$region} and " . ($seen[$id] ?? ''));
                $seen[$id] = $region;
            }
            $this->assertSame(count($countries), count(array_unique($countries)), "Duplicate label in {$region}");
        }
        $this->assertCount(120, $seen);
        foreach (Layout::sheets() as $sheet) {
            $this->assertArrayHasKey($sheet['group'], Layout::groupLabels());
            $this->assertNotEmpty($sheet['regions']);
            $this->assertLessThanOrEqual(31, mb_strlen($sheet['label']), 'Excel sheet titles are limited to 31 characters');
        }
    }

    // ------------------------------------------------------------ population

    public function test_counts_one_per_ticket_and_excludes_deleted_and_rejected(): void
    {
        $this->ticket(['approval_status' => 'approved']);
        $this->ticket(['approval_status' => 'pending']);
        $this->filed($this->ticket(['procedure_id' => self::RENEWAL, 'approval_status' => 'pending']), '2026-03-20');
        $this->ticket(['approval_status' => 'rejected']);
        $this->ticket(['deleted_at' => '2026-04-01 00:00:00']);
        $this->filed($this->ticket(['procedure_id' => self::RENEWAL, 'approval_status' => 'rejected']), '2026-03-20');

        $report = $this->service()->buildSheet('general', 2026);

        $this->assertSame(3, $this->cell($report, 'KSA', 3));
        $this->assertSame(3, $report['grand_total']);
        $this->assertReportConsistent($report);
    }

    // ------------------------------------------------------------ dates

    public function test_filings_use_filing_date_and_other_procedures_the_filed_status_date(): void
    {
        $this->ticket(['filing_date' => '2026-02-10', 'renewal_date' => '2036-02-10', 'received_date' => '2025-12-01', 'created_at' => '2024-01-01 10:00:00']);
        $this->ticket(['country_id' => self::QA, 'filing_date' => '2026-02-28']);
        $renewal = $this->ticket(['procedure_id' => self::RENEWAL, 'country_id' => self::UAE, 'filing_date' => '2004-11-23', 'renewal_date' => '2034-11-23', 'received_date' => '2024-11-11']);
        $this->filed($renewal, '2026-05-01');
        $this->ticket(['procedure_id' => self::RENEWAL_DELETED, 'filing_date' => '2026-02-01', 'renewal_date' => '2026-05-01']);
        $this->filed($this->ticket(['procedure_id' => self::SEARCH, 'filing_date' => '2026-03-01', 'renewal_date' => '2026-03-01']), '2026-06-01');
        $this->ticket(['procedure_id' => self::RENEWAL_LOOKALIKE, 'renewal_date' => '2026-03-01']);
        $this->ticket(['procedure_id' => null, 'filing_date' => '2026-03-01']);
        $this->filed($this->ticket(['filing_date' => '2026-02-15', 'approval_status' => 'pending']), '2026-09-01');

        $book = $this->service()->buildWorkbook(2026);
        foreach ($book as $report) {
            $this->assertReportConsistent($report);
        }

        $this->assertSame(5, $book['general']['grand_total'], '3 filings on Filing Date + 1 renewal and 1 other procedure on their Filed Status Date');
        $this->assertSame(3, $book['general']['row_totals'][2]);
        $this->assertSame(0, $book['general']['row_totals'][9], 'A filing set to Filed is still counted on its Filing Date only');
        $this->assertSame(2, $this->cell($book['local_filing'], 'KSA', 2));
        $this->assertSame(1, $this->cell($book['international_filing'], 'QA', 2));
        $this->assertSame(1, $this->cell($book['renewal'], 'UAE', 5), 'Filed Status Date, not the 2034 Renewal Date');
        $this->assertSame(1, $book['renewal']['grand_total'], 'A renewal never set to Filed is not counted');
        $this->assertSame(1, $this->cell($book['other_procedures'], 'KSA', 6));
        $this->assertSame(1, $book['other_procedures']['grand_total']);

        $this->assertSame(0, $this->service()->buildSheet('renewal', 2034)['grand_total']);
        $this->assertSame(0, $this->service()->buildSheet('general', 2004)['grand_total'], 'Filing Date of a renewal ticket is never used');
    }

    public function test_month_and_year_boundaries_on_filing_date(): void
    {
        foreach (['2025-12-31', '2026-01-01', '2026-10-09', '2026-10-10', '2026-12-31', '2027-01-01', '2024-02-29'] as $date) {
            $this->ticket(['filing_date' => $date]);
        }

        $service = $this->service();
        $y2026 = $service->buildSheet('general', 2026);
        $this->assertSame(1, $y2026['row_totals'][1]);
        $this->assertSame(2, $y2026['row_totals'][10]);
        $this->assertSame(1, $y2026['row_totals'][12]);
        $this->assertSame(4, $y2026['grand_total']);
        $warnings = implode(' ', array_column(array_filter($y2026['notices'], fn ($n) => $n['level'] === 'warning'), 'text'));
        $this->assertStringContainsString('2 filing trademark(s) have a Filing Date after today', $warnings, 'Tomorrow and 31 Dec are in the future; today is not');

        $this->assertSame(1, $service->buildSheet('general', 2025)['row_totals'][12]);
        $this->assertSame(1, $service->buildSheet('general', 2024)['row_totals'][2], 'Leap day');
        $this->assertSame(1, $service->buildSheet('general', 2027)['row_totals'][1]);
        $this->assertSame(0, $service->buildSheet('general', 2027)['elapsed_months']);
        $this->assertSame(12, $service->buildSheet('general', 2025)['elapsed_months']);
    }

    public function test_zero_and_pre_1900_dates_are_missing(): void
    {
        $this->withLooseSqlMode(function () {
            $this->ticket(['filing_date' => '0000-00-00']);
            $this->ticket(['filing_date' => '0001-01-01']);
            $this->ticket(['filing_date' => null]);
            $this->ticket(['procedure_id' => self::RENEWAL]);
            $this->filed($this->ticket(['procedure_id' => self::RENEWAL]), '3034-01-01');
        });

        $report = $this->service()->buildSheet('general', 2026);
        $text = implode(' ', array_column($report['notices'], 'text'));

        $this->assertSame(0, $report['grand_total']);
        $this->assertStringContainsString('3 filing trademark(s) have no Filing Date', $text);
        $this->assertStringContainsString('1 renewal trademark(s) have never been set to "Filed"', $text);
        $this->assertSame([2026], $this->service()->availableYears(), 'Year 3034 is beyond the selectable range');
    }

    public function test_filed_changes_use_the_status_date_or_else_the_entry_time(): void
    {
        $dated = $this->ticket(['procedure_id' => self::SEARCH]);
        $this->statusLog($dated, '2026-03-10 12:00:00', '2026-02-09 00:00:00', '1', '7');
        $this->statusLog($dated, '2026-03-10 12:00:00', null, '1', '7', false);

        $zeroDate = $this->ticket(['procedure_id' => self::SEARCH]);
        $this->withLooseSqlMode(fn () => $this->statusLog($zeroDate, '2026-04-02 12:00:00', '0000-00-00 00:00:00', '1', '7'));

        $noop = $this->ticket(['procedure_id' => self::SEARCH]);
        $this->statusLog($noop, '2026-03-11 12:00:00', null, '7', '7');

        $genericOnly = $this->ticket(['procedure_id' => self::SEARCH]);
        $this->statusLog($genericOnly, '2026-05-02 12:00:00', null, '1', '7', false);

        $otherStatus = $this->ticket(['procedure_id' => self::SEARCH]);
        $this->statusLog($otherStatus, '2026-06-02 12:00:00', null, '1', '2');

        $deleted = $this->ticket(['procedure_id' => self::SEARCH, 'deleted_at' => '2026-07-01 00:00:00']);
        $this->statusLog($deleted, '2026-03-12 12:00:00', null, '1', '7');

        $report = $this->service()->buildSheet('other_procedures', 2026);

        $this->assertSame([1 => 0, 1, 0, 1, 0, 0, 0, 0, 0, 0, 0, 0], $report['row_totals']);
        $texts = implode(' ', array_column($report['notices'], 'text'));
        $this->assertStringContainsString('Status changes are recorded from 10 Mar 2026', $texts);
    }

    // ------------------------------------------------------------ procedures

    public function test_procedure_groups_use_trimmed_case_insensitive_names_including_soft_deleted(): void
    {
        foreach ([self::FILING, self::RENEWAL, self::RENEWAL_DELETED, self::RENEWAL_LOOKALIKE, self::SEARCH, null, 7777] as $procedure) {
            $this->filed($this->ticket(['procedure_id' => $procedure]), '2026-04-01');
        }

        $book = $this->service()->buildWorkbook(2026);

        $this->assertSame(1, $this->cell($book['local_filing'], 'KSA', 3));
        $this->assertSame(0, $book['local_filing']['row_totals'][4]);
        $this->assertSame(2, $this->cell($book['renewal'], 'KSA', 4), 'Both "TM - Renewal" procedures, one soft-deleted and one with odd spacing/case');
        $this->assertSame(4, $this->cell($book['other_procedures'], 'KSA', 4), '"Renewal", "TM - Search", no procedure and unknown procedure');
        $this->assertSame(7, $book['general']['grand_total']);
    }

    public function test_procedure_filter_counts_only_that_procedure_and_rejects_other_groups(): void
    {
        $this->filed($this->ticket(['procedure_id' => self::RENEWAL]), '2026-03-15');
        $this->filed($this->ticket(['procedure_id' => self::RENEWAL_DELETED]), '2026-03-15');
        $this->ticket(['procedure_id' => self::FILING]);

        $report = $this->service()->buildSheet('renewal', 2026, self::RENEWAL_DELETED);
        $this->assertSame(1, $report['grand_total']);
        $this->assertSame('TM - Renewal', $report['procedure_label']);

        $this->assertSame(1, $this->service()->buildSheet('general', 2026, self::FILING)['grand_total'], 'The general sheet accepts any procedure');
        $this->assertSame(0, $this->service()->buildSheet('general', 2026, self::SEARCH)['grand_total']);

        $this->expectException(InvalidArgumentException::class);
        $this->service()->buildSheet('local_filing', 2026, self::RENEWAL);
    }

    public function test_unknown_sheets_and_procedures_of_another_sheet_are_rejected(): void
    {
        foreach ([
            fn () => $this->service()->buildSheet('bogus', 2026),
            fn () => $this->service()->buildSheet("general' OR 1=1 --", 2026),
            fn () => $this->service()->buildDashboard('', 2026),
            fn () => $this->service()->buildSheet('renewal', 2026, self::SEARCH),
            fn () => $this->service()->buildSheet('other_procedures', 2026, self::RENEWAL),
        ] as $i => $call) {
            try {
                $call();
                $this->fail("Case {$i} did not throw");
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_procedures_for_sheet_lists_filing_procedures_and_procedures_that_reached_filed(): void
    {
        $this->ticket(['procedure_id' => self::FILING]);
        foreach ([self::RENEWAL, self::RENEWAL_DELETED, self::SEARCH] as $procedure) {
            $this->filed($this->ticket(['procedure_id' => $procedure]), '2026-03-10');
        }
        $this->ticket(['procedure_id' => self::RENEWAL_LOOKALIKE]);
        $this->filed($this->ticket(['procedure_id' => self::RENEWAL_LOOKALIKE, 'deleted_at' => '2026-05-01 00:00:00']), '2026-03-10');
        $this->statusLog($this->ticket(['procedure_id' => 7777]), '2026-03-10 12:00:00', null, '1', '2');

        $service = $this->service();
        $this->assertSame([self::RENEWAL => 'tm - RENEWAL'], $service->proceduresForSheet('renewal'), 'Soft-deleted procedures are not offered');
        $this->assertSame([self::FILING], array_keys($service->proceduresForSheet('local_filing')));
        $this->assertSame([self::SEARCH => 'TM - Search'], $service->proceduresForSheet('other_procedures'), 'Only procedures with a Filed trademark');
        $this->assertEqualsCanonicalizing([self::FILING, self::RENEWAL, self::SEARCH], array_keys($service->proceduresForSheet('general')));
    }

    // ------------------------------------------------------------ countries

    public function test_countries_outside_the_layout_are_kept_in_an_other_group(): void
    {
        foreach ([self::UNMAPPED, self::MISSING_COUNTRY, null, self::QA, self::DZ, self::KSA] as $country) {
            $this->ticket(['country_id' => $country]);
        }

        $book = $this->service()->buildWorkbook(2026);
        $general = $book['general'];

        $this->assertSame(6, $general['grand_total']);
        $this->assertSame(Layout::REGION_OTHER, end($general['groups'])['key']);
        $this->assertSame(['Country #9002', 'CX', 'No Country'], array_column(end($general['groups'])['columns'], 'label'));
        $this->assertSame(1, $this->cell($book['international_filing'], 'QA', 3));
        $this->assertSame(1, $this->cell($book['africa_filing'], 'DZ', 3));
        $this->assertSame(1, $book['local_filing']['grand_total']);

        $texts = implode(' ', array_column($book['local_filing']['notices'], 'text'));
        $this->assertStringContainsString('3 record(s) in countries outside the fixed', $texts);
        foreach ($book as $report) {
            $this->assertReportConsistent($report);
        }
    }

    public function test_hide_empty_drops_zero_columns_and_empty_groups(): void
    {
        $this->ticket(['country_id' => self::KSA]);
        $this->ticket(['country_id' => self::KSA, 'procedure_id' => self::RENEWAL]);

        $full = $this->service()->buildSheet('general', 2026);
        $hidden = $this->service()->buildSheet('general', 2026, null, true);

        $this->assertCount(3, $full['groups']);
        $this->assertSame([Layout::REGION_LOCAL], $this->groupKeys($hidden));
        $this->assertSame(['KSA'], array_column($hidden['groups'][0]['columns'], 'label'));
        $this->assertSame($full['grand_total'], $hidden['grand_total']);
        $this->assertSame($full['row_totals'], $hidden['row_totals']);

        $emptySheet = $this->service()->buildSheet('africa_filing', 2026, null, true);
        $this->assertSame([], $emptySheet['groups']);
        $this->assertSame(0, $emptySheet['grand_total']);
    }

    // ------------------------------------------------------------ notices

    public function test_notices_are_scoped_to_their_sheet(): void
    {
        $this->ticket(['filing_date' => null]);
        $this->ticket(['filing_date' => '2026-12-01']);
        $this->filed($this->ticket(['procedure_id' => self::RENEWAL]), '2026-11-01');
        $this->ticket(['procedure_id' => self::RENEWAL]);
        $this->ticket(['procedure_id' => self::SEARCH]);

        $book = $this->service()->buildWorkbook(2026);
        $texts = fn (string $sheet) => implode(' | ', array_column($book[$sheet]['notices'], 'text'));

        $this->assertStringContainsString('1 filing trademark(s) have no Filing Date', $texts('local_filing'));
        $this->assertStringContainsString('1 filing trademark(s) have a Filing Date after today', $texts('local_filing'));
        $this->assertStringNotContainsString('Filed"', $texts('local_filing'));

        $this->assertStringContainsString('1 renewal trademark(s) have never been set to "Filed"', $texts('renewal'));
        $this->assertStringContainsString('1 renewal "Filed" Status Date(s) are after today', $texts('renewal'));
        $this->assertStringNotContainsString('Filing Date', $texts('renewal'));
        $this->assertStringNotContainsString('other-procedure', $texts('renewal'));

        $this->assertStringContainsString('1 other-procedure trademark(s) have never been set to "Filed"', $texts('other_procedures'));
        $this->assertStringNotContainsString('Filing Date', $texts('other_procedures'));

        $this->assertStringContainsString('Filing Date', $texts('general'));
        $this->assertStringContainsString('Renewal trademarks are counted', $texts('general'));
        $this->assertStringContainsString('Other-procedure trademarks are counted', $texts('general'));
        foreach ($book as $report) {
            foreach ($report['notices'] as $notice) {
                $this->assertSame(['level', 'text'], array_keys($notice));
            }
        }
    }

    // ------------------------------------------------------------ years

    public function test_available_years_are_bounded_and_always_include_the_current_year(): void
    {
        foreach (['1985-06-01', '2020-06-01', '2027-03-01', '2030-01-01'] as $date) {
            $this->ticket(['filing_date' => $date]);
        }
        $this->filed($this->ticket(['procedure_id' => self::RENEWAL, 'renewal_date' => '2011-11-23']), '2034-11-23');
        $this->filed($this->ticket(['procedure_id' => self::RENEWAL]), '2099-11-23');
        $this->ticket(['procedure_id' => self::SEARCH, 'filing_date' => '2015-06-01']);

        $this->assertSame([2034, 2030, 2027, 2026, 2020], $this->service()->availableYears());
    }

    // ------------------------------------------------------------ reconciliation

    public function test_sheets_reconcile_with_filings_renewals_and_other_procedures(): void
    {
        $countries = [self::KSA, self::UAE, self::QA, self::DZ, self::UNMAPPED, null];
        $procedures = [self::FILING, self::RENEWAL, self::RENEWAL_DELETED, self::SEARCH, self::RENEWAL_LOOKALIKE, null];
        $id = 100;
        foreach ($countries as $c => $country) {
            foreach ($procedures as $p => $procedure) {
                $month = ($c * 6 + $p) % 12 + 1;
                $date = sprintf('2026-%02d-%02d', $month, 1 + ($c + $p) % 27);
                $ticket = $this->ticket([
                    'id' => ++$id,
                    'country_id' => $country,
                    'procedure_id' => $procedure,
                    'approval_status' => ($c + $p) % 4 === 0 ? 'pending' : 'approved',
                    'filing_date' => $date,
                    'renewal_date' => $date,
                ]);
                $this->filed($ticket, $date);
                $this->statusLog($ticket, $date . ' 11:00:00');
            }
        }

        $book = $this->service()->buildWorkbook(2026);
        foreach ($book as $report) {
            $this->assertReportConsistent($report);
        }
        $filingOutside = 2;
        $filing = $book['local_filing']['grand_total'] + $book['international_filing']['grand_total'] + $book['africa_filing']['grand_total'] + $filingOutside;

        $this->assertSame(6, $filing);
        $this->assertSame(12, $book['renewal']['grand_total']);
        $this->assertSame(18, $book['other_procedures']['grand_total'], 'One Filed change per other-procedure ticket; other statuses are not counted');
        $this->assertSame(36, $book['general']['grand_total']);
        $this->assertSame($book['general']['grand_total'], $filing + $book['renewal']['grand_total'] + $book['other_procedures']['grand_total']);

        foreach (['renewal', 'other_procedures', 'general'] as $sheet) {
            $this->assertSame($book[$sheet]['row_totals'], $this->service()->buildSheet($sheet, 2026)['row_totals'], "buildSheet and buildWorkbook agree on {$sheet}");
        }
    }

    // ------------------------------------------------------------ dashboard

    public function test_dashboard_report_matches_build_sheet_and_charts_reconcile(): void
    {
        foreach ([2025, 2026] as $year) {
            foreach ([self::KSA, self::UAE, self::QA] as $country) {
                foreach ([1, 4, 7] as $month) {
                    $date = sprintf('%d-%02d-10', $year, $month);
                    $this->ticket(['country_id' => $country, 'filing_date' => $date]);
                    $this->filed($this->ticket(['country_id' => $country, 'procedure_id' => self::RENEWAL]), $date);
                }
            }
        }

        $dashboard = $this->service()->buildDashboard('general', 2026);
        $sheet = $this->service()->buildSheet('general', 2026);
        $charts = $dashboard['charts'];

        $this->assertSame($sheet['row_totals'], $dashboard['report']['row_totals']);
        $this->assertSame($sheet['grand_total'], $dashboard['report']['grand_total']);
        $this->assertSame(18, $dashboard['report']['grand_total']);

        $mix = array_fill(0, 12, 0);
        foreach ($charts['procedure_mix'] as $series) {
            foreach ($series['months'] as $i => $n) {
                $mix[$i] += $n;
            }
        }
        $this->assertSame(array_values($sheet['row_totals']), $mix, 'Procedure mix adds up to the sheet');
        $this->assertSame(18, array_sum(array_column($charts['procedures'], 'total')));
        $this->assertSame(18, array_sum(array_column($charts['share']['items'], 'total')));
        $this->assertSame([2025, 2026], array_column($charts['seasonality'], 'year'));
        $this->assertSame([18, 18], array_column($charts['seasonality'], 'total'));
        $this->assertSame(18, array_sum(array_filter($charts['previous_total'], fn ($v) => $v !== null)));
        $this->assertSame('KSA', $charts['top_countries'][0]['label']);
        $this->assertSame(6, $charts['top_countries'][0]['previous']);
    }

    public function test_dashboard_names_procedures_in_the_procedure_charts(): void
    {
        $this->statusLog($this->ticket(['procedure_id' => self::SEARCH]), '2026-03-10 12:00:00', null, '1', '7');

        $this->ticket();

        $other = $this->service()->buildDashboard('other_procedures', 2026)['charts'];
        $this->assertSame(['TM - Search'], array_column($other['procedures'], 'label'));
        $this->assertSame('10 Mar 2026', $other['coverage_start'], 'Status changes are only recorded from the first status log');
        $this->assertSame('10 Mar 2026', $this->service()->buildDashboard('renewal', 2026)['charts']['coverage_start']);

        $this->assertNull($this->service()->buildDashboard('local_filing', 2026)['charts']['coverage_start'], 'Filing Dates have no recording limit');
    }

    public function test_dashboard_uses_latest_system_activity_as_data_horizon(): void
    {
        $this->ticket(['created_at' => '2026-03-15 10:00:00', 'updated_at' => '2026-08-08 12:00:00']);
        $this->ticket(['created_at' => '2027-01-01 10:00:00', 'updated_at' => '2027-01-01 10:00:00']);

        $dashboard = $this->service()->buildDashboard('general', 2026);

        $this->assertSame('08 Aug 2026', $dashboard['charts']['data_through'], 'Future timestamps must not move the horizon');
        $this->assertSame(7, $dashboard['charts']['completed_months']);
        $this->assertStringContainsString('latest trademark activity in the system is dated 08 Aug 2026', implode(' ', array_column($dashboard['report']['notices'], 'text')));
    }

    public function test_dashboard_on_empty_database_has_no_data_and_no_forecast(): void
    {
        $charts = $this->service()->buildDashboard('general', 2026)['charts'];

        $this->assertFalse($charts['has_data']);
        $this->assertNull($charts['forecast']);
        $this->assertNull($charts['data_through']);
        $this->assertSame([], $charts['top_countries']);
        $this->assertSame([], $charts['insights']);
        $this->assertSame(9, $charts['completed_months']);
    }
}
