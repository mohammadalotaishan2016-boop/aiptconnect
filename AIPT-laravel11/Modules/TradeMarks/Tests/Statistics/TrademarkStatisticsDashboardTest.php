<?php

namespace Modules\TradeMarks\Tests\Statistics;

use Carbon\Carbon;
use Modules\TradeMarks\Services\Statistics\TrademarkStatisticsDashboard;
use Modules\TradeMarks\Support\TrademarkStatisticsLayout as Layout;
use PHPUnit\Framework\TestCase;

/**
 * Forecast, comparison and chart series, checked with exact arithmetic on hand-built reports.
 */
class TrademarkStatisticsDashboardTest extends TestCase
{
    private const PATTERN_2025 = [50, 50, 50, 50, 100, 100, 100, 100, 150, 150, 150, 150];

    /**
     * @param array<string, array<int, int>> $countries label => 12 monthly values
     */
    private function report(int $year, array $countries, string $sheet = 'local_filing', ?int $procedureId = null): array
    {
        $ids = array_flip(Layout::regions()[Layout::REGION_LOCAL]);
        $columns = [];
        $rowTotals = array_fill(1, 12, 0);
        foreach ($countries as $label => $values) {
            $months = array_combine(range(1, 12), $values);
            foreach ($months as $m => $n) {
                $rowTotals[$m] += $n;
            }
            $columns[] = ['country_id' => $ids[$label] ?? crc32($label), 'label' => $label, 'months' => $months, 'total' => array_sum($values)];
        }
        $meta = Layout::sheets()[$sheet];

        return [
            'sheet_key' => $sheet,
            'year' => $year,
            'unit' => 'trademarks created',
            'group' => $meta['group'],
            'procedure_id' => $procedureId,
            'groups' => [['key' => Layout::REGION_LOCAL, 'label' => 'Local', 'columns' => $columns]],
            'row_totals' => $rowTotals,
            'grand_total' => array_sum($rowTotals),
        ];
    }

    private function dashboard(array $report, array $history, string $today, ?string $dataThrough = null, ?string $coverageStart = null, array $cells = [], array $groups = [], array $names = []): TrademarkStatisticsDashboard
    {
        return new TrademarkStatisticsDashboard($report, $history, $cells, $groups, $names, $coverageStart, $dataThrough, Carbon::parse($today));
    }

    private function zeros(): array
    {
        return array_fill(0, 12, 0);
    }

    private function doubledThroughJulyWithPartialAugust(): array
    {
        return [100, 100, 100, 100, 200, 200, 200, 50, 0, 0, 0, 0];
    }

    // ------------------------------------------------------------ complete months

    public function test_complete_months_follow_today_or_the_older_data_horizon(): void
    {
        $report = $this->report(2026, ['KSA' => $this->zeros()]);

        $this->assertSame(9, $this->dashboard($report, [], '2026-10-09')->completedMonths(2026));
        $this->assertSame(7, $this->dashboard($report, [], '2026-10-09', '2026-08-08')->completedMonths(2026));
        $this->assertSame(7, $this->dashboard($report, [], '2026-10-09', '2026-07-31')->completedMonths(2026), 'Data through the last day completes the month');
        $this->assertSame(6, $this->dashboard($report, [], '2026-10-09', '2026-07-30')->completedMonths(2026));
        $this->assertSame(2, $this->dashboard($report, [], '2024-02-29')->completedMonths(2024), 'Leap day completes February');
        $this->assertSame(9, $this->dashboard($report, [], '2026-10-09', '2027-01-15')->completedMonths(2026), 'A horizon after today is ignored');
        $this->assertSame(12, $this->dashboard($report, [], '2026-10-09')->completedMonths(2025));
        $this->assertSame(0, $this->dashboard($report, [], '2026-10-09')->completedMonths(2027));
        $this->assertSame(1, $this->dashboard($report, [], '2026-01-31 08:00')->completedMonths(2026), 'The last day of a month completes it');
        $this->assertSame(0, $this->dashboard($report, [], '2026-01-30')->completedMonths(2026));
    }

