<?php

namespace Modules\TradeMarks\Services;

use App\Models\TradeMarkTicket;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class TrademarkHomeDashboardService
{
    public function getEmployeeDashboardData(int $userId): array
    {
        $today = today();
        $weekStart = now()->startOfWeek();
        $weekEnd = now()->endOfWeek();
        $monthStart = now()->startOfMonth();
        $monthEnd = now()->endOfMonth();

        $myTrademarks = TradeMarkTicket::where('assigned_to', $userId)->whereNull('deleted_at')->count();
        $pendingTasks = DB::table('trademark_ticket_histories')
            ->where('added_by', $userId)
            ->where('status', '!=', 'completed')
            ->distinct('related_TKT')
            ->count();
        $todayHours = $this->getUserHoursForDate($userId, $today);
        $weekHours = $this->getUserHoursForPeriod($userId, $weekStart, $weekEnd);
        $monthHours = $this->getUserHoursForPeriod($userId, $monthStart, $monthEnd);
        $recentTrademarks = TradeMarkTicket::leftJoin('countries', 'countries.id', '=', 'trade_mark_tickets.country_id')
            ->leftJoin('clients', 'clients.id', '=', 'trade_mark_tickets.client_id')
            ->leftJoin('methodes', 'methodes.id', '=', 'trade_mark_tickets.methode_id')
            ->select(
                'trade_mark_tickets.*',
                'countries.country_name',
                'clients.client_name',
                'clients.code as client_code',
                'methodes._methode_name',
                'methodes.color'
            )
            ->where('trade_mark_tickets.assigned_to', $userId)
            ->whereNull('trade_mark_tickets.deleted_at')
            ->orderBy('trade_mark_tickets.created_at', 'desc')
            ->limit(10)
            ->get();

        $deadlines = DB::table('deadline_dates_messages')
            ->where('noti_to', $userId)
            ->where('date', '<', Carbon::today())
            ->select('id', 'date', 'methode_id', 'related_TKT')
            ->get();
        $exccededDeadlines = [];
        foreach ($deadlines as $deadline) {
            $trademark = DB::table('trade_mark_tickets')
                ->leftJoin('countries', 'countries.id', '=', 'trade_mark_tickets.country_id')
                ->where('trade_mark_tickets.methode_id', $deadline->methode_id)
                ->where('trade_mark_tickets.id', $deadline->related_TKT)
                ->select(
                    'trade_mark_tickets.id',
                    'trade_mark_tickets.aiptref',
                    'trade_mark_tickets.trademark_name',
                    'trade_mark_tickets.img_paths',
                    'trade_mark_tickets.methode_id',
                    'countries.country_name'
                )
                ->orderBy('trade_mark_tickets.id', 'asc')
                ->first();

            if ($trademark) {
                $exccededDeadlines[] = [
                    'info' => $trademark,
                    'notification' => $deadline->date,
                ];
            }
        }

        return [
            'myTrademarks' => $myTrademarks,
            'pendingTasks' => $pendingTasks,
            'todayHours' => $todayHours,
            'weekHours' => $weekHours,
            'monthHours' => $monthHours,
            'recentTrademarks' => $recentTrademarks,
            'excceded_deadlinesArr' => $exccededDeadlines,
            'recentActivity' => DB::table('trademark_ticket_histories')
                ->where('added_by', $userId)
                ->orderBy('created_at', 'desc')
                ->limit(15)
                ->get(),
            'todayActivities' => DB::table('trademark_ticket_histories')
                ->where('added_by', $userId)
                ->whereDate('created_at', $today)
                ->count(),
            'weekActivities' => DB::table('trademark_ticket_histories')
                ->where('added_by', $userId)
                ->whereBetween('created_at', [$weekStart, $weekEnd])
                ->count(),
            'monthActivities' => DB::table('trademark_ticket_histories')
                ->where('added_by', $userId)
                ->whereBetween('created_at', [$monthStart, $monthEnd])
                ->count(),
        ];
    }

    public function getManagerDashboardData(): array
    {
        $totalEmployees = User::whereHas('roles', function ($query) {
            $query->where('name', 'LIKE', '%TradeMarks%')
                ->orWhere('name', 'LIKE', '%Trademark%');
        })->count();
        $activeEmployees = $this->getActiveEmployeesToday();
        $totalTrademarks = TradeMarkTicket::whereNull('deleted_at')->count();
        $newThisMonth = TradeMarkTicket::whereNull('deleted_at')
            ->whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->count();
        $totalHoursToday = $this->getTeamHoursForDate(today());
        $totalHoursWeek = $this->getTeamHoursForPeriod(now()->startOfWeek(), now()->endOfWeek());
        $employeesWorking = $this->getEmployeesWorkingNow();
        $overdueDeadlines = DB::table('deadline_dates_messages')->where('date', '<', now())->count();
        $completedThisWeek = DB::table('trademark_ticket_histories')
            ->where('status', 'completed')
            ->whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()])
            ->count();
        $totalThisWeek = DB::table('trademark_ticket_histories')
            ->whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()])
            ->count();
        $completionRate = $totalThisWeek > 0 ? round(($completedThisWeek / $totalThisWeek) * 100) : 0;
        $employeeStats = $this->getEmployeePerformanceStats();

        return [
            'totalEmployees' => $totalEmployees,
            'activeEmployees' => $activeEmployees,
            'totalTrademarks' => $totalTrademarks,
            'newThisMonth' => $newThisMonth,
            'totalHoursToday' => $totalHoursToday,
            'totalHoursWeek' => $totalHoursWeek,
            'employeesWorking' => $employeesWorking,
            'overdueDeadlines' => $overdueDeadlines,
            'completedThisWeek' => $completedThisWeek,
            'completionRate' => $completionRate,
            'employeeStats' => $employeeStats,
            'topPerformers' => $employeeStats->sortByDesc('performance_score')->take(5),
            'statusDistribution' => DB::table('trade_mark_tickets')
                ->join('methodes', 'methodes.id', '=', 'trade_mark_tickets.methode_id')
                ->select('methodes._methode_name', DB::raw('count(*) as count'))
                ->whereNull('trade_mark_tickets.deleted_at')
                ->groupBy('methodes.id', 'methodes._methode_name')
                ->orderBy('count', 'desc')
                ->limit(6)
                ->get(),
            'dailyTrend' => DB::table('trademark_ticket_histories')
                ->select(DB::raw('DATE(created_at) as date'), DB::raw('count(*) as count'))
                ->where('created_at', '>=', now()->subDays(30))
                ->groupBy('date')
                ->orderBy('date', 'asc')
                ->get(),
        ];
    }

    public function calculatePerformanceScore(float $monthHours, int $totalActivities): int
    {
        $hoursScore = min(($monthHours / 160) * 50, 50);
        $activityScore = min(($totalActivities / 20) * 50, 50);

        return (int) round($hoursScore + $activityScore);
    }

    private function getUserHoursForDate(int $userId, $date)
    {
        $attendance = DB::table('hr_attendances')
            ->join('hr_employees', 'hr_employees.id', '=', 'hr_attendances.employee_id')
            ->where('hr_employees.user_id', $userId)
            ->where('hr_attendances.date', $date)
            ->select('hr_attendances.total_working_hours')
            ->first();

        return $attendance->total_working_hours ?? 0;
    }

    private function getUserHoursForPeriod(int $userId, $start, $end): float
    {
        $total = DB::table('hr_attendances')
            ->join('hr_employees', 'hr_employees.id', '=', 'hr_attendances.employee_id')
            ->where('hr_employees.user_id', $userId)
            ->whereBetween('hr_attendances.date', [$start, $end])
            ->sum('hr_attendances.total_working_hours');

        return (float) round($total, 1);
    }

    private function getTeamHoursForDate($date): float
    {
        return (float) round(DB::table('hr_attendances')->where('date', $date)->sum('total_working_hours'), 1);
    }

    private function getTeamHoursForPeriod($start, $end): float
    {
        return (float) round(DB::table('hr_attendances')
            ->whereBetween('date', [$start, $end])
            ->sum('total_working_hours'), 1);
    }

    private function getActiveEmployeesToday(): int
    {
        return DB::table('hr_attendances')->where('date', today())->distinct('employee_id')->count();
    }

    private function getEmployeesWorkingNow(): int
    {
        return DB::table('hr_attendances')
            ->where('date', today())
            ->whereNotNull('check_in_time')
            ->whereNull('check_out_time')
            ->count();
    }

    private function getEmployeePerformanceStats()
    {
        $users = User::whereHas('roles', function ($query) {
            $query->where('name', 'LIKE', '%TradeMarks%')
                ->orWhere('name', 'LIKE', '%Trademark%');
        })->get();
        $stats = collect();

        foreach ($users as $user) {
            $employee = DB::table('hr_employees')->where('user_id', $user->id)->first();
            if (!$employee) {
                continue;
            }

            $todayHours = DB::table('hr_attendances')
                ->where('employee_id', $employee->id)
                ->where('date', today())
                ->sum('total_working_hours') ?? 0;
            $weekHours = DB::table('hr_attendances')
                ->where('employee_id', $employee->id)
                ->whereBetween('date', [now()->startOfWeek(), now()->endOfWeek()])
                ->sum('total_working_hours') ?? 0;
            $monthHours = DB::table('hr_attendances')
                ->where('employee_id', $employee->id)
                ->whereBetween('date', [now()->startOfMonth(), now()->endOfMonth()])
                ->sum('total_working_hours') ?? 0;
            $assignedTrademarks = TradeMarkTicket::where('added_by', $user->id)->whereNull('deleted_at')->count();
            $totalActivities = DB::table('trademark_ticket_histories')
                ->where('added_by', $user->id)
                ->whereMonth('created_at', now()->month)
                ->count();

            $stats->push((object) [
                'name' => $user->name,
                'email' => $user->email,
                'assigned_trademarks' => $assignedTrademarks,
                'today_hours' => $todayHours,
                'week_hours' => $weekHours,
                'month_hours' => $monthHours,
                'total_activities' => $totalActivities,
                'performance_score' => $this->calculatePerformanceScore((float) $monthHours, (int) $totalActivities),
                'activities_count' => $totalActivities,
                'total_hours' => round($monthHours, 1),
            ]);
        }

        return $stats;
    }
}
