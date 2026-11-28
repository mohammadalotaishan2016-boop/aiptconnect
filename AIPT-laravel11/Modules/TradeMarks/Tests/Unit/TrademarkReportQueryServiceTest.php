<?php

namespace Modules\TradeMarks\Tests\Unit;

use Modules\TradeMarks\Services\TrademarkReportQueryService;
use Tests\TestCase;

class TrademarkReportQueryServiceTest extends TestCase
{
    public function test_actions_timeline_query_keeps_date_and_filter_constraints(): void
    {
        $service = new TrademarkReportQueryService();
        $input = [
            'clients' => 15,
            'procedures' => 4,
        ];

        $query = $service->buildActionsTimelineQuery($input, '2026-01-01', '2026-01-31');
        $sql = $query->toSql();

        $this->assertStringContainsString('DATE(COALESCE(tcl.effective_at, tcl.created_at)) between ?', $sql);
        $this->assertStringContainsString('`tmt`.`client_id` = ?', $sql);
        $this->assertStringContainsString('`tmt`.`procedure_id` = ?', $sql);
        $this->assertSame([
            'methode_id',
            'procedure_id',
            '2026-01-01',
            '2026-01-31',
            'methode_id',
            'procedure_id',
            15,
            4,
        ], $query->getBindings());
    }

    public function test_report_filters_apply_search_and_date_ranges_to_the_ticket_query(): void
    {
        $service = new TrademarkReportQueryService();
        $input = [
            'search' => 'AIPT-42',
            'type' => 2,
            'starts_at' => '2025-01-01',
            'ends_at' => '2025-12-31',
        ];
        $query = $service->buildTrademarkReportBaseQuery();

        $service->applyTrademarkReportFilters($query, $input, true);

        $this->assertStringContainsString('`trade_mark_tickets`.`aiptref` = ?', $query->toSql());
        $this->assertStringContainsString('`trade_mark_tickets`.`filing_date` between ? and ?', $query->toSql());
        $bindings = $query->getBindings();
        $this->assertContains('AIPT-42', $bindings);
        $startPos = array_search('2025-01-01', $bindings, true);
        $endPos = array_search('2025-12-31', $bindings, true);
        $this->assertNotFalse($startPos);
        $this->assertNotFalse($endPos);
        $this->assertLessThan($endPos, $startPos);
    }

    public function test_pdf_export_query_is_scoped_to_requested_ids_and_sorted(): void
    {
        $query = (new TrademarkReportQueryService())->buildPdfExportQuery([14, 21]);

        $this->assertStringContainsString('`trade_mark_tickets`.`id` in (?, ?)', $query->toSql());
        $this->assertStringContainsString('order by `trade_mark_tickets`.`id` asc', $query->toSql());
        $this->assertSame([14, 21], $query->getBindings());
    }
}