    // ------------------------------------------------------------ forecast

    public function test_seasonal_forecast_scales_this_year_by_last_years_pattern(): void
    {
        $report = $this->report(2026, ['KSA' => $this->doubledThroughJulyWithPartialAugust()]);
        $history = [2025 => $this->report(2025, ['KSA' => self::PATTERN_2025])];

        $forecast = $this->dashboard($report, $history, '2026-08-15')->forecast();

        $this->assertSame('seasonal', $forecast['method']);
        $this->assertSame([2025], $forecast['pattern_years']);
        $this->assertSame(7, $forecast['completed_months']);
        $this->assertSame(1000, $forecast['actual_ytd'], 'The partial August is not part of the model');
        $this->assertEquals([8 => 200.0, 9 => 300.0, 10 => 300.0, 11 => 300.0, 12 => 300.0], $forecast['months']);
        $this->assertSame(1400, $forecast['remaining']);
        $this->assertSame(2400, $forecast['projected_total']);
        $this->assertSame(TrademarkStatisticsDashboard::FORECAST_MIN_BAND, $forecast['band'], 'A perfect fit still gets the minimum range');
        $this->assertSame(2330, $forecast['low']);
        $this->assertSame(2470, $forecast['high']);
        $this->assertStringContainsString('August is still in progress', $forecast['explanation']);
    }

    public function test_seasonal_pattern_averages_complete_reliable_years_and_measures_error(): void
    {
        $report = $this->report(2026, ['KSA' => [120, 80, 100, 100, 100, 100, 0, 0, 0, 0, 0, 0]]);
        $history = [
            2023 => $this->report(2023, ['KSA' => array_fill(0, 12, 0)]),
            2024 => $this->report(2024, ['KSA' => array_fill(0, 12, 10)]),
            2025 => $this->report(2025, ['KSA' => array_fill(0, 12, 30)]),
        ];

        $forecast = $this->dashboard($report, $history, '2026-07-01')->forecast();

        $this->assertSame([2024, 2025], $forecast['pattern_years'], '2023 has no data and is skipped');
        $this->assertSame(600, $forecast['actual_ytd']);
        $this->assertEqualsWithDelta(100.0, $forecast['months'][7], 0.001, 'A flat pattern projects the YTD monthly average');
        $this->assertSame(1200, $forecast['projected_total']);
        $this->assertEqualsWithDelta((0.2 + 0.2) / 6, $forecast['band'], 0.001, 'Mean absolute error of Jan (+20%) and Feb (-20%) over six months');
    }

    public function test_incomplete_previous_year_falls_back_to_recent_average_and_blocks_comparison(): void
    {
        $report = $this->report(2026, ['KSA' => $this->doubledThroughJulyWithPartialAugust()]);
        $history = [2025 => $this->report(2025, ['KSA' => self::PATTERN_2025])];
        $dashboard = $this->dashboard($report, $history, '2026-08-15', null, '2025-11-08 09:00:00');

        $data = $dashboard->build();
        $forecast = $data['forecast'];

        $this->assertSame('recent_average', $forecast['method']);
        $this->assertEquals([8 => 200.0, 9 => 200.0, 10 => 200.0, 11 => 200.0, 12 => 200.0], $forecast['months']);
        $this->assertSame(2000, $forecast['projected_total']);
        $this->assertTrue($data['previous_incomplete']);
        $this->assertFalse($data['comparison']['reliable']);
        $this->assertNull($data['comparison']['change_pct']);
        $this->assertNull($data['movers']);
        $this->assertSame([null, null, null, null, null, null, null, null, null, null, 150, 150], $data['previous_total'], 'Months before the audit log started are not plotted');
        $this->assertSame('08 Nov 2025', $data['coverage_start']);
        $texts = implode(' ', array_column($data['insights'], 'text'));
        $this->assertStringContainsString('2025 is incomplete', $texts);
        $this->assertStringNotContainsString('% on 2025', $texts);
    }

