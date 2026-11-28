<?php

namespace Modules\TradeMarks\Tests\Unit;

use Illuminate\Support\Collection;
use Modules\TradeMarks\Services\TrademarkDashboardService;
use Tests\TestCase;

class TrademarkDashboardServiceTest extends TestCase
{
    public function test_it_builds_chart_payload_with_consistent_labels_counts_and_percentages(): void
    {
        $service = new TrademarkDashboardService();

        $chart = $service->buildChartData(
            collect([
                (object) ['country_name' => 'Example', 'ticket_count' => 3],
            ]),
            collect([
                (object) ['procedure_name' => 'Filing', 'ticket_count' => 2],
            ]),
            collect([
                (object) ['month_year' => '2026-10', 'tickets_created' => 2],
            ]),
            collect([
                (object) ['user_name' => 'Test User', 'tickets_created' => 2],
            ]),
            4
        );

        $this->assertSame(['Example'], $chart['country']['labels']);
        $this->assertSame([3], $chart['country']['data']);
        $this->assertSame([75.0], $chart['country']['percentages']);
        $this->assertSame(['Filing'], $chart['procedure']['labels']);
        $this->assertSame([50.0], $chart['procedure']['percentages']);
        $this->assertSame(['2026-10'], $chart['monthly']['labels']);
        $this->assertSame([0], $chart['monthly']['updated']);
        $this->assertSame(['Test User'], $chart['users']['labels']);
    }

    public function test_it_returns_zero_percentages_when_there_are_no_active_tickets(): void
    {
        $chart = app(TrademarkDashboardService::class)->buildChartData(
            new Collection([(object) ['country_name' => 'Example', 'ticket_count' => 0]]),
            new Collection([(object) ['procedure_name' => 'Filing', 'ticket_count' => 0]]),
            collect(),
            collect(),
            0
        );

        $this->assertSame([0.0], $chart['country']['percentages']);
        $this->assertSame([0.0], $chart['procedure']['percentages']);
    }
}
