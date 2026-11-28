<?php

namespace Modules\ClientPortal\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\ClientPortal\Entities\PortalActivityLog;

class ActivityLogController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('permission:client-portal-activity-logs-view', ['only' => ['index']]);
        $this->middleware('permission:client-portal-activity-logs-export', ['only' => ['export']]);
    }

    /**
     * Display activity logs
     */
    public function index(Request $request)
    {
        $query = PortalActivityLog::with('portalClient');

        // Filter by client
        if ($request->has('client_id') && $request->client_id) {
            $query->where('portal_client_id', $request->client_id);
        }

        // Filter by action
        if ($request->has('action') && $request->action != 'all') {
            $query->where('action', $request->action);
        }

        // Filter by date range
        if ($request->has('date_from') && $request->date_from) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }
        if ($request->has('date_to') && $request->date_to) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $logs = $query->orderBy('created_at', 'desc')->paginate(50);

        // Get all clients for filter dropdown
        $clients = \Modules\ClientPortal\Entities\PortalClient::orderBy('company_name')->get();

        return view('clientportal::admin.activity-logs.index', compact('logs', 'clients'));
    }

    /**
     * Export activity logs
     */
    public function export(Request $request)
    {
        // TODO: Implement Excel export
        return redirect()->back()->with('info', 'Export feature coming soon!');
    }
}

