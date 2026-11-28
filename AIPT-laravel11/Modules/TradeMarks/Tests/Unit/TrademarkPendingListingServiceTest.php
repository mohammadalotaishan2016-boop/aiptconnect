<?php

namespace Modules\TradeMarks\Tests\Unit;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Modules\TradeMarks\Services\TrademarkPendingListingService;
use Tests\TestCase;

class TrademarkPendingListingServiceTest extends TestCase
{
    public function test_missing_approval_schema_returns_empty_page_and_migration_warning(): void
    {
        Schema::shouldReceive('hasColumn')
            ->once()
            ->with('trade_mark_tickets', 'approval_status')
            ->andReturn(false);

        Cache::shouldReceive('remember')
            ->times(4)
            ->andReturnUsing(function ($key, $seconds, $callback) {
                return $key === 'trademarkstkts_pending_page_1'
                    ? $callback()
                    : collect();
            });

        $filters = array_fill_keys([
            'id',
            'aiptref',
            'clientref',
            'trademark_name',
            'class',
            'client_id',
            'country_id',
            'procedure_id',
            'client_name',
            'country_name',
            'procedure_name',
            'has_opponent',
            'is_related_to_case',
            'per_page',
        ], null);

        $result = app(TrademarkPendingListingService::class)->getPage($filters, 1, false, new User());

        $this->assertSame(0, $result['trademarkstkts']->total());
        $this->assertStringContainsString('Approval system not yet initialized', $result['warning']);
        $this->assertNull($result['selectedClient']);
        $this->assertArrayHasKey('pendingColumns', $result);
        $this->assertArrayHasKey('pendingColumnsMeta', $result);
    }
}
