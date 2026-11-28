<?php

namespace Modules\TradeMarks\Tests\Unit;

use Modules\TradeMarks\Services\AssociateManagementService;
use Tests\TestCase;

class AssociateManagementServiceTest extends TestCase
{
    public function test_it_normalizes_optional_associate_codes(): void
    {
        $service = new AssociateManagementService();

        $this->assertSame('LAW-001', $service->normalizeCode(' law-001 '));
        $this->assertNull($service->normalizeCode(null));
        $this->assertNull($service->normalizeCode(' '));
    }

    public function test_it_rejects_self_consolidation_before_touching_persistence(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Target associate cannot be in the source list');

        (new AssociateManagementService())->consolidate(3, [3], 'Test User');
    }
}
