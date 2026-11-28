<?php

namespace Modules\TradeMarks\Tests\Statistics;

use Modules\TradeMarks\Support\TrademarkStatisticsLayout as Layout;

/**
 * Every number of a sheet links to the trademark records behind it; the list must hold
 * exactly as many records as the number shows.
 */
class TrademarkStatisticsRecordsTest extends StatisticsTestCase
{
    private function seedRecords(): void
    {
        $this->insert('methodes', ['id' => 7001, '_methode_name' => 'Filed', 'color' => '#000000']);
        $this->insert('methodes', ['id' => 7002, '_methode_name' => 'Published', 'color' => '#000000']);

        $countries = [self::KSA, self::UAE, self::QA, self::DZ, self::UNMAPPED, null];
        foreach ($countries as $i => $country) {
            $month = $i + 1;
            $date = sprintf('2026-%02d-%02d', $month, 5 + $i);
            $filing = $this->ticket(['country_id' => $country, 'filing_date' => $date]);
            $renewal = $this->ticket(['country_id' => $country, 'procedure_id' => self::RENEWAL, 'renewal_date' => sprintf('2026-%02d-20', $month + 1)]);
            $search = $this->ticket(['country_id' => $country, 'procedure_id' => self::SEARCH]);
            $this->ticket(['country_id' => $country, 'filing_date' => null]);

            $this->statusLog($filing, '2026-09-01 10:00:00', $date . ' 00:00:00', '7002', '7001');
            $this->statusLog($renewal, '2026-09-02 10:00:00', sprintf('2026-%02d-03 00:00:00', $month + 2), '7002', '7001');
            $this->statusLog($renewal, '2026-09-03 10:00:00', sprintf('2026-%02d-04 00:00:00', $month + 2), '7001', '7002');
            $this->statusLog($search, '2026-09-04 10:00:00', $date . ' 00:00:00', '7002', (string) self::FILED);
        }
        $this->ticket(['country_id' => self::KSA, 'filing_date' => '2026-02-01', 'approval_status' => 'rejected']);
        $this->ticket(['country_id' => self::KSA, 'filing_date' => '2026-02-01', 'deleted_at' => '2026-02-02 00:00:00']);
    }

    public function test_every_number_on_every_sheet_lists_exactly_its_records(): void
    {
        $this->seedRecords();
        $service = $this->service();

        foreach (array_keys(Layout::sheets()) as $sheet) {
            $report = $service->buildSheet($sheet, 2026);
            $this->assertGreaterThan(0, $report['grand_total'], $sheet);

            foreach ($report['groups'] as $group) {
                foreach ($group['columns'] as $column) {
                    foreach ($column['months'] as $m => $n) {
                        $this->assertCount($n, $service->records($sheet, 2026, null, $m, $column['country_id']), "{$sheet} {$column['label']} month {$m}");
                    }
                    $this->assertCount($column['total'], $service->records($sheet, 2026, null, null, $column['country_id']), "{$sheet} {$column['label']} total");
                }
            }
            foreach ($report['row_totals'] as $m => $n) {
                $this->assertCount($n, $service->records($sheet, 2026, null, $m, null), "{$sheet} month {$m} total");
            }
            $this->assertCount($report['grand_total'], $service->records($sheet, 2026, null, null, null), "{$sheet} grand total");
        }
    }

    public function test_records_respect_the_procedure_filter(): void
    {
        $this->seedRecords();
        $service = $this->service();

        $this->assertCount(6, $service->records('other_procedures', 2026, self::SEARCH, null, null));
        $this->assertCount(
            $service->buildSheet('other_procedures', 2026, self::SEARCH)['grand_total'],
            $service->records('other_procedures', 2026, self::SEARCH, null, null)
        );
        $this->assertCount(
            $service->buildSheet('renewal', 2026, self::RENEWAL)['grand_total'],
            $service->records('renewal', 2026, self::RENEWAL, null, null)
        );
    }

    public function test_a_record_names_the_trademark_and_the_date_it_is_counted_on(): void
    {
        $this->seedRecords();
        $service = $this->service();

        $filing = $service->records('local_filing', 2026, null, 1, self::KSA);
        $this->assertCount(1, $filing);
        $this->assertSame('TM - Application', $filing[0]['counted_as']);
        $this->assertSame('2026-01-05', $filing[0]['date']);
        $this->assertSame('Filing Date', $filing[0]['date_label']);
        $this->assertSame('Mark ' . $filing[0]['ticket_id'], $filing[0]['trademark_name']);

        $renewal = $service->records('renewal', 2026, null, 3, self::KSA);
        $this->assertCount(1, $renewal, 'The renewal is counted on its Filed Status Date, not its Renewal Date');
        $this->assertSame('tm - RENEWAL', $renewal[0]['counted_as']);
        $this->assertSame('Published', $renewal[0]['from']);
        $this->assertSame('2026-03-03', $renewal[0]['date']);
        $this->assertSame('Status Date (Filed)', $renewal[0]['date_label']);

        $other = $service->records('other_procedures', 2026, null, 1, self::KSA);
        $this->assertCount(1, $other);
        $this->assertSame('TM - Search', $other[0]['counted_as']);

        $noCountry = $service->records('renewal', 2026, null, null, 0);
        $this->assertNotEmpty($noCountry);
        $this->assertSame(['No Country'], array_values(array_unique(array_column($noCountry, 'country'))));
    }
}
