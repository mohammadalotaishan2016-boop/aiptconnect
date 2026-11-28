<?php

namespace Modules\TradeMarks\Tests\Unit;

use Modules\TradeMarks\Services\TrademarkHomeDashboardService;
use Tests\TestCase;

class TrademarkHomeDashboardServiceTest extends TestCase
{
    public function test_it_caps_dashboard_performance_scores_at_one_hundred(): void
    {
        $service = new TrademarkHomeDashboardService();

        $this->assertSame(0, $service->calculatePerformanceScore(0, 0));
        $this->assertSame(50, $service->calculatePerformanceScore(160, 0));
        $this->assertSame(100, $service->calculatePerformanceScore(200, 40));
    }
}
