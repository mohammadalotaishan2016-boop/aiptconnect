<?php

namespace Modules\ClientPortal\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Modules\ClientPortal\Entities\PortalClient;
use Modules\ClientPortal\Entities\PortalClientAccess;
use Modules\ClientPortal\Entities\PortalClientNote;
use Modules\ClientPortal\Entities\PortalActivityLog;
use Modules\ClientPortal\Entities\PortalNotification;
use Carbon\Carbon;

class AdminDashboardController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth'); // Staff authentication
        $this->middleware('permission:client-portal-admin-dashboard', ['only' => ['index']]);
    }

    /**
     * Admin dashboard
     */
    public function index()
    {
        $stats = [
            'total_clients' => PortalClient::count(),
            'active_clients' => PortalClient::where('status', true)->count(),
            'inactive_clients' => PortalClient::where('status', false)->count(),
            'total_access_records' => PortalClientAccess::count(),
            'trademark_access' => PortalClientAccess::where('department', 'trademark')->where('has_access', true)->count(),
            'patent_access' => PortalClientAccess::where('department', 'patent')->where('has_access', true)->count(),
            'litigation_access' => PortalClientAccess::where('department', 'litigation')->where('has_access', true)->count(),
            'total_notes' => PortalClientNote::count(),
            'unresolved_notes' => PortalClientNote::where('is_resolved', false)->count(),
            'recent_logins' => PortalActivityLog::where('action', 'login')->where('created_at', '>=', now()->subDays(7))->count(),
        ];

        // Recent clients
        $recentClients = PortalClient::orderBy('created_at', 'desc')->take(10)->get();

        // Recent activity
        $recentActivity = PortalActivityLog::with('portalClient')
            ->orderBy('created_at', 'desc')
            ->take(15)
            ->get();

        // Unresolved notes
        $unresolvedNotes = PortalClientNote::with('portalClient')
            ->where('is_resolved', false)
            ->orderBy('created_at', 'desc')
            ->take(10)
            ->get();

        // Login activity chart data
        $loginActivity = PortalActivityLog::where('action', 'login')
            ->where('created_at', '>=', now()->subDays(30))
            ->select(DB::raw('DATE(created_at) as date'), DB::raw('COUNT(*) as count'))
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        return view('clientportal::admin.dashboard', compact(
            'stats',
            'recentClients',
            'recentActivity',
            'unresolvedNotes',
            'loginActivity'
        ));
    }
}

