<?php

namespace Modules\ClientPortal\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Modules\ClientPortal\Entities\PortalActivityLog;
use Modules\ClientPortal\Services\DashboardService;

class DashboardController extends Controller
{
    protected $dashboardService;

    public function __construct(DashboardService $dashboardService)
    {
        $this->middleware('auth:client');
        $this->dashboardService = $dashboardService;
    }

    /**
     * Display the client dashboard
     */
    public function index()
    {
        $client = Auth::guard('client')->user();
        
        // Log activity
        PortalActivityLog::logActivity($client->id, 'view_dashboard', 'Viewed dashboard');

        // Get dashboard data
        $data = [
            'client' => $client,
            'stats' => $this->getStats($client),
            'recentTrademarks' => $this->getRecentTrademarks($client),
            'recentPatents' => $this->getRecentPatents($client),
            'recentCases' => $this->getRecentCases($client),
            'recentStatements' => $this->getRecentStatements($client),
            'unreadNotifications' => $client->unreadNotifications()->take(5)->get(),
            'unresolvedNotes' => $client->unresolvedNotes()->take(5)->get(),
        ];

        return view('clientportal::dashboard.index', $data);
    }

    /**
     * Get dashboard statistics
     */
    private function getStats($client)
    {
        return [
            'total_trademarks' => $client->total_trademarks,
            'total_patents' => $client->total_patents,
            'total_cases' => $client->total_cases,
            'unread_notifications' => $client->unread_notifications_count,
            'unresolved_notes' => $client->unresolved_notes_count,
            'pending_requests' => $this->getPendingRequests($client),
        ];
    }

    /**
     * Get recent trademarks
     */
    private function getRecentTrademarks($client)
    {
        if (!$client->hasAccessTo('trademark')) {
            return collect();
        }

        return $client->getTrademarks()
            ->sortByDesc('created_at')
            ->take(5);
    }

    /**
     * Get recent patents
     */
    private function getRecentPatents($client)
    {
        if (!$client->hasAccessTo('patent')) {
            return collect();
        }

        return $client->getPatents()
            ->sortByDesc('created_at')
            ->take(5);
    }

    /**
     * Get recent cases
     */
    private function getRecentCases($client)
    {
        if (!$client->hasAccessTo('litigation')) {
            return collect();
        }

        return $client->getLitigationCases()
            ->sortByDesc('created_at')
            ->take(5);
    }

    /**
     * Get recent accounting statements
     */
    private function getRecentStatements($client)
    {
        if (!$client->hasAccessTo('accounting')) {
            return collect();
        }

        return $client->getAccountingStatements()->take(5);
    }

    /**
     * Get pending requests count
     */
    private function getPendingRequests($client)
    {
        // TODO: Implement request tracking
        return 0;
    }

    /**
     * Get statistics for charts (AJAX)
     */
    public function getChartData(Request $request)
    {
        $client = Auth::guard('client')->user();
        $period = $request->input('period', 'month'); // month, quarter, year

        $data = $this->dashboardService->getChartData($client, $period);

        return response()->json($data);
    }
}

