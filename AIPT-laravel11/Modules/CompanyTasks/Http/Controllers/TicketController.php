<?php

namespace Modules\CompanyTasks\Http\Controllers;

use App\Models\User;
use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Modules\CompanyTasks\Entities\ChatParticipant;
use Modules\CompanyTasks\Entities\ChatThread;
use Modules\CompanyTasks\Entities\Ticket;
use Modules\CompanyTasks\Entities\TicketAssignment;
use Modules\CompanyTasks\Entities\TicketResponsibility;
use Modules\CompanyTasks\Entities\TicketReview;
use Modules\CompanyTasks\Events\TicketAssigned;
use Modules\CompanyTasks\Events\TicketUpdated;
use Modules\CompanyTasks\Notifications\TicketAssignedNotification;
use Modules\CompanyTasks\Services\AuditLogger;

class TicketController extends Controller
{
    public function index(Request $request): Renderable
    {
        $q = Ticket::query()->with(['assignee', 'team', 'department'])->whereNull('deleted_at');

        if ($request->filled('status')) {
            $q->where('status', $request->string('status'));
        }
        if ($request->filled('priority')) {
            $q->where('priority', $request->string('priority'));
        }
        if ($request->filled('assignee_id')) {
            $q->where('current_assignee_id', $request->integer('assignee_id'));
        }
        if ($request->filled('team_id')) {
            $q->where('team_id', $request->integer('team_id'));
        }

        $tickets = $q->orderByDesc('id')->paginate(20)->withQueryString();

        return view('companytasks::tickets.index', [
            'tickets' => $tickets,
        ]);
    }

    public function create(): Renderable
    {
        $users = User::query()->orderBy('name')->get();

        return view('companytasks::tickets.create', [
            'users' => $users,
        ]);
    }

