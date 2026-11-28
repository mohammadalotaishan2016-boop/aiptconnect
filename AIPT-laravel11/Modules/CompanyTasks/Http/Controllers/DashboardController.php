<?php

namespace Modules\CompanyTasks\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Routing\Controller;
use Modules\CompanyTasks\Entities\Ticket;

class DashboardController extends Controller
{
    public function index(): Renderable
    {
        $user = auth()->user();

        $myOpen = Ticket::query()
            ->where('current_assignee_id', $user->id)
            ->whereNotIn('status', ['done', 'cancelled'])
            ->whereNull('deleted_at')
            ->orderByRaw('due_at is null, due_at asc')
            ->limit(8)
            ->get();

        $overdue = Ticket::query()
            ->where('current_assignee_id', $user->id)
            ->whereNotIn('status', ['done', 'cancelled'])
            ->whereNotNull('due_at')
            ->where('due_at', '<', now())
            ->orderBy('due_at')
            ->limit(8)
            ->get();

        return view('companytasks::dashboard.index', [
            'myOpen' => $myOpen,
            'overdue' => $overdue,
        ]);
    }
}

