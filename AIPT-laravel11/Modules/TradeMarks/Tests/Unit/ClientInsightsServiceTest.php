<?php

namespace Modules\TradeMarks\Tests\Unit;

use Modules\TradeMarks\Services\ClientInsightsService;
use Tests\TestCase;

class ClientInsightsServiceTest extends TestCase
{
    public function test_it_classifies_professional_report_statuses(): void
    {
        $service = new ClientInsightsService();

        $this->assertSame('active', $service->classifyTrademarkStatus('Registered'));
        $this->assertSame('pending', $service->classifyTrademarkStatus('Application pending'));
        $this->assertSame('expired', $service->classifyTrademarkStatus('Cancelled'));
        $this->assertNull($service->classifyTrademarkStatus('Under review'));
    }
}
