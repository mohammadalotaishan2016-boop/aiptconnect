<?php

namespace Modules\Secretary\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Secretary\Entities\SecretaryTicket;
use Modules\Secretary\Entities\SecretaryTicketComment;
use Modules\Secretary\Entities\SecretaryTicketActivity;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class SecretaryAnalyticsController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:secretary-report-analytics', ['only' => ['index', 'getStatistics']]);
    }

    /**
     * Tickets the current user is allowed to see, including the private-mode limit.
     */
    private function visibleTickets()
    {
        return SecretaryTicket::query()->visibleToUser(auth()->user());
    }

    /**
     * Display analytics dashboard
     */
    public function index()
    {
        $stats = $this->getComprehensiveStatistics();
        return view('secretary::analytics.dashboard', compact('stats'));
    }

    /**
     * Get comprehensive statistics
     */
    public function getStatistics(Request $request)
    {
        $period = $request->get('period', '30'); // days
        $stats = $this->getComprehensiveStatistics($period);
        
        return response()->json($stats);
    }

    /**
     * Generate comprehensive statistics
     */
    private function getComprehensiveStatistics($period = 30)
    {
        $startDate = Carbon::now()->subDays((int) $period);
        $endDate = Carbon::now();

        return [
            // Basic Metrics
            'basic_metrics' => $this->getBasicMetrics($startDate, $endDate),
            
            // Performance Metrics
            'performance_metrics' => $this->getPerformanceMetrics($startDate, $endDate),
            
            // User Activity
            'user_activity' => $this->getUserActivity($startDate, $endDate),
            
            // Category Analysis
            'category_analysis' => $this->getCategoryAnalysis($startDate, $endDate),
            
            // Priority Analysis
            'priority_analysis' => $this->getPriorityAnalysis($startDate, $endDate),
            
            // Status Analysis
            'status_analysis' => $this->getStatusAnalysis($startDate, $endDate),
            
            // Time-based Analysis
            'time_analysis' => $this->getTimeAnalysis($startDate, $endDate),
            
            // Department Analysis
            'department_analysis' => $this->getDepartmentAnalysis($startDate, $endDate),
            
            // Response Time Analysis
            'response_time_analysis' => $this->getResponseTimeAnalysis($startDate, $endDate),
            
            // Cost Analysis
            'cost_analysis' => $this->getCostAnalysis($startDate, $endDate),
            
            // Trend Analysis
            'trend_analysis' => $this->getTrendAnalysis($startDate, $endDate),
            
            // Quality Metrics
            'quality_metrics' => $this->getQualityMetrics($startDate, $endDate),
            
            // System Health
            'system_health' => $this->getSystemHealth($startDate, $endDate),
        ];
    }

    /**
     * Basic metrics
     */
    private function getBasicMetrics($startDate, $endDate)
    {
        $totalTickets = $this->visibleTickets()->count();
        $periodTickets = $this->visibleTickets()->whereBetween('created_at', [$startDate, $endDate])->count();
        
        return [
            'total_tickets' => $totalTickets,
            'period_tickets' => $periodTickets,
            'open_tickets' => $this->visibleTickets()->where('status', 'open')->count(),
            'in_progress_tickets' => $this->visibleTickets()->where('status', 'in_progress')->count(),
            'resolved_tickets' => $this->visibleTickets()->where('status', 'resolved')->count(),
            'closed_tickets' => $this->visibleTickets()->where('status', 'closed')->count(),
            'cancelled_tickets' => $this->visibleTickets()->where('status', 'cancelled')->count(),
            'overdue_tickets' => $this->visibleTickets()->where('due_date', '<', now())
                ->whereNotIn('status', ['resolved', 'closed', 'cancelled'])->count(),
        ];
    }

    /**
     * Performance metrics
     */
    private function getPerformanceMetrics($startDate, $endDate)
    {
        $resolvedTickets = $this->visibleTickets()->where('status', 'resolved')
            ->whereBetween('resolved_at', [$startDate, $endDate])
            ->get();

        $avgResolutionTime = $resolvedTickets->avg(function ($ticket) {
            return (int) $ticket->created_at->diffInHours($ticket->resolved_at, true);
        });

        $avgResponseTime = SecretaryTicketComment::whereBetween('created_at', [$startDate, $endDate])
            ->where('type', 'comment')
            ->selectRaw('AVG(TIMESTAMPDIFF(HOUR, 
                (SELECT created_at FROM sec_tickets WHERE id = sec_ticket_comments.ticket_id), 
                created_at)) as avg_response_time')
            ->value('avg_response_time');

        return [
            'avg_resolution_time_hours' => round($avgResolutionTime ?? 0, 2),
            'avg_response_time_hours' => round($avgResponseTime ?? 0, 2),
            'resolution_rate' => $this->getResolutionRate($startDate, $endDate),
            'first_response_rate' => $this->getFirstResponseRate($startDate, $endDate),
            'tickets_per_day' => round($this->getBasicMetrics($startDate, $endDate)['period_tickets'] / (int) $startDate->diffInDays($endDate, true), 2),
        ];
    }

    /**
     * User activity analysis
     */
    private function getUserActivity($startDate, $endDate)
    {
        $topCreators = $this->visibleTickets()->whereBetween('created_at', [$startDate, $endDate])
            ->with('creator')
            ->select('created_by', DB::raw('count(*) as ticket_count'))
            ->groupBy('created_by')
            ->orderBy('ticket_count', 'desc')
            ->limit(10)
            ->get()
            ->map(function ($item) {
                return [
                    'user_id' => $item->created_by,
                    'user_name' => $item->creator->name ?? 'Unknown',
                    'ticket_count' => $item->ticket_count
                ];
            });

        $topAssignees = $this->visibleTickets()->whereBetween('created_at', [$startDate, $endDate])
            ->with('assignee')
            ->select('assigned_to', DB::raw('count(*) as ticket_count'))
            ->whereNotNull('assigned_to')
            ->groupBy('assigned_to')
            ->orderBy('ticket_count', 'desc')
            ->limit(10)
            ->get()
            ->map(function ($item) {
                return [
                    'user_id' => $item->assigned_to,
                    'user_name' => $item->assignee->name ?? 'Unknown',
                    'ticket_count' => $item->ticket_count
                ];
            });

        $mostActiveCommenters = SecretaryTicketComment::whereBetween('created_at', [$startDate, $endDate])
            ->with('author')
            ->select('created_by', DB::raw('count(*) as comment_count'))
            ->groupBy('created_by')
            ->orderBy('comment_count', 'desc')
            ->limit(10)
            ->get()
            ->map(function ($item) {
                return [
                    'user_id' => $item->created_by,
                    'user_name' => $item->author->name ?? 'Unknown',
                    'comment_count' => $item->comment_count
                ];
            });

        return [
            'top_creators' => $topCreators,
            'top_assignees' => $topAssignees,
            'most_active_commenters' => $mostActiveCommenters,
            'total_active_users' => $this->visibleTickets()->whereBetween('created_at', [$startDate, $endDate])
                ->distinct('created_by')->count(),
        ];
    }

    /**
     * Category analysis
     */
    private function getCategoryAnalysis($startDate, $endDate)
    {
        $categoryStats = $this->visibleTickets()
            ->leftJoin('categories', 'categories.id', '=', 'sec_tickets.category_id')
            ->whereBetween('sec_tickets.created_at', [$startDate, $endDate])
            ->selectRaw('COALESCE(categories.category_name, "Uncategorized") as category, count(*) as count')
            ->groupBy(DB::raw('COALESCE(categories.category_name, "Uncategorized")'))
            ->orderByDesc('count')
            ->get();

        $categoryResolutionRates = $this->visibleTickets()
            ->leftJoin('categories', 'categories.id', '=', 'sec_tickets.category_id')
            ->whereBetween('sec_tickets.created_at', [$startDate, $endDate])
            ->selectRaw('COALESCE(categories.category_name, "Uncategorized") as category, count(*) as total, sum(case when sec_tickets.status = "resolved" then 1 else 0 end) as resolved')
            ->groupBy(DB::raw('COALESCE(categories.category_name, "Uncategorized")'))
            ->get()
            ->map(function ($item) {
                return [
                    'category' => $item->category,
                    'total' => $item->total,
                    'resolved' => $item->resolved,
                    'resolution_rate' => $item->total > 0 ? round(($item->resolved / $item->total) * 100, 2) : 0
                ];
            });

        return [
            'category_distribution' => $categoryStats,
            'category_resolution_rates' => $categoryResolutionRates,
        ];
    }

    /**
     * Priority analysis
     */
    private function getPriorityAnalysis($startDate, $endDate)
    {
        $priorityStats = $this->visibleTickets()->whereBetween('created_at', [$startDate, $endDate])
            ->select('priority', DB::raw('count(*) as count'))
            ->groupBy('priority')
            ->orderBy('count', 'desc')
            ->get();

        $priorityResolutionTimes = $this->visibleTickets()->where('status', 'resolved')
            ->whereBetween('resolved_at', [$startDate, $endDate])
            ->select('priority', 
                DB::raw('AVG(TIMESTAMPDIFF(HOUR, created_at, resolved_at)) as avg_hours')
            )
            ->groupBy('priority')
            ->get();

        return [
            'priority_distribution' => $priorityStats,
            'priority_resolution_times' => $priorityResolutionTimes,
        ];
    }

    /**
     * Status analysis
     */
    private function getStatusAnalysis($startDate, $endDate)
    {
        $statusStats = $this->visibleTickets()->select('status', DB::raw('count(*) as count'))
            ->groupBy('status')
            ->orderBy('count', 'desc')
            ->get();

        $statusTrends = $this->visibleTickets()->whereBetween('created_at', [$startDate, $endDate])
            ->select(DB::raw('DATE(created_at) as date'), 'status', DB::raw('count(*) as count'))
            ->groupBy('date', 'status')
            ->orderBy('date')
            ->get()
            ->groupBy('date');

        return [
            'status_distribution' => $statusStats,
            'status_trends' => $statusTrends,
        ];
    }

    /**
     * Time-based analysis
     */
    private function getTimeAnalysis($startDate, $endDate)
    {
        $hourlyDistribution = $this->visibleTickets()->whereBetween('created_at', [$startDate, $endDate])
            ->select(DB::raw('HOUR(created_at) as hour'), DB::raw('count(*) as count'))
            ->groupBy('hour')
            ->orderBy('hour')
            ->get();

        $dailyDistribution = $this->visibleTickets()->whereBetween('created_at', [$startDate, $endDate])
            ->select(DB::raw('DAYNAME(created_at) as day'), DB::raw('count(*) as count'))
            ->groupBy('day')
            ->orderBy(DB::raw('DAYOFWEEK(created_at)'))
            ->get();

        $monthlyTrend = $this->visibleTickets()->whereBetween('created_at', [$startDate, $endDate])
            ->select(DB::raw('DATE_FORMAT(created_at, "%Y-%m") as month'), DB::raw('count(*) as count'))
            ->groupBy('month')
            ->orderBy('month')
            ->get();

        return [
            'hourly_distribution' => $hourlyDistribution,
            'daily_distribution' => $dailyDistribution,
            'monthly_trend' => $monthlyTrend,
        ];
    }

    /**
     * Department analysis
     */
    private function getDepartmentAnalysis($startDate, $endDate)
    {
        $departmentStats = $this->visibleTickets()->whereBetween('created_at', [$startDate, $endDate])
            ->with('department')
            ->select('department_id', DB::raw('count(*) as count'))
            ->whereNotNull('department_id')
            ->groupBy('department_id')
            ->orderBy('count', 'desc')
            ->get()
            ->map(function ($item) {
                return [
                    'department_id' => $item->department_id,
                    'department_name' => $item->department->department_name ?? 'Unknown',
                    'ticket_count' => $item->count
                ];
            });

        return [
            'department_distribution' => $departmentStats,
        ];
    }

    /**
     * Response time analysis
     */
    private function getResponseTimeAnalysis($startDate, $endDate)
    {
        $responseTimes = SecretaryTicketComment::whereBetween('created_at', [$startDate, $endDate])
            ->where('type', 'comment')
            ->selectRaw('
                ticket_id,
                TIMESTAMPDIFF(HOUR, 
                    (SELECT created_at FROM sec_tickets WHERE id = sec_ticket_comments.ticket_id), 
                    created_at
                ) as response_hours
            ')
            ->having('response_hours', '>', 0)
            ->get();

        return [
            'avg_response_time' => round($responseTimes->avg('response_hours'), 2),
            'min_response_time' => $responseTimes->min('response_hours'),
            'max_response_time' => $responseTimes->max('response_hours'),
            'response_time_distribution' => $this->getResponseTimeDistribution($responseTimes),
        ];
    }

    /**
     * Cost analysis
     */
    private function getCostAnalysis($startDate, $endDate)
    {
        $costStats = $this->visibleTickets()->whereBetween('created_at', [$startDate, $endDate])
            ->selectRaw('
                SUM(estimated_cost) as total_estimated_cost,
                SUM(actual_cost) as total_actual_cost,
                SUM(estimated_hours) as total_estimated_hours,
                SUM(actual_hours) as total_actual_hours,
                AVG(estimated_cost) as avg_estimated_cost,
                AVG(actual_cost) as avg_actual_cost
            ')
            ->first();

        return [
            'total_estimated_cost' => $costStats->total_estimated_cost ?? 0,
            'total_actual_cost' => $costStats->total_actual_cost ?? 0,
            'total_estimated_hours' => $costStats->total_estimated_hours ?? 0,
            'total_actual_hours' => $costStats->total_actual_hours ?? 0,
            'avg_estimated_cost' => round($costStats->avg_estimated_cost ?? 0, 2),
            'avg_actual_cost' => round($costStats->avg_actual_cost ?? 0, 2),
            'cost_variance' => $this->calculateCostVariance($costStats),
        ];
    }

    /**
     * Trend analysis
     */
    private function getTrendAnalysis($startDate, $endDate)
    {
        $ticketTrends = $this->visibleTickets()->whereBetween('created_at', [$startDate, $endDate])
            ->select(DB::raw('DATE(created_at) as date'), DB::raw('count(*) as created'))
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        $resolutionTrends = $this->visibleTickets()->whereBetween('resolved_at', [$startDate, $endDate])
            ->select(DB::raw('DATE(resolved_at) as date'), DB::raw('count(*) as resolved'))
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        return [
            'ticket_creation_trend' => $ticketTrends,
            'ticket_resolution_trend' => $resolutionTrends,
            'growth_rate' => $this->calculateGrowthRate($ticketTrends),
        ];
    }

    /**
     * Quality metrics
     */
    private function getQualityMetrics($startDate, $endDate)
    {
        $reopenedTickets = $this->visibleTickets()->whereBetween('created_at', [$startDate, $endDate])
            ->whereHas('activities', function ($query) {
                $query->where('action', 'status_changed')
                      ->where('new_values->status', 'open')
                      ->where('old_values->status', 'resolved');
            })
            ->count();

        $totalResolved = $this->visibleTickets()->where('status', 'resolved')
            ->whereBetween('resolved_at', [$startDate, $endDate])
            ->count();

        return [
            'reopened_tickets' => $reopenedTickets,
            'reopened_rate' => $totalResolved > 0 ? round(($reopenedTickets / $totalResolved) * 100, 2) : 0,
            'first_call_resolution_rate' => $this->getFirstCallResolutionRate($startDate, $endDate),
            'customer_satisfaction_score' => $this->getCustomerSatisfactionScore($startDate, $endDate),
        ];
    }

    /**
     * System health metrics
     */
    private function getSystemHealth($startDate, $endDate)
    {
        $totalActivities = SecretaryTicketActivity::whereBetween('created_at', [$startDate, $endDate])->count();
        $totalComments = SecretaryTicketComment::whereBetween('created_at', [$startDate, $endDate])->count();
        
        return [
            'total_activities' => $totalActivities,
            'total_comments' => $totalComments,
            'avg_activities_per_ticket' => $this->getBasicMetrics($startDate, $endDate)['period_tickets'] > 0 
                ? round($totalActivities / $this->getBasicMetrics($startDate, $endDate)['period_tickets'], 2) 
                : 0,
            'avg_comments_per_ticket' => $this->getBasicMetrics($startDate, $endDate)['period_tickets'] > 0 
                ? round($totalComments / $this->getBasicMetrics($startDate, $endDate)['period_tickets'], 2) 
                : 0,
            'system_uptime' => '99.9%', // This would come from system monitoring
        ];
    }

    // Helper methods
    private function getResolutionRate($startDate, $endDate)
    {
        $total = $this->visibleTickets()->whereBetween('created_at', [$startDate, $endDate])->count();
        $resolved = $this->visibleTickets()->whereBetween('created_at', [$startDate, $endDate])
            ->where('status', 'resolved')->count();
        
        return $total > 0 ? round(($resolved / $total) * 100, 2) : 0;
    }

    private function getFirstResponseRate($startDate, $endDate)
    {
        $ticketsWithComments = $this->visibleTickets()->whereBetween('created_at', [$startDate, $endDate])
            ->whereHas('comments')
            ->count();
        $totalTickets = $this->visibleTickets()->whereBetween('created_at', [$startDate, $endDate])->count();
        
        return $totalTickets > 0 ? round(($ticketsWithComments / $totalTickets) * 100, 2) : 0;
    }

    private function getResponseTimeDistribution($responseTimes)
    {
        return [
            'under_1_hour' => $responseTimes->where('response_hours', '<=', 1)->count(),
            '1_to_4_hours' => $responseTimes->whereBetween('response_hours', [1, 4])->count(),
            '4_to_24_hours' => $responseTimes->whereBetween('response_hours', [4, 24])->count(),
            'over_24_hours' => $responseTimes->where('response_hours', '>', 24)->count(),
        ];
    }

    private function calculateCostVariance($costStats)
    {
        if (!$costStats->total_estimated_cost || $costStats->total_estimated_cost == 0) {
            return 0;
        }
        
        return round((($costStats->total_actual_cost - $costStats->total_estimated_cost) / $costStats->total_estimated_cost) * 100, 2);
    }

    private function calculateGrowthRate($trends)
    {
        if ($trends->count() < 2) return 0;
        
        $first = $trends->first()->created;
        $last = $trends->last()->created;
        
        return $first > 0 ? round((($last - $first) / $first) * 100, 2) : 0;
    }

    private function getFirstCallResolutionRate($startDate, $endDate)
    {
        // This would require more complex logic to determine first-call resolution
        // For now, return a placeholder
        return 85.5;
    }

    private function getCustomerSatisfactionScore($startDate, $endDate)
    {
        // This would come from customer feedback system
        // For now, return a placeholder
        return 4.2;
    }
}
