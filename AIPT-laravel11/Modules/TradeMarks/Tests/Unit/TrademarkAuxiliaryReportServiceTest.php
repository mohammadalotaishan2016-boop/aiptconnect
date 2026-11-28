<?php

namespace Modules\TradeMarks\Tests\Unit;

use Modules\TradeMarks\Services\TrademarkAuxiliaryReportService;
use Tests\TestCase;

class TrademarkAuxiliaryReportServiceTest extends TestCase
{
    public function test_breached_deadline_query_applies_optional_filters_and_ordering(): void
    {
        $input = [
            'countries' => '12',
            'methodes' => '8',
            'associates' => '5',
            'clients' => '17',
            'applicant' => '22',
            'starts_at' => '2026-01-01',
            'ends_at' => '2026-03-31',
        ];

        $query = (new TrademarkAuxiliaryReportService())->buildBreachedDeadlinesQuery($input);
        $sql = $query->toSql();

        $this->assertStringContainsString('`deadline_dates_messages`.`country_id` = ?', $sql);
        $this->assertStringContainsString('`deadline_dates_messages`.`applicant_id` = ?', $sql);
        $this->assertStringContainsString('`deadline_dates_messages`.`date` between ? and ?', $sql);
        $this->assertStringContainsString('order by `deadline_dates_messages`.`date` asc', $sql);
        $this->assertSame([12, 8, 5, 17, 22, '2026-01-01', '2026-03-31'], $query->getBindings());
    }

    public function test_breached_deadline_query_skips_empty_filter_values(): void
    {
        $query = (new TrademarkAuxiliaryReportService())->buildBreachedDeadlinesQuery(
            ['countries' => '0', 'starts_at' => '2026-01-01']
        );

        $this->assertSame([], $query->getBindings());
        $this->assertStringNotContainsString('where', $query->toSql());
    }

    public function test_missing_image_query_filters_and_orders_ticket_rows(): void
    {
        $query = (new TrademarkAuxiliaryReportService())->buildTicketsMissingImagesQuery();

        $this->assertStringContainsString('`trade_mark_tickets`.`img_paths` is null', $query->toSql());
        $this->assertStringContainsString('order by `trade_mark_tickets`.`filing_date` asc', $query->toSql());
    }
}
