<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\TradeMarkTicket;
use App\Models\TrademarkTicketHistory;
use App\Models\User;
use App\Models\Country;
use App\Models\Procedure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class TrademarksDashboardController extends Controller
{
    public function index()
    {
        try {
            // Simple, fast queries for basic statistics
            $totalTickets = TradeMarkTicket::count();
            $activeTickets = TradeMarkTicket::whereNull('deleted_at')->count();
            $deletedTickets = TradeMarkTicket::whereNotNull('deleted_at')->count();
            $updatedTickets = TradeMarkTicket::where('updated_at', '>', 'created_at')->count();

            // Simple country breakdown
            $countryBreakdown = DB::table('trade_mark_tickets as tmt')
                ->leftJoin('countries as c', 'tmt.country_id', '=', 'c.id')
                ->select('c.country_name', DB::raw('COUNT(*) as ticket_count'))
                ->whereNull('tmt.deleted_at')
                ->groupBy('c.country_name')
                ->orderBy('ticket_count', 'desc')
                ->limit(10)
                ->get();

            // Simple procedure breakdown
            $procedureBreakdown = DB::table('trade_mark_tickets as tmt')
                ->leftJoin('procedures as p', 'tmt.procedure_id', '=', 'p.id')
                ->select(DB::raw('COALESCE(p.procedure_name, "No Procedure") as procedure_name'), DB::raw('COUNT(*) as ticket_count'))
                ->whereNull('tmt.deleted_at')
                ->groupBy('p.procedure_name')
                ->orderBy('ticket_count', 'desc')
                ->limit(10)
                ->get();

            // Simple monthly trends
            $monthlyTrends = DB::table('trade_mark_tickets')
                ->select(
                    DB::raw('DATE_FORMAT(created_at, "%Y-%m") as month_year'),
                    DB::raw('COUNT(*) as tickets_created')
                )
                ->where('created_at', '>=', Carbon::now()->subMonths(6))
                ->groupBy('month_year')
                ->orderBy('month_year', 'asc')
                ->get();

            // Simple user activity
            $userActivity = DB::table('users as u')
                ->select('u.name as user_name', DB::raw('COUNT(tmt.id) as tickets_created'))
                ->leftJoin('trade_mark_tickets as tmt', 'u.id', '=', 'tmt.added_by')
                ->whereNull('tmt.deleted_at')
                ->groupBy('u.id', 'u.name')
                ->having('tickets_created', '>', 0)
                ->orderBy('tickets_created', 'desc')
                ->limit(10)
                ->get();

            // Recent ticket activities (from trademark_ticket_histories)
            $recentTickets = DB::table('trademark_ticket_histories as tth')
                ->leftJoin('trade_mark_tickets as tmt', 'tth.related_TKT', '=', 'tmt.id')
                ->leftJoin('countries as c', 'tmt.country_id', '=', 'c.id')
                ->leftJoin('users as u', 'tth.added_by', '=', 'u.id')
                ->select(
                    'tth.id as history_id',
                    'tmt.id as ticket_id',
                    'tmt.trademark_name',
                    'c.country_name',
                    'tth.type as activity_type',
                    'tth.status as new_status',
                    'tth.comment',
                    'u.name as user_name',
                    'tth.created_at as activity_date'
                )
                ->whereNull('tmt.deleted_at')
                ->whereNotNull('tmt.id') // Only include records with valid ticket_id
                ->orderBy('tth.created_at', 'desc')
                ->limit(10)
                ->get();

            // Country summary - ensure it's an object collection
            $countrySummary = collect();
            foreach ($countryBreakdown as $country) {
                $countrySummary->push((object) [
                    'country_name' => $country->country_name,
                    'ticket_count' => $country->ticket_count,
                    'percentage' => round(($country->ticket_count * 100.0 / $activeTickets), 2)
                ]);
            }

            // Prepare chart data
            $chartData = [
                'country' => [
                    'labels' => $countryBreakdown->pluck('country_name')->toArray(),
                    'data' => $countryBreakdown->pluck('ticket_count')->toArray(),
                    'percentages' => $countryBreakdown->pluck('ticket_count')->map(function($count) use ($activeTickets) {
                        return round(($count * 100.0 / $activeTickets), 2);
                    })->toArray()
                ],
                'procedure' => [
                    'labels' => $procedureBreakdown->pluck('procedure_name')->toArray(),
                    'data' => $procedureBreakdown->pluck('ticket_count')->toArray(),
                    'percentages' => $procedureBreakdown->pluck('ticket_count')->map(function($count) use ($activeTickets) {
                        return round(($count * 100.0 / $activeTickets), 2);
                    })->toArray()
                ],
                'monthly' => [
                    'labels' => $monthlyTrends->pluck('month_year')->toArray(),
                    'created' => $monthlyTrends->pluck('tickets_created')->toArray(),
                    'updated' => array_fill(0, count($monthlyTrends), 0) // Simplified for now
                ],
                'users' => [
                    'labels' => $userActivity->pluck('user_name')->toArray(),
                    'created' => $userActivity->pluck('tickets_created')->toArray(),
                    'updated' => array_fill(0, count($userActivity), 0) // Simplified for now
                ]
            ];

            return view('homepages.manger', compact(
                'totalTickets',
                'activeTickets',
                'deletedTickets',
                'updatedTickets',
                'countryBreakdown',
                'procedureBreakdown',
                'monthlyTrends',
                'userActivity',
                'recentTickets',
                'countrySummary',
                'chartData'
            ));

        } catch (\Exception $e) {
            Log::error('Error in TrademarksDashboardController index: ' . $e->getMessage());
            
            // Return view with empty data
            return view('homepages.manger', [
                'totalTickets' => 0,
                'activeTickets' => 0,
                'deletedTickets' => 0,
                'updatedTickets' => 0,
                'countryBreakdown' => collect([]),
                'procedureBreakdown' => collect([]),
                'monthlyTrends' => collect([]),
                'userActivity' => collect([]),
                'recentTickets' => collect([]),
                'countrySummary' => collect([]),
                'chartData' => [
                    'country' => ['labels' => [], 'data' => [], 'percentages' => []],
                    'procedure' => ['labels' => [], 'data' => [], 'percentages' => []],
                    'monthly' => ['labels' => [], 'created' => [], 'updated' => []],
                    'users' => ['labels' => [], 'created' => [], 'updated' => []]
                ]
            ]);
        }
    }

    public function getChartData()
    {
        try {
            // Simple chart data
            $activeTickets = TradeMarkTicket::whereNull('deleted_at')->count();
            
            $countryBreakdown = DB::table('trade_mark_tickets as tmt')
                ->leftJoin('countries as c', 'tmt.country_id', '=', 'c.id')
                ->select('c.country_name', DB::raw('COUNT(*) as ticket_count'))
                ->whereNull('tmt.deleted_at')
                ->groupBy('c.country_name')
                ->orderBy('ticket_count', 'desc')
                ->limit(10)
                ->get();

            $procedureBreakdown = DB::table('trade_mark_tickets as tmt')
                ->leftJoin('procedures as p', 'tmt.procedure_id', '=', 'p.id')
                ->select(DB::raw('COALESCE(p.procedure_name, "No Procedure") as procedure_name'), DB::raw('COUNT(*) as ticket_count'))
                ->whereNull('tmt.deleted_at')
                ->groupBy('p.procedure_name')
                ->orderBy('ticket_count', 'desc')
                ->limit(10)
                ->get();

            $monthlyTrends = DB::table('trade_mark_tickets')
                ->select(
                    DB::raw('DATE_FORMAT(created_at, "%Y-%m") as month_year'),
                    DB::raw('COUNT(*) as tickets_created')
                )
                ->where('created_at', '>=', Carbon::now()->subMonths(6))
                ->groupBy('month_year')
                ->orderBy('month_year', 'asc')
                ->get();

            $userActivity = DB::table('users as u')
                ->select('u.name as user_name', DB::raw('COUNT(tmt.id) as tickets_created'))
                ->leftJoin('trade_mark_tickets as tmt', 'u.id', '=', 'tmt.added_by')
                ->whereNull('tmt.deleted_at')
                ->groupBy('u.id', 'u.name')
                ->having('tickets_created', '>', 0)
                ->orderBy('tickets_created', 'desc')
                ->limit(10)
                ->get();

            return response()->json([
                'country' => [
                    'labels' => $countryBreakdown->pluck('country_name')->toArray(),
                    'data' => $countryBreakdown->pluck('ticket_count')->toArray(),
                    'percentages' => $countryBreakdown->pluck('ticket_count')->map(function($count) use ($activeTickets) {
                        return round(($count * 100.0 / $activeTickets), 2);
                    })->toArray()
                ],
                'procedure' => [
                    'labels' => $procedureBreakdown->pluck('procedure_name')->toArray(),
                    'data' => $procedureBreakdown->pluck('ticket_count')->toArray(),
                    'percentages' => $procedureBreakdown->pluck('ticket_count')->map(function($count) use ($activeTickets) {
                        return round(($count * 100.0 / $activeTickets), 2);
                    })->toArray()
                ],
                'monthly' => [
                    'labels' => $monthlyTrends->pluck('month_year')->toArray(),
                    'created' => $monthlyTrends->pluck('tickets_created')->toArray(),
                    'updated' => array_fill(0, count($monthlyTrends), 0)
                ],
                'users' => [
                    'labels' => $userActivity->pluck('user_name')->toArray(),
                    'created' => $userActivity->pluck('tickets_created')->toArray(),
                    'updated' => array_fill(0, count($userActivity), 0)
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Error in TrademarksDashboardController getChartData: ' . $e->getMessage());
            
            return response()->json([
                'country' => ['labels' => [], 'data' => [], 'percentages' => []],
                'procedure' => ['labels' => [], 'data' => [], 'percentages' => []],
                'monthly' => ['labels' => [], 'created' => [], 'updated' => []],
                'users' => ['labels' => [], 'created' => [], 'updated' => []]
            ], 500);
        }
    }

    public function test()
    {
        try {
            $start = microtime(true);
            
            // Test basic queries
            $totalTickets = TradeMarkTicket::count();
            $activeTickets = TradeMarkTicket::whereNull('deleted_at')->count();
            
            $time = microtime(true) - $start;
            
            return response()->json([
                'status' => 'success',
                'message' => 'Controller is working',
                'data' => [
                    'total_tickets' => $totalTickets,
                    'active_tickets' => $activeTickets,
                    'query_time' => round($time, 3)
                ]
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ], 500);
        }
    }
}
