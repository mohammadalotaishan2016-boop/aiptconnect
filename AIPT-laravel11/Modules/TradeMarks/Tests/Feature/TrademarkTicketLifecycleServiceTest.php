<?php

namespace Modules\TradeMarks\Tests\Feature;

use App\Models\TradeMarkTicket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\TradeMarks\Services\TrademarkTicketLifecycleService;
use Tests\TestCase;

class TrademarkTicketLifecycleServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_soft_delete_moves_ticket_to_trash_and_returns_its_name(): void
    {
        $ticket = TradeMarkTicket::factory()->create(['trademark_name' => 'Lifecycle Brand']);

        $result = app(TrademarkTicketLifecycleService::class)
            ->softDelete($ticket->id, 1, 'Test User');

        $this->assertSame(['status' => 'soft_deleted', 'trademark_name' => 'Lifecycle Brand'], $result);
        $this->assertSoftDeleted('trade_mark_tickets', ['id' => $ticket->id]);
    }

    public function test_restore_returns_restored_ticket_to_pending_approval(): void
    {
        $ticket = TradeMarkTicket::factory()->create([
            'trademark_name' => 'Restored Brand',
            'approval_status' => 'rejected',
            'deleted_at' => now(),
        ]);

        $result = app(TrademarkTicketLifecycleService::class)
            ->restore($ticket->id, 1, 'Test User');

        $this->assertSame(['status' => 'restored', 'trademark_name' => 'Restored Brand'], $result);
        $this->assertDatabaseHas('trade_mark_tickets', [
            'id' => $ticket->id,
            'approval_status' => 'pending',
            'approved_by' => null,
            'approved_at' => null,
            'deleted_at' => null,
        ]);
    }

    public function test_force_delete_removes_a_trashed_ticket(): void
    {
        $ticket = TradeMarkTicket::factory()->create([
            'trademark_name' => 'Permanently Deleted Brand',
            'deleted_at' => now(),
        ]);

        $result = app(TrademarkTicketLifecycleService::class)
            ->forceDelete($ticket->id, 'Test User');

        $this->assertSame([
            'status' => 'force_deleted',
            'trademark_name' => 'Permanently Deleted Brand',
        ], $result);
        $this->assertDatabaseMissing('trade_mark_tickets', ['id' => $ticket->id]);
    }

    public function test_ticket_delete_action_uses_the_existing_soft_delete_behavior(): void
    {
        $ticket = TradeMarkTicket::factory()->create(['trademark_name' => 'Deleted Brand']);

        $trademarkName = app(TrademarkTicketLifecycleService::class)
            ->deleteTicket($ticket->id, 1, 'Test User');

        $this->assertSame('Deleted Brand', $trademarkName);
        $this->assertSoftDeleted('trade_mark_tickets', ['id' => $ticket->id]);
    }
}
