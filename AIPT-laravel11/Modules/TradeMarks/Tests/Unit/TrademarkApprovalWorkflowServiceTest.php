<?php

namespace Modules\TradeMarks\Tests\Unit;

use InvalidArgumentException;
use Modules\TradeMarks\Services\TrademarkApprovalWorkflowService;
use Tests\TestCase;

class TrademarkApprovalWorkflowServiceTest extends TestCase
{
    public function test_it_normalizes_pending_filing_numbers_and_empty_values(): void
    {
        $service = new TrademarkApprovalWorkflowService();

        [$update, $display, $meta] = $service->pendingFieldUpdate('filing_no', '  2026/123  ');
        $this->assertSame(['filing_no' => '2026/123'], $update);
        $this->assertSame('2026/123', $display);
        $this->assertSame(['value' => '2026/123'], $meta);

        [$emptyUpdate, $emptyDisplay, $emptyMeta] = $service->pendingFieldUpdate('filing_no', '   ');
        $this->assertSame(['filing_no' => null], $emptyUpdate);
        $this->assertSame('', $emptyDisplay);
        $this->assertSame(['value' => null], $emptyMeta);
    }

    public function test_it_formats_pending_date_updates_for_the_ajax_response(): void
    {
        $service = new TrademarkApprovalWorkflowService();

        [$update, $display, $meta] = $service->pendingFieldUpdate('filing_date', '2026-10-12');

        $this->assertSame(['filing_date' => '2026-10-12'], $update);
        $this->assertSame('Oct 12, 2026', $display);
        $this->assertSame(['value' => '2026-10-12'], $meta);
    }

    public function test_it_rejects_oversized_filing_numbers_and_unsupported_fields(): void
    {
        $service = new TrademarkApprovalWorkflowService();

        try {
            $service->pendingFieldUpdate('filing_no', str_repeat('X', 256));
            $this->fail('Expected overlong filing number to be rejected.');
        } catch (InvalidArgumentException $exception) {
            $this->assertSame('Filing no too long', $exception->getMessage());
        }

        $this->expectException(InvalidArgumentException::class);
        $service->updatePendingField(1, 'trademark_name', 'forbidden');
    }
}
