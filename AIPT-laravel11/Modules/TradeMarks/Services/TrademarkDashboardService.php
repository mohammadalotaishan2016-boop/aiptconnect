<?php

namespace Modules\TradeMarks\Services;

use App\Models\TradeMarkTicket;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class TrademarkDashboardService
{
    public function getDashboardData(): array
    {
        $totalTickets = TradeMarkTicket::count();
        $activeTickets = TradeMarkTicket::whereNull('deleted_at')->count();
        $deletedTickets = TradeMarkTicket::whereNotNull('deleted_at')->count();
        $updatedTickets = TradeMarkTicket::where('updated_at', '>', 'created_at')->count();

        $countryBreakdown = $this->countryBreakdown();
        $procedureBreakdown = $this->procedureBreakdown();
        $monthlyTrends = $this->monthlyTrends();
        $userActivity = $this->userActivity();
        $recentTickets = DB::table('trade_mark_tickets as tmt')
            ->leftJoin('countries as c', 'tmt.country_id', '=', 'c.id')
            ->leftJoin('methodes as m', 'tmt.methode_id', '=', 'm.id')
            ->select(
                'tmt.id',
                'tmt.aiptref',
                'tmt.trademark_name',
                'tmt.created_at',
                'c.country_name',
                'm._methode_name',
                'm.color'
            )
            ->whereNull('tmt.deleted_at')
            ->orderBy('tmt.created_at', 'desc')
            ->get();

        return [
            'totalTickets' => $totalTickets,
            'activeTickets' => $activeTickets,
            'deletedTickets' => $deletedTickets,
            'updatedTickets' => $updatedTickets,
            'countryBreakdown' => $countryBreakdown,
            'procedureBreakdown' => $procedureBreakdown,
            'monthlyTrends' => $monthlyTrends,
            'userActivity' => $userActivity,
            'recentTickets' => $recentTickets,
            'countrySummary' => $this->buildCountrySummary($countryBreakdown, $activeTickets),
            'chartData' => $this->buildChartData(
                $countryBreakdown,
                $procedureBreakdown,
                $monthlyTrends,
                $userActivity,
                $activeTickets
            ),
        ];
    }

    public function getChartData(): array
    {
        $activeTickets = TradeMarkTicket::whereNull('deleted_at')->count();
        $countryBreakdown = $this->countryBreakdown();
        $procedureBreakdown = $this->procedureBreakdown();
        $monthlyTrends = $this->monthlyTrends();
        $userActivity = $this->userActivity();

        return $this->buildChartData(
            $countryBreakdown,
            $procedureBreakdown,
            $monthlyTrends,
            $userActivity,
            $activeTickets
        );
    }

    public function getHealthData(): array
    {
        $startedAt = microtime(true);
        $totalTickets = TradeMarkTicket::count();
        $activeTickets = TradeMarkTicket::whereNull('deleted_at')->count();

        return [
            'status' => 'success',
            'message' => 'Controller is working',
            'data' => [
                'total_tickets' => $totalTickets,
                'active_tickets' => $activeTickets,
                'query_time' => round(microtime(true) - $startedAt, 3),
            ],
        ];
    }

    public function buildChartData(
        Collection $countryBreakdown,
        Collection $procedureBreakdown,
        Collection $monthlyTrends,
        Collection $userActivity,
        int $activeTickets
    ): array {
        return [
            'country' => [
                'labels' => $countryBreakdown->pluck('country_name')->toArray(),
                'data' => $countryBreakdown->pluck('ticket_count')->toArray(),
                'percentages' => $this->percentages($countryBreakdown, $activeTickets),
            ],
            'procedure' => [
                'labels' => $procedureBreakdown->pluck('procedure_name')->toArray(),
                'data' => $procedureBreakdown->pluck('ticket_count')->toArray(),
                'percentages' => $this->percentages($procedureBreakdown, $activeTickets),
            ],
            'monthly' => [
                'labels' => $monthlyTrends->pluck('month_year')->toArray(),
                'created' => $monthlyTrends->pluck('tickets_created')->toArray(),
                'updated' => array_fill(0, $monthlyTrends->count(), 0),
            ],
            'users' => [
                'labels' => $userActivity->pluck('user_name')->toArray(),
                'created' => $userActivity->pluck('tickets_created')->toArray(),
                'updated' => array_fill(0, $userActivity->count(), 0),
            ],
        ];
    }

    private function countryBreakdown(): Collection
    {
        return DB::table('trade_mark_tickets as tmt')
            ->leftJoin('countries as c', 'tmt.country_id', '=', 'c.id')
            ->select('c.country_name', DB::raw('COUNT(*) as ticket_count'))
            ->whereNull('tmt.deleted_at')
            ->groupBy('c.country_name')
            ->orderBy('ticket_count', 'desc')
            ->get();
    }

    private function procedureBreakdown(): Collection
    {
        return DB::table('trade_mark_tickets as tmt')
            ->leftJoin('procedures as p', 'tmt.procedure_id', '=', 'p.id')
            ->select(DB::raw('COALESCE(p.procedure_name, "No Procedure") as procedure_name'), DB::raw('COUNT(*) as ticket_count'))
            ->whereNull('tmt.deleted_at')
            ->groupBy('p.procedure_name')
            ->orderBy('ticket_count', 'desc')
            ->get();
    }

    private function monthlyTrends(): Collection
    {
        return DB::table('trade_mark_tickets')
            ->select(
                DB::raw('DATE_FORMAT(created_at, "%Y-%m") as month_year'),
                DB::raw('COUNT(*) as tickets_created')
            )
            ->where('created_at', '>=', Carbon::now()->subMonths(6))
            ->groupBy('month_year')
            ->orderBy('month_year', 'asc')
            ->get();
    }

    private function userActivity(): Collection
    {
        return DB::table('users as u')
            ->select('u.name as user_name', DB::raw('COUNT(tmt.id) as tickets_created'))
            ->leftJoin('trade_mark_tickets as tmt', 'u.id', '=', 'tmt.added_by')
            ->whereNull('tmt.deleted_at')
            ->groupBy('u.id', 'u.name')
            ->having('tickets_created', '>', 0)
            ->orderBy('tickets_created', 'desc')
            ->get();
    }

    private function buildCountrySummary(Collection $countryBreakdown, int $activeTickets): Collection
    {
        return $countryBreakdown->map(function ($country) use ($activeTickets) {
            return (object) [
                'country_name' => $country->country_name,
                'ticket_count' => $country->ticket_count,
                'percentage' => $this->percentage((int) $country->ticket_count, $activeTickets),
            ];
        });
    }

    private function percentages(Collection $breakdown, int $activeTickets): array
    {
        return $breakdown->pluck('ticket_count')
            ->map(fn ($count) => $this->percentage((int) $count, $activeTickets))
            ->toArray();
    }

    private function percentage(int $count, int $total): float
    {
        return $total === 0 ? 0.0 : round($count * 100.0 / $total, 2);
    }
}
