<?php

namespace Modules\TradeMarks\Tests\Unit;

use Modules\TradeMarks\Services\TrademarkClientExportService;
use Tests\TestCase;

class TrademarkClientExportServiceTest extends TestCase
{
    public function test_client_trademark_preview_query_applies_client_and_date_range(): void
    {
        $query = (new TrademarkClientExportService())
            ->buildTrademarkPreviewQuery(25, '2026-01-01', '2026-01-31');

        $this->assertStringContainsString('`trade_mark_tickets`.`client_id` = ?', $query->toSql());
        $this->assertStringContainsString('`trade_mark_tickets`.`created_at` between ? and ?', $query->toSql());
        $this->assertStringContainsString('order by `trade_mark_tickets`.`created_at` desc', $query->toSql());
        $this->assertSame([25, '2026-01-01', '2026-01-31'], $query->getBindings());
    }

    public function test_contrast_color_matches_light_and_dark_backgrounds(): void
    {
        $service = new TrademarkClientExportService();

        $this->assertSame('#000000', $service->contrastColor('#ffffff'));
        $this->assertSame('#ffffff', $service->contrastColor('#000000'));
    }
}
