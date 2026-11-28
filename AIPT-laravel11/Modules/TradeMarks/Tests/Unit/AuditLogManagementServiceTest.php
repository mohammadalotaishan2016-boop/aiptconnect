<?php

namespace Modules\TradeMarks\Tests\Unit;

use Carbon\Carbon;
use Modules\TradeMarks\Services\AuditLogManagementService;
use Tests\TestCase;

class AuditLogManagementServiceTest extends TestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_it_calculates_audit_range_start_from_the_requested_day_count(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-10-12 14:00:00'));

        $startDate = (new AuditLogManagementService())->resolveStartDate(30);

        $this->assertSame('2026-09-12 14:00:00', $startDate->toDateTimeString());
    }
}
