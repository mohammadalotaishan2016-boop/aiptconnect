<?php

namespace Modules\CompanyTasks\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Modules\CompanyTasks\Entities\Board;
use Modules\CompanyTasks\Entities\BoardColumn;
use Modules\CompanyTasks\Entities\Ticket;
use Modules\CompanyTasks\Entities\TicketColumnState;
use Modules\CompanyTasks\Events\TicketMovedColumn;
use Modules\CompanyTasks\Events\TicketUpdated;
use Modules\CompanyTasks\Services\AuditLogger;

class KanbanController extends Controller
{
    public function index(Request $request): Renderable
    {
        $board = $this->ensureDefaultBoard();
        $columns = $board->columns()->get();

        $tickets = Ticket::query()
            ->where('board_id', $board->id)
            ->whereNull('deleted_at')
            ->whereNull('parent_id')
            ->orderByRaw("FIELD(status,'open','in_progress','blocked','done','cancelled','draft')")
            ->orderByDesc('id')
            ->get()
            ->groupBy('column_id');

        return view('companytasks::kanban.index', [
            'board' => $board,
            'columns' => $columns,
            'ticketsByColumn' => $tickets,
        ]);
    }

    public function move(Request $request, Ticket $ticket, AuditLogger $audit): JsonResponse
    {
        $data = $request->validate([
            'to_column_id' => ['required', 'exists:ct_board_columns,id'],
        ]);

        $toColumn = BoardColumn::query()->whereKey((int) $data['to_column_id'])->firstOrFail();
        $fromColumnId = $ticket->column_id ? (int) $ticket->column_id : null;

        if ($ticket->board_id !== $toColumn->board_id) {
            return response()->json(['message' => 'Ticket and column are not on the same board.'], 422);
        }

        if ($toColumn->wip_limit !== null) {
            $count = Ticket::query()
                ->where('board_id', $toColumn->board_id)
                ->where('column_id', $toColumn->id)
                ->whereNull('deleted_at')
                ->count();
            if ($count >= (int) $toColumn->wip_limit) {
                return response()->json(['message' => 'WIP limit reached for this column.'], 422);
            }
        }

        DB::transaction(function () use ($ticket, $toColumn, $fromColumnId, $audit) {
            $ticket->update([
                'column_id' => $toColumn->id,
                'board_id' => $toColumn->board_id,
            ]);

            TicketColumnState::create([
                'ticket_id' => $ticket->id,
                'from_column_id' => $fromColumnId,
                'to_column_id' => $toColumn->id,
                'moved_by' => auth()->id(),
            ]);

            $audit->ticket($ticket, 'moved_column', ['column_id' => $fromColumnId], ['column_id' => $toColumn->id]);
        });

        $ticket->refresh();
        try {
            event(new TicketMovedColumn($ticket, $fromColumnId, (int) $toColumn->id));
        } catch (\Throwable $e) {
            Log::warning('CompanyTasks broadcast failed (TicketMovedColumn)', [
                'ticket_id' => $ticket->id,
                'from_column_id' => $fromColumnId,
                'to_column_id' => (int) $toColumn->id,
                'error' => $e->getMessage(),
            ]);
        }
        try {
            event(new TicketUpdated($ticket));
        } catch (\Throwable $e) {
            Log::warning('CompanyTasks broadcast failed (TicketUpdated:move)', [
                'ticket_id' => $ticket->id,
                'error' => $e->getMessage(),
            ]);
        }

        return response()->json(['ok' => true]);
    }

    private function ensureDefaultBoard(): Board
    {
        $board = Board::query()->where('scope_type', 'department')->orderBy('id')->first();
        if ($board) {
            return $board;
        }

        return DB::transaction(function () {
            $board = Board::create([
                'name' => 'Company Tasks',
                'scope_type' => 'department',
                'department_id' => null,
                'team_id' => null,
                'owner_user_id' => null,
            ]);

            $defaults = [
                ['name' => 'To do', 'position' => 10],
                ['name' => 'In progress', 'position' => 20],
                ['name' => 'Blocked', 'position' => 30],
                ['name' => 'Done', 'position' => 40],
            ];
            foreach ($defaults as $col) {
                BoardColumn::create([
                    'board_id' => $board->id,
                    'name' => $col['name'],
                    'position' => $col['position'],
                    'wip_limit' => null,
                ]);
            }

            return $board;
        });
    }
}

