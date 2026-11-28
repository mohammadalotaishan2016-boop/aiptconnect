<?php

namespace Modules\TradeMarks\Tests\Unit;

use Modules\TradeMarks\Services\ClientManagementService;
use Tests\TestCase;

class ClientManagementServiceTest extends TestCase
{
    public function test_it_rejects_self_consolidation_without_database_work(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Target client cannot be in the source list');

        (new ClientManagementService())->consolidate(9, [9], 'Test User');
    }
}