    public function test_recent_average_borrows_last_years_final_months_when_needed(): void
    {
        $report = $this->report(2026, ['KSA' => [100, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0]]);
        $history = [2025 => $this->report(2025, ['KSA' => self::PATTERN_2025])];

        $forecast = $this->dashboard($report, $history, '2026-02-10')->forecast();

        $this->assertSame('recent_average', $forecast['method'], 'January carries only 4% of the pattern, too little to scale from');
        $this->assertEqualsWithDelta((100 + 150 + 150) / 3, $forecast['months'][2], 0.05);
        $this->assertCount(11, $forecast['months']);
    }

    public function test_no_complete_month_uses_last_years_total_when_last_year_is_complete(): void
    {
        $report = $this->report(2026, ['KSA' => [40, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0]]);
        $history = [2025 => $this->report(2025, ['KSA' => self::PATTERN_2025])];

        $forecast = $this->dashboard($report, $history, '2026-01-20')->forecast();

        $this->assertSame('previous_year', $forecast['method']);
        $this->assertSame(1200, $forecast['projected_total']);
        $this->assertCount(12, $forecast['months']);
        $this->assertEqualsWithDelta(50.0, $forecast['months'][1], 0.001);

        $nextYear = $this->dashboard($this->report(2027, ['KSA' => $this->zeros()]), [2026 => $report, 2025 => $history[2025]], '2026-01-20')->forecast();
        $this->assertNull($nextYear, 'Two years ahead with an unfinished last year is not forecast');
    }

    public function test_finished_year_and_no_activity_have_no_forecast(): void
    {
        $past = $this->report(2025, ['KSA' => self::PATTERN_2025]);
        $this->assertNull($this->dashboard($past, [], '2026-10-09')->forecast());

        $empty = $this->dashboard($this->report(2026, ['KSA' => $this->zeros()]), [2025 => $this->report(2025, ['KSA' => $this->zeros()])], '2026-10-09');
        $this->assertNull($empty->forecast());
        $data = $empty->build();
        $this->assertFalse($data['has_data']);
        $this->assertSame([], $data['insights']);
        $this->assertSame([], $data['pareto']);
        $this->assertNull($data['kpis']['top5_share']);
        $this->assertNull($data['kpis']['busiest_month']);
    }

    public function test_range_is_clamped_for_erratic_history(): void
    {
        $report = $this->report(2026, ['KSA' => [1000, 0, 1000, 0, 1000, 0, 0, 0, 0, 0, 0, 0]]);
        $history = [2025 => $this->report(2025, ['KSA' => array_fill(0, 12, 100)])];

        $forecast = $this->dashboard($report, $history, '2026-07-01')->forecast();

        $this->assertSame(TrademarkStatisticsDashboard::FORECAST_MAX_BAND, $forecast['band']);
        $this->assertLessThan($forecast['projected_total'], $forecast['low']);
        $this->assertGreaterThan($forecast['projected_total'], $forecast['high']);
    }

    // ------------------------------------------------------------ series