    public function store(Request $request, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'priority' => ['required', 'in:low,medium,high,urgent'],
            'status' => ['required', 'in:draft,open,in_progress,blocked,done,cancelled'],
            'due_at' => ['nullable', 'date'],
            'department_id' => ['nullable', 'exists:departments,id'],
            'team_id' => ['nullable', 'exists:ct_teams,id'],
            'current_assignee_id' => ['nullable', 'exists:users,id'],
        ]);

        $ticket = DB::transaction(function () use ($data, $audit) {
            $ticket = Ticket::create(array_merge($data, [
                'created_by' => auth()->id(),
            ]));

            $thread = ChatThread::create([
                'type' => 'ticket',
                'ticket_id' => $ticket->id,
                'created_by' => auth()->id(),
            ]);

            ChatParticipant::firstOrCreate([
                'thread_id' => $thread->id,
                'user_id' => auth()->id(),
            ], [
                'role' => 'admin',
            ]);

            if (!empty($data['current_assignee_id'])) {
                ChatParticipant::firstOrCreate([
                    'thread_id' => $thread->id,
                    'user_id' => (int) $data['current_assignee_id'],
                ], [
                    'role' => 'member',
                ]);
            }

            $audit->ticket($ticket, 'created', null, $ticket->toArray());

            return $ticket;
        });

        try {
            event(new TicketUpdated($ticket->fresh()));
        } catch (\Throwable $e) {
            Log::warning('CompanyTasks broadcast failed (TicketUpdated:create)', [
                'ticket_id' => $ticket->id,
                'error' => $e->getMessage(),
            ]);
        }

        return redirect()
            ->route('companytasks.tickets.show', $ticket)
            ->with('success', 'Ticket created.');
    }

    public function show(Ticket $ticket): Renderable
    {
        $ticket->load([
            'subtickets',
            'assignee',
            'creator',
            'team',
            'department',
            'assignments.assigner',
            'assignments.assignee',
            'responsibilities.user',
            'reviews.reviewer',
            'reviews.assignee',
            'logs.actor',
            'chatThread.messages.attachments',
            'chatThread.participants.user',
        ]);

        return view('companytasks::tickets.show', [
            'ticket' => $ticket,
        ]);
    }

    public function edit(Ticket $ticket): Renderable
    {
        $users = User::query()->orderBy('name')->get();

        return view('companytasks::tickets.edit', [
            'ticket' => $ticket,
            'users' => $users,
        ]);
    }

    public function update(Request $request, Ticket $ticket, AuditLogger $audit): RedirectResponse
    {
        $old = $ticket->only(['title', 'description', 'priority', 'status', 'due_at', 'department_id', 'team_id', 'current_assignee_id']);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'priority' => ['required', 'in:low,medium,high,urgent'],
            'status' => ['required', 'in:draft,open,in_progress,blocked,done,cancelled'],
            'due_at' => ['nullable', 'date'],
            'department_id' => ['nullable', 'exists:departments,id'],
            'team_id' => ['nullable', 'exists:ct_teams,id'],
            'current_assignee_id' => ['nullable', 'exists:users,id'],
        ]);

        $ticket->update($data);

        $audit->ticket($ticket, 'updated', $old, $ticket->only(array_keys($old)));

        try {
            event(new TicketUpdated($ticket->fresh()));
        } catch (\Throwable $e) {
            Log::warning('CompanyTasks broadcast failed (TicketUpdated:update)', [
                'ticket_id' => $ticket->id,
                'error' => $e->getMessage(),
            ]);
        }

        return redirect()
            ->route('companytasks.tickets.show', $ticket)
            ->with('success', 'Ticket updated.');
    }

    public function destroy(Ticket $ticket, AuditLogger $audit): RedirectResponse
    {
        $audit->ticket($ticket, 'deleted', $ticket->toArray(), null);
        $ticket->delete();

        try {
            event(new TicketUpdated($ticket->fresh()));
        } catch (\Throwable $e) {
            Log::warning('CompanyTasks broadcast failed (TicketUpdated:delete)', [
                'ticket_id' => $ticket->id,
                'error' => $e->getMessage(),
            ]);
        }

        return redirect()
            ->route('companytasks.tickets.index')
            ->with('success', 'Ticket deleted.');
    }

    public function storeSubticket(Request $request, Ticket $ticket, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'priority' => ['required', 'in:low,medium,high,urgent'],
            'status' => ['required', 'in:draft,open,in_progress,blocked,done,cancelled'],
            'due_at' => ['nullable', 'date'],
            'current_assignee_id' => ['nullable', 'exists:users,id'],
        ]);

        $sub = Ticket::create(array_merge($data, [
            'parent_id' => $ticket->id,
            'department_id' => $ticket->department_id,
            'team_id' => $ticket->team_id,
            'created_by' => auth()->id(),
            'board_id' => $ticket->board_id,
            'column_id' => $ticket->column_id,
        ]));

        $audit->ticket($ticket, 'subticket_created', null, ['subticket_id' => $sub->id]);

        try {
            event(new TicketUpdated($ticket->fresh()));
        } catch (\Throwable $e) {
            Log::warning('CompanyTasks broadcast failed (TicketUpdated:subticket)', [
                'ticket_id' => $ticket->id,
                'error' => $e->getMessage(),
            ]);
        }

        return redirect()
            ->route('companytasks.tickets.show', $ticket)
            ->with('success', 'Subticket created.');
    }

    public function assign(Request $request, Ticket $ticket, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validate([
            'assigned_to' => ['required', 'exists:users,id'],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        $assignedTo = (int) $data['assigned_to'];
        $oldAssignee = $ticket->current_assignee_id;

        DB::transaction(function () use ($ticket, $assignedTo, $data, $audit, $oldAssignee) {
            $ticket->update(['current_assignee_id' => $assignedTo]);

            TicketAssignment::create([
                'ticket_id' => $ticket->id,
                'assigned_by' => auth()->id(),
                'assigned_to' => $assignedTo,
                'note' => $data['note'] ?? null,
            ]);

            $thread = $ticket->chatThread ?: ChatThread::create([
                'type' => 'ticket',
                'ticket_id' => $ticket->id,
                'created_by' => auth()->id(),
            ]);

            ChatParticipant::firstOrCreate([
                'thread_id' => $thread->id,
                'user_id' => $assignedTo,
            ], [
                'role' => 'member',
            ]);

            $audit->ticket($ticket, 'assigned', ['current_assignee_id' => $oldAssignee], ['current_assignee_id' => $assignedTo]);
        });

        $ticket->refresh();

        $user = User::find($assignedTo);
        if ($user) {
            $user->notify(new TicketAssignedNotification($ticket));
        }

        try {
            event(new TicketAssigned($ticket, $assignedTo));
        } catch (\Throwable $e) {
            Log::warning('CompanyTasks broadcast failed (TicketAssigned)', [
                'ticket_id' => $ticket->id,
                'assigned_to' => $assignedTo,
                'error' => $e->getMessage(),
            ]);
        }
        try {
            event(new TicketUpdated($ticket));
        } catch (\Throwable $e) {
            Log::warning('CompanyTasks broadcast failed (TicketUpdated:assign)', [
                'ticket_id' => $ticket->id,
                'error' => $e->getMessage(),
            ]);
        }

        return redirect()
            ->route('companytasks.tickets.show', $ticket)
            ->with('success', 'Ticket assigned.');
    }

    public function addResponsibility(Request $request, Ticket $ticket, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
            'role' => ['required', 'in:owner,reviewer,worker,observer'],
            'responsibility_text' => ['required', 'string', 'max:4000'],
        ]);

        $resp = TicketResponsibility::create([
            'ticket_id' => $ticket->id,
            'user_id' => (int) $data['user_id'],
            'role' => $data['role'],
            'responsibility_text' => $data['responsibility_text'],
        ]);

        $audit->ticket($ticket, 'responsibility_added', null, $resp->toArray());
        try {
            event(new TicketUpdated($ticket->fresh()));
        } catch (\Throwable $e) {
            Log::warning('CompanyTasks broadcast failed (TicketUpdated:responsibility_added)', [
                'ticket_id' => $ticket->id,
                'error' => $e->getMessage(),
            ]);
        }

        return redirect()
            ->route('companytasks.tickets.show', $ticket)
            ->with('success', 'Responsibility added.');
    }

    public function removeResponsibility(Ticket $ticket, TicketResponsibility $responsibility, AuditLogger $audit): RedirectResponse
    {
        if ((int) $responsibility->ticket_id !== (int) $ticket->id) {
            abort(404);
        }

        $audit->ticket($ticket, 'responsibility_removed', $responsibility->toArray(), null);
        $responsibility->delete();

        try {
            event(new TicketUpdated($ticket->fresh()));
        } catch (\Throwable $e) {
            Log::warning('CompanyTasks broadcast failed (TicketUpdated:responsibility_removed)', [
                'ticket_id' => $ticket->id,
                'error' => $e->getMessage(),
            ]);
        }

        return redirect()
            ->route('companytasks.tickets.show', $ticket)
            ->with('success', 'Responsibility removed.');
    }

    public function review(Request $request, Ticket $ticket, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'notes' => ['nullable', 'string', 'max:4000'],
        ]);

        $review = TicketReview::create([
            'ticket_id' => $ticket->id,
            'reviewer_id' => auth()->id(),
            'assignee_id' => $ticket->current_assignee_id,
            'rating' => (int) $data['rating'],
            'notes' => $data['notes'] ?? null,
        ]);

        $audit->ticket($ticket, 'reviewed', null, $review->toArray());

        try {
            event(new TicketUpdated($ticket->fresh()));
        } catch (\Throwable $e) {
            Log::warning('CompanyTasks broadcast failed (TicketUpdated:review)', [
                'ticket_id' => $ticket->id,
                'error' => $e->getMessage(),
            ]);
        }

        return redirect()
            ->route('companytasks.tickets.show', $ticket)
            ->with('success', 'Review saved.');
    }
}

