<?php

namespace Modules\TradeMarks\Tests\Unit;

use Modules\TradeMarks\Services\TrademarkStatusDeadlineService;
use Tests\TestCase;
use Carbon\Carbon;

class TrademarkStatusDeadlineServiceTest extends TestCase
{
    public function test_it_calculates_a_deadline_for_a_status_without_a_saved_deadline(): void
    {
        config([
            'trademarks.email_sync.status_deadline_days' => [42 => 14],
            'trademarks.email_sync.status_deadline_default_days' => null,
        ]);

        $displayData = app(TrademarkStatusDeadlineService::class)->buildTicketDisplayData(
            collect(),
            [],
            42,
            '2026-01-01'
        );

        $this->assertNull($displayData['currentStatusDeadline']);
        $this->assertSame('2026-01-01', $displayData['deadlineStartDate']);
        $this->assertSame('2026-01-15', $displayData['shownDeadlineDate']);
        $this->assertSame(14, $displayData['currentStatusDeadlineDays']);
        $this->assertFalse($displayData['deadlineIsDone']);
    }

    public function test_it_uses_the_saved_deadline_and_status_action_date_when_available(): void
    {
        config([
            'trademarks.email_sync.status_deadline_days' => [42 => 14],
            'trademarks.email_sync.status_deadline_default_days' => null,
        ]);

        $deadline = (object) [
            'methode_id' => 42,
            'action_date' => '2026-01-02',
            'date' => '2026-02-10',
            'current_status' => 1,
            'completed_at' => null,
        ];
        $statusEvent = [
            'to_id' => 42,
            'done_at' => '2026-01-01 00:00:00',
            'entered_at' => '2026-01-03 00:00:00',
        ];

        $displayData = app(TrademarkStatusDeadlineService::class)->buildTicketDisplayData(
            collect([$deadline]),
            [$statusEvent],
            42,
            '2025-12-31'
        );

        $this->assertSame($deadline, $displayData['currentStatusDeadline']);
        $this->assertSame($statusEvent, $displayData['currentStatusEvent']);
        $this->assertSame('2026-01-02', $displayData['deadlineStartDate']);
        $this->assertSame('2026-02-10', $displayData['shownDeadlineDate']);
        $this->assertFalse($displayData['deadlineIsDone']);
    }

    public function test_custom_deadline_notification_date_is_two_days_before_due_date_when_possible(): void
    {
        $dates = app(TrademarkStatusDeadlineService::class)->calculateDeadlineDates(
            Carbon::parse('2026-01-01'),
            Carbon::parse('2026-01-10')
        );

        $this->assertSame(['date' => '2026-01-10', 'predate' => '2026-01-08'], $dates);
    }

    public function test_custom_deadline_notification_date_does_not_precede_a_short_action_window(): void
    {
        $dates = app(TrademarkStatusDeadlineService::class)->calculateDeadlineDates(
            Carbon::parse('2026-01-09'),
            Carbon::parse('2026-01-10')
        );

        $this->assertSame(['date' => '2026-01-10', 'predate' => '2026-01-10'], $dates);
    }
}
