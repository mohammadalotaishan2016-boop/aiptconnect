<?php

namespace Modules\TradeMarks\Tests\Unit;

use Illuminate\Support\Facades\Cache;
use Mockery;
use Modules\TradeMarks\Services\TrademarkListingService;
use Tests\TestCase;

class TrademarkListingServiceTest extends TestCase
{
    public function test_index_and_approved_lists_use_distinct_cache_entries(): void
    {
        Cache::shouldReceive('remember')
            ->once()
            ->with('trademarkstkts_index_user_7_page_3', 300, Mockery::type('Closure'))
            ->andReturn('index results');

        Cache::shouldReceive('remember')
            ->once()
            ->with('trademarkstkts_approved_user_7_page_3', 300, Mockery::type('Closure'))
            ->andReturn('approved results');

        $service = new TrademarkListingService();

        $this->assertSame('index results', $service->getIndexTickets(7, false, 3));
        $this->assertSame('approved results', $service->getApprovedTickets(7, false, 3));
    }
}
