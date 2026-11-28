<?php

namespace Modules\TradeMarks\Tests\Unit;

use Modules\TradeMarks\Services\ProcedureManagementService;
use Tests\TestCase;

class ProcedureManagementServiceTest extends TestCase
{
    public function test_it_rejects_self_consolidation_without_database_work(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Target procedure cannot be in the source list');

        (new ProcedureManagementService())->consolidate(12, [12], 'Test User');
    }
}
