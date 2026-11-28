<?php

namespace Modules\TradeMarks\Tests\Unit;

use Modules\TradeMarks\Services\TrademarkTicketDetailsService;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class TrademarkTicketDetailsServiceTest extends TestCase
{
    public function test_ticket_query_preserves_case_opponent_aggregates_and_soft_delete_filter(): void
    {
        $query = (new TrademarkTicketDetailsService())->buildTicketDetailsQuery(34832);
        $sql = $query->toSql();

        $this->assertStringContainsString('`trade_mark_tickets`.`id` = ?', $sql);
        $this->assertStringContainsString('`trade_mark_tickets`.`deleted_at` is null', $sql);
        $this->assertStringContainsString('MAX(CASE WHEN li_cases_ids.case_id IS NOT NULL THEN 1 ELSE 0 END) as is_related_to_case', $sql);
        $this->assertStringContainsString('MAX(CASE WHEN li_opponent_trademarks.id IS NOT NULL THEN 1 ELSE 0 END) as has_opponent', $sql);
        $this->assertSame([2, 34832], $query->getBindings());
    }

    public function test_show_auxiliary_data_keeps_file_feature_disabled_without_its_migration(): void
    {
        Schema::shouldReceive('hasTable')
            ->once()
            ->with('trademark_ticket_files')
            ->andReturn(false);

        $data = (new TrademarkTicketDetailsService())->getShowAuxiliaryData(34832);

        $this->assertFalse($data['ticketFilesEnabled']);
        $this->assertTrue($data['ticketFiles']->isEmpty());
        $this->assertTrue($data['rolesList']->isEmpty());
        $this->assertTrue($data['usersList']->isEmpty());
    }
}