    public function test_series_stop_at_the_last_reported_month_and_forecast_joins_the_actuals(): void
    {
        $report = $this->report(2026, ['KSA' => $this->doubledThroughJulyWithPartialAugust()]);
        $history = [2025 => $this->report(2025, ['KSA' => self::PATTERN_2025])];

        $data = $this->dashboard($report, $history, '2026-08-15')->build();

        $this->assertSame([100, 100, 100, 100, 200, 200, 200, 50, null, null, null, null], $data['total']);
        $this->assertSame([100, 200, 300, 400, 600, 800, 1000, 1050, null, null, null, null], $data['cumulative']);
        $this->assertEquals([null, null, null, null, null, null, null, 200.0, 300.0, 300.0, 300.0, 300.0], $data['forecast_monthly']);

        $timeline = $data['timeline'];
        $this->assertCount(24, $timeline['labels']);
        $this->assertSame('Jan 25', $timeline['labels'][0]);
        $this->assertSame('Dec 26', $timeline['labels'][23]);
        $this->assertSame(50, $timeline['actual'][19], 'Partial August is shown as an actual');
        $this->assertNull($timeline['actual'][20]);
        $this->assertSame(200, $timeline['forecast'][18], 'The forecast starts from the last complete month');
        $this->assertNull($timeline['forecast'][17]);
        $this->assertNull($timeline['moving_average'][0]);
        $this->assertNull($timeline['moving_average'][1]);
        $this->assertEqualsWithDelta(50.0, $timeline['moving_average'][2], 0.001);
        foreach ($timeline['forecast'] as $i => $value) {
            if ($value !== null) {
                $this->assertLessThanOrEqual($value, $timeline['low'][$i]);
                $this->assertGreaterThanOrEqual($value, $timeline['high'][$i]);
            }
        }
    }

    public function test_future_dated_records_extend_the_series(): void
    {
        $report = $this->report(2026, ['KSA' => [10, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 3]]);

        $data = $this->dashboard($report, [], '2026-03-05')->build();

        $this->assertSame(3, $data['total'][11], 'A December record dated in the future is plotted');
        $this->assertSame(0, $data['total'][5], 'Months in between are zero, not gaps');
        $this->assertSame(10, $data['total'][0]);
    }

    public function test_quarters_label_unfinished_quarters_and_hide_unstarted_ones(): void
    {
        $report = $this->report(2026, ['KSA' => $this->doubledThroughJulyWithPartialAugust()]);
        $history = [2025 => $this->report(2025, ['KSA' => self::PATTERN_2025])];

        $quarters = $this->dashboard($report, $history, '2026-08-15')->build()['quarters'];

        $this->assertSame(['Q1', 'Q2', 'Q3 (to date)', 'Q4'], $quarters['labels']);
        $this->assertSame([300, 500, 250, null], $quarters['current']);
        $this->assertSame([150, 250, 350, 450], $quarters['previous']);
    }

    public function test_comparison_uses_complete_months_only(): void
    {
        $report = $this->report(2026, ['KSA' => $this->doubledThroughJulyWithPartialAugust()]);
        $history = [2025 => $this->report(2025, ['KSA' => self::PATTERN_2025])];

        $comparison = $this->dashboard($report, $history, '2026-08-15')->build()['comparison'];

        $this->assertSame(7, $comparison['months']);
        $this->assertSame('January – July', $comparison['period']);
        $this->assertSame(1000, $comparison['current']);
        $this->assertSame(500, $comparison['previous']);
        $this->assertSame(100.0, $comparison['change_pct']);

        $this->assertSame('January', $this->dashboard($report, $history, '2026-02-03')->build()['comparison']['period']);
        $this->assertNull($this->dashboard($report, $history, '2026-01-03')->build()['comparison']);
        $this->assertNull(
            $this->dashboard($report, [2025 => $this->report(2025, ['KSA' => $this->zeros()])], '2026-08-15')->build()['comparison']['change_pct'],
            'No percentage against an empty previous period'
        );
    }

    // ------------------------------------------------------------ rankings

    public function test_movers_rank_gains_and_drops_including_countries_that_disappeared(): void
    {
        $row = fn (int $n) => [$n, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0];
        $report = $this->report(2026, ['KSA' => $row(50), 'EG' => $row(30), 'KW' => $row(5), 'OM' => $row(7)]);
        $history = [2025 => $this->report(2025, ['KSA' => $row(10), 'EG' => $row(0), 'KW' => $row(25), 'BH' => $row(9), 'OM' => $row(7)])];

        $movers = $this->dashboard($report, $history, '2026-03-01')->build()['movers'];

        $this->assertSame(['KSA', 'EG'], array_column($movers['gainers'], 'label'));
        $this->assertSame([40, 30], array_column($movers['gainers'], 'change'));
        $this->assertNull($movers['gainers'][1]['change_pct'], 'New country has no percentage');
        $this->assertSame(['KW', 'BH'], array_column($movers['decliners'], 'label'));
        $this->assertSame(-100.0, $movers['decliners'][1]['change_pct']);
        $this->assertNotContains('OM', array_column(array_merge($movers['gainers'], $movers['decliners']), 'label'), 'Unchanged countries are not movers');
    }

