<?php

namespace Modules\TradeMarks\Tests\Unit;

use Modules\TradeMarks\Services\ApplicantManagementService;
use Tests\TestCase;

class ApplicantManagementServiceTest extends TestCase
{
    public function test_it_normalizes_optional_applicant_codes(): void
    {
        $service = new ApplicantManagementService();

        $this->assertSame('APP-001', $service->normalizeCode('  app-001  '));
        $this->assertNull($service->normalizeCode(null));
        $this->assertNull($service->normalizeCode('   '));
    }

    public function test_it_rejects_self_consolidation_without_starting_database_work(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Target applicant cannot be in the source list');

        (new ApplicantManagementService())->consolidate(7, [7], 'Test User');
    }
}
