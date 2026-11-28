<?php

namespace Modules\ClientPortal\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardService
{
    /**
     * Get chart data for dashboard
     */
    public function getChartData($client, $period = 'month')
    {
        $startDate = $this->getStartDate($period);
        $endDate = Carbon::now();

        return [
            'trademark_activity' => $this->getTrademarkActivity($client, $startDate, $endDate),
            'patent_activity' => $this->getPatentActivity($client, $startDate, $endDate),
            'case_activity' => $this->getCaseActivity($client, $startDate, $endDate),
            'status_distribution' => $this->getStatusDistribution($client),
        ];
    }

    /**
     * Get trademark activity over time
     */
    private function getTrademarkActivity($client, $startDate, $endDate)
    {
        if (!$client->hasAccessTo('trademark')) {
            return ['labels' => [], 'data' => []];
        }

        $clientIds = $client->trademarkAccess()->pluck('department_client_id');
        
        if ($clientIds->isEmpty()) {
            return ['labels' => [], 'data' => []];
        }

        $data = DB::table('trade_mark_tickets')
            ->whereIn('client_id', $clientIds)
            ->whereBetween('created_at', [$startDate, $endDate])
            ->select(DB::raw('DATE(created_at) as date'), DB::raw('COUNT(*) as count'))
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        return [
            'labels' => $data->pluck('date')->toArray(),
            'data' => $data->pluck('count')->toArray(),
        ];
    }

    /**
     * Get patent activity over time
     */
    private function getPatentActivity($client, $startDate, $endDate)
    {
        if (!$client->hasAccessTo('patent')) {
            return ['labels' => [], 'data' => []];
        }

        $clientIds = $client->patentAccess()->pluck('department_client_id');
        
        if ($clientIds->isEmpty()) {
            return ['labels' => [], 'data' => []];
        }

        $data = DB::table('pt_patent_tkts')
            ->whereIn('client_id', $clientIds)
            ->whereBetween('created_at', [$startDate, $endDate])
            ->select(DB::raw('DATE(created_at) as date'), DB::raw('COUNT(*) as count'))
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        return [
            'labels' => $data->pluck('date')->toArray(),
            'data' => $data->pluck('count')->toArray(),
        ];
    }

    /**
     * Get case activity over time
     */
    private function getCaseActivity($client, $startDate, $endDate)
    {
        if (!$client->hasAccessTo('litigation')) {
            return ['labels' => [], 'data' => []];
        }

        $clientIds = $client->litigationAccess()->pluck('department_client_id');
        
        if ($clientIds->isEmpty()) {
            return ['labels' => [], 'data' => []];
        }

        $data = DB::table('li_cases')
            ->whereIn('client_id', $clientIds)
            ->whereBetween('created_at', [$startDate, $endDate])
            ->select(DB::raw('DATE(created_at) as date'), DB::raw('COUNT(*) as count'))
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        return [
            'labels' => $data->pluck('date')->toArray(),
            'data' => $data->pluck('count')->toArray(),
        ];
    }

    /**
     * Get status distribution across all items
     */
    private function getStatusDistribution($client)
    {
        $distribution = [
            'trademark' => [],
            'patent' => [],
            'case' => [],
        ];

        // Trademark status distribution
        if ($client->hasAccessTo('trademark')) {
            $trademarks = $client->getTrademarks();
            $statusCounts = $trademarks->groupBy('status')->map(function ($group) {
                return $group->count();
            });
            $distribution['trademark'] = [
                'labels' => $statusCounts->keys()->toArray(),
                'data' => $statusCounts->values()->toArray(),
            ];
        }

        // Patent status distribution
        if ($client->hasAccessTo('patent')) {
            $patents = $client->getPatents();
            $statusCounts = $patents->groupBy('status')->map(function ($group) {
                return $group->count();
            });
            $distribution['patent'] = [
                'labels' => $statusCounts->keys()->toArray(),
                'data' => $statusCounts->values()->toArray(),
            ];
        }

        // Case status distribution
        if ($client->hasAccessTo('litigation')) {
            $cases = $client->getLitigationCases();
            $statusCounts = $cases->groupBy('status')->map(function ($group) {
                return $group->count();
            });
            $distribution['case'] = [
                'labels' => $statusCounts->keys()->toArray(),
                'data' => $statusCounts->values()->toArray(),
            ];
        }

        return $distribution;
    }

    /**
     * Get start date based on period
     */
    private function getStartDate($period)
    {
        switch ($period) {
            case 'week':
                return Carbon::now()->subWeek();
            case 'month':
                return Carbon::now()->subMonth();
            case 'quarter':
                return Carbon::now()->subQuarter();
            case 'year':
                return Carbon::now()->subYear();
            default:
                return Carbon::now()->subMonth();
        }
    }
}