    public function test_rankings_share_pareto_and_kpis_are_consistent(): void
    {
        $countries = [];
        foreach (['KSA' => 40, 'EG' => 20, 'UAE' => 10, 'BH' => 9, 'SD' => 8, 'LY' => 5, 'KW' => 4, 'OM' => 2, 'ZAN' => 1, 'TANU' => 1, 'OAPI' => 0] as $label => $n) {
            $countries[$label] = [$n, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0];
        }
        $data = $this->dashboard($this->report(2026, $countries), [], '2026-03-01')->build();

        $this->assertSame(['KSA', 'EG', 'UAE'], array_slice(array_column($data['top_countries'], 'label'), 0, 3));
        $this->assertCount(10, $data['top_countries'], 'Countries without data are excluded');
        $this->assertSame('Share by country', $data['share']['title']);
        $this->assertSame('Other countries', end($data['share']['items'])['label']);
        $this->assertSame(2, end($data['share']['items'])['total'], 'ZAN + TANU beyond the top 8');
        $this->assertSame(100, array_sum(array_column($data['share']['items'], 'total')));

        $cumulative = array_column($data['pareto'], 'cumulative_pct');
        $sorted = $cumulative;
        sort($sorted);
        $this->assertSame($sorted, $cumulative);
        $this->assertSame(100.0, end($cumulative));
        $this->assertSame(40.0, $data['kpis']['top_country_share']);
        $this->assertSame(87.0, $data['kpis']['top5_share']);
        $this->assertSame(10, $data['kpis']['active_countries']);
        $this->assertSame(11, $data['kpis']['listed_countries']);
        $this->assertSame(50, $data['kpis']['monthly_average'], 'January (100) and February (0) are complete on 1 March');
        $this->assertSame('January', $data['kpis']['busiest_month']);
        $this->assertSame(40, $data['heatmap']['max']);
        $this->assertCount(10, $data['heatmap']['rows']);
    }

    public function test_procedure_breakdown_and_mix_on_the_general_sheet(): void
    {
        $report = $this->report(2026, ['KSA' => [6, 4, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0]], 'general');
        $cells = [
            ['procedure_id' => 209, 'country_id' => 34, 'year' => 2026, 'month' => 1, 'n' => 3],
            ['procedure_id' => 951, 'country_id' => 34, 'year' => 2026, 'month' => 1, 'n' => 2],
            ['procedure_id' => null, 'country_id' => 34, 'year' => 2026, 'month' => 1, 'n' => 1],
            ['procedure_id' => 5555, 'country_id' => 34, 'year' => 2026, 'month' => 2, 'n' => 4],
            ['procedure_id' => 209, 'country_id' => 34, 'year' => 2025, 'month' => 2, 'n' => 99],
        ];
        $groups = ['' => 'other', '209' => 'filing', '951' => 'renewal', '5555' => 'other'];
        $names = [209 => 'TM - Application', 951 => 'TM - Renewal'];

        $data = $this->dashboard($report, [], '2026-03-01', null, null, $cells, $groups, $names)->build();

        $this->assertSame(
            [['label' => 'Procedure #5555', 'total' => 4], ['label' => 'TM - Application', 'total' => 3], ['label' => 'TM - Renewal', 'total' => 2], ['label' => 'No procedure', 'total' => 1]],
            $data['procedures']
        );
        $mix = array_column($data['procedure_mix'], 'months', 'key');
        $this->assertSame([3, 0], array_slice($mix['filing'], 0, 2));
        $this->assertSame([2, 0], array_slice($mix['renewal'], 0, 2));
        $this->assertSame([1, 4], array_slice($mix['other'], 0, 2));

        $filtered = $this->dashboard($this->report(2026, ['KSA' => $this->zeros()], 'general', 209), [], '2026-03-01', null, null, $cells, $groups, $names)->build();
        $this->assertSame([], $filtered['procedures']);
        $this->assertNull($filtered['procedure_mix']);
        $this->assertNull($this->dashboard($this->report(2026, ['KSA' => $this->zeros()], 'renewal'), [], '2026-03-01')->build()['procedure_mix']);
    }

