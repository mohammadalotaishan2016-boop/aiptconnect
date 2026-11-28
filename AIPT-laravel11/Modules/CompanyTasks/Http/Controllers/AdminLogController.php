<?php

namespace Modules\CompanyTasks\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\CompanyTasks\Entities\SystemLog;
use Modules\CompanyTasks\Entities\TicketLog;

class AdminLogController extends Controller
{
    public function index(Request $request): Renderable
    {
        $ticketLogs = TicketLog::query()
            ->with(['ticket', 'actor'])
            ->orderByDesc('id')
            ->paginate(20, ['*'], 'ticket_logs')
            ->withQueryString();

        $systemLogs = SystemLog::query()
            ->with(['actor'])
            ->orderByDesc('id')
            ->paginate(20, ['*'], 'system_logs')
            ->withQueryString();

        return view('companytasks::admin.logs', [
            'ticketLogs' => $ticketLogs,
            'systemLogs' => $systemLogs,
        ]);
    }
}

