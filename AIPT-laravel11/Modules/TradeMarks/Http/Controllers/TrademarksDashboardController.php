<?php

namespace Modules\TradeMarks\Http\Controllers;

use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Log;
use Modules\TradeMarks\Services\TrademarkDashboardService;

class TrademarksDashboardController extends Controller
{
    public function __construct(private TrademarkDashboardService $dashboardService)
    {
        // Staff route permissions. Login, password reset, and /push-notification have none.
        $this->middleware('permission:trademark-list', ['only' => ['getChartData', 'index']]);

    }

    public function index()
    {
        try {
            return view('trademarks::dashboard', $this->dashboardService->getDashboardData());
        } catch (\Exception $e) {
            Log::error('Error in TrademarksDashboardController index: ' . $e->getMessage());

            return view('trademarks::dashboard', $this->emptyDashboardData());
        }
    }

    public function getChartData()
    {
        try {
            return response()->json($this->dashboardService->getChartData());
        } catch (\Exception $e) {
            Log::error('Error in TrademarksDashboardController getChartData: ' . $e->getMessage());

            return response()->json($this->emptyChartData(), 500);
        }
    }

    public function test()
    {
        try {
            return response()->json($this->dashboardService->getHealthData());
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ], 500);
        }
    }

    private function emptyDashboardData(): array
    {
        return [
            'totalTickets' => 0,
            'activeTickets' => 0,
            'deletedTickets' => 0,
            'updatedTickets' => 0,
            'countryBreakdown' => collect(),
            'procedureBreakdown' => collect(),
            'monthlyTrends' => collect(),
            'userActivity' => collect(),
            'recentTickets' => collect(),
            'countrySummary' => collect(),
            'chartData' => $this->emptyChartData(),
        ];
    }

    private function emptyChartData(): array
    {
        return [
            'country' => ['labels' => [], 'data' => [], 'percentages' => []],
            'procedure' => ['labels' => [], 'data' => [], 'percentages' => []],
            'monthly' => ['labels' => [], 'created' => [], 'updated' => []],
            'users' => ['labels' => [], 'created' => [], 'updated' => []],
        ];
    }
}