    public function test_insights_wording_depends_on_whether_the_year_is_finished(): void
    {
        $history = [2024 => $this->report(2024, ['KSA' => array_fill(0, 12, 5)])];
        $finished = $this->dashboard($this->report(2025, ['KSA' => self::PATTERN_2025]), $history, '2026-10-09')->build();
        $running = $this->dashboard($this->report(2026, ['KSA' => $this->doubledThroughJulyWithPartialAugust()]), [2025 => $this->report(2025, ['KSA' => self::PATTERN_2025])], '2026-08-15')->build();

        $finishedText = implode(' ', array_column($finished['insights'], 'text'));
        $runningText = implode(' ', array_column($running['insights'], 'text'));

        $this->assertStringContainsString('Busiest month: September', $finishedText);
        $this->assertStringNotContainsString('Projected', $finishedText);
        $this->assertStringContainsString('Full year 2025 is up', $finishedText);
        $this->assertStringContainsString('Busiest month so far', $runningText);
        $this->assertStringContainsString('Projected 2026 total: about 2,400 (range 2,330 – 2,470)', $runningText);
        $this->assertStringContainsString('January – July 2026 is up 100% on 2025', $runningText);
    }

    public function test_waterfall_starts_at_last_year_and_closes_on_this_year(): void
    {
        $row = fn (int $n) => [$n, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0];
        $report = $this->report(2026, ['KSA' => $row(200), 'UAE' => $row(50), 'EG' => $row(10)]);
        $history = [2025 => $this->report(2025, ['KSA' => $row(100), 'UAE' => $row(80), 'EG' => $row(10)])];

        $wf = $this->dashboard($report, $history, '2026-03-01')->build()['waterfall'];

        $this->assertSame(['January – February 2025', 'KSA', 'UAE', 'January – February 2026'], $wf['labels']);
        $this->assertSame([100, -30], [$wf['steps'][1]['change'], $wf['steps'][2]['change']]);
        $this->assertSame(190, $wf['start'][0]);
        $this->assertSame(260, $wf['end'][3]);
        $this->assertSame(190 + 100 - 30, $wf['end'][3]);
        $this->assertNull($this->dashboard($report, $history, '2026-03-01', null, '2025-11-08')->build()['waterfall']);
    }

    public function test_rank_race_puts_the_busiest_country_first_each_month(): void
    {
        $report = $this->report(2026, [
            'KSA' => [10, 1, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0],
            'UAE' => [3, 20, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0],
        ]);

        $ranks = $this->dashboard($report, [], '2026-03-01')->build()['ranks'];

        $this->assertSame(['Jan', 'Feb', 'Mar'], $ranks['months']);
        $byLabel = array_column($ranks['series'], 'ranks', 'label');
        $this->assertSame([1, 2, 1], $byLabel['KSA']);
        $this->assertSame([2, 1, 2], $byLabel['UAE']);
        $this->assertNull($this->dashboard($this->report(2026, ['KSA' => [10, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0]]), [], '2026-03-01')->build()['ranks']);
    }

    public function test_mix_over_time_is_null_on_a_single_region_sheet(): void
    {
        $this->assertNull($this->dashboard($this->report(2026, ['KSA' => [10, 5, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0]]), [], '2026-03-01')->build()['mix_over_time']);
    }
}
