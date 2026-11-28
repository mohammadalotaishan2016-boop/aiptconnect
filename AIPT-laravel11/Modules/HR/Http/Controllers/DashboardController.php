<?php

namespace Modules\HR\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Modules\HR\Entities\Employee;
use Modules\HR\Entities\Department;
use Modules\HR\Entities\Leave;
use Modules\HR\Entities\Attendance;
use Modules\HR\Entities\Performance;
use Modules\HR\Entities\Training;
use Modules\HR\Entities\Recruitment;
use Modules\HR\Entities\Onboarding;
use Modules\HR\Entities\Excuse;
use Modules\HR\Entities\SalaryConfirmation;
use Modules\HR\Entities\Benefit;
use Modules\HR\Entities\WorkSchedule;
use Modules\HR\Entities\Payroll;
use Modules\HR\Support\HrRole;

class DashboardController extends Controller
{
    public function __construct()
    {
        // Temporarily disabled for development
        // $this->middleware('auth');
    }

    /**
     * Display the main dashboard
     */
    public function index()
    {
        $user = Auth::user();
        
        if (!$user) {
            return redirect()->route('login');
        }

        $employee = $user->hrEmployee;
        
        if (!$employee) {
            return view('hr::access-denied');
        }

        // Route to appropriate dashboard based on role
        switch ($employee->hr_role) {
            case 'hr_team':
                case 'director':
                return $this->hrTeamDashboard();
            case 'manager':
                return $this->managerDashboard($employee);
            case 'employee':
                return $this->employeeDashboard($employee);
            default:
                return view('hr::access-denied');
        }
    }

    /**
     * HR Team Dashboard
     */
    public function hrTeamDashboard()
    {
        $currentDate = Carbon::now();
        $currentMonth = $currentDate->format('Y-m');
        $currentYear = $currentDate->year;

        // Employee Statistics
        $employeeStats = [
            'total_employees' => Employee::count(),
            'active_employees' => Employee::where('employment_status', 'active')->count(),
            'new_hires_this_month' => Employee::whereMonth('hire_date', $currentDate->month)
                ->whereYear('hire_date', $currentDate->year)
                ->count(),
            'terminations_this_month' => Employee::whereMonth('termination_date', $currentDate->month)
                ->whereYear('termination_date', $currentDate->year)
                ->count(),
            'employees_by_department' => Employee::selectRaw('hr_departments.name as department, COUNT(hr_employees.id) as count')
                ->join('hr_departments', 'hr_employees.department_id', '=', 'hr_departments.id')
                ->where('hr_employees.employment_status', 'active')
                ->where('hr_departments.name', '!=', 'Shanxi Yanchang Petroleum Group Repair Co., Ltd')
                ->groupBy('hr_departments.id', 'hr_departments.name')
                ->orderBy('count', 'desc')
                ->limit(5)
                ->get(),
        ];

        // Leave Statistics
        $leaveStats = [
            'pending_leave_requests' => Leave::where('status', 'pending')->count(),
            'approved_leaves_this_month' => Leave::where('status', 'approved')
                ->whereMonth('start_date', $currentDate->month)
                ->whereYear('start_date', $currentDate->year)
                ->count(),
            'total_leave_days_this_month' => Leave::where('status', 'approved')
                ->whereMonth('start_date', $currentDate->month)
                ->whereYear('start_date', $currentDate->year)
                ->sum('total_days'),
            'leave_requests_by_type' => Leave::selectRaw('leave_type, COUNT(*) as count')
                ->where('status', 'pending')
                ->groupBy('leave_type')
                ->orderBy('count', 'desc')
                ->limit(5)
                ->get(),
        ];

        // Attendance Statistics
        $attendanceStats = [
            'total_attendance_records_today' => Attendance::where('date', $currentDate->format('Y-m-d'))->count(),
            'late_arrivals_today' => Attendance::where('date', $currentDate->format('Y-m-d'))
                ->where('is_late', true)
                ->count(),
            'absences_today' => Attendance::where('date', $currentDate->format('Y-m-d'))
                ->where('status', 'absent')
                ->count(),
            'overtime_hours_today' => Attendance::where('date', $currentDate->format('Y-m-d'))
                ->sum('overtime_hours'),
        ];

        // Performance Statistics
        $performanceStats = [
            'pending_performance_reviews' => Performance::where('status', 'pending')->count(),
            'completed_reviews_this_month' => Performance::where('status', 'completed')
                ->whereMonth('review_date', $currentDate->month)
                ->whereYear('review_date', $currentDate->year)
                ->count(),
            'average_rating_this_month' => Performance::where('status', 'completed')
                ->whereMonth('review_date', $currentDate->month)
                ->whereYear('review_date', $currentDate->year)
                ->avg('overall_rating'),
        ];

        // Training Statistics
        $trainingStats = [
            'active_training_programs' => Training::where('status', 'active')->count(),
            'total_enrollments' => DB::table('hr_training_enrollments')->count(),
            'completed_trainings_this_month' => Training::where('status', 'completed')
                ->whereMonth('end_date', $currentDate->month)
                ->whereYear('end_date', $currentDate->year)
                ->count(),
        ];

        // Recruitment Statistics
        $recruitmentStats = [
            'active_job_postings' => Recruitment::where('status', 'active')->count(),
            'total_applications' => DB::table('hr_recruitment_applications')->count(),
            'hired_candidates_this_month' => Recruitment::where('status', 'hired')
                ->whereMonth('hired_date', $currentDate->month)
                ->whereYear('hired_date', $currentDate->year)
                ->count(),
        ];

        // Payroll Statistics
        $payrollStats = [
            'total_payrolls_this_month' => Payroll::whereMonth('payroll_date', $currentDate->month)
                ->whereYear('payroll_date', $currentDate->year)
                ->count(),
            'total_payroll_amount' => Payroll::whereMonth('payroll_date', $currentDate->month)
                ->whereYear('payroll_date', $currentDate->year)
                ->sum('net_pay'),
        ];

        // Recent Activities
        $recentActivities = $this->getRecentActivities();

        // Department Statistics
        $departmentStats = Department::with(['manager'])
            ->excludeExcluded()
            ->where('status', 'active')
            ->withCount(['employees' => function($query) {
                $query->where('employment_status', 'active');
            }])
            ->get()
            ->map(function($dept) {
                return (object) [
                    'name' => $dept->name,
                    'employee_count' => $dept->employees_count,
                    'manager_name' => $dept->manager ? ($dept->manager->first_name . ' ' . $dept->manager->last_name) : 'N/A',
                ];
            });

        // Quick Actions
        $quickActions = [
            'create_employee' => route('hr.employees.create'),
            'create_leave_request' => route('hr.leaves.create'),
            'create_training' => route('hr.trainings.create'),
            'create_recruitment' => route('hr.recruitments.create'),
            'view_reports' => route('hr.reports.index'),
        ];

        return view('hr::dashboard.hr-team', compact(
            'employeeStats',
            'leaveStats',
            'attendanceStats',
            'performanceStats',
            'trainingStats',
            'recruitmentStats',
            'payrollStats',
            'recentActivities',
            'quickActions',
            'departmentStats'
        ));
    }

    /**
     * Manager Dashboard
     */
    public function managerDashboard($employee)
    {
        $currentDate = Carbon::now();
        $currentMonth = $currentDate->format('Y-m');
        $currentYear = $currentDate->year;

        // Department Information
        $department = Department::find($employee->department_id);
        
        // Team Statistics
        $teamStats = [
            'total_team_members' => Employee::where('department_id', $employee->department_id)
                ->where('employment_status', 'active')
                ->count(),
            'new_team_members_this_month' => Employee::where('department_id', $employee->department_id)
                ->whereMonth('hire_date', $currentDate->month)
                ->whereYear('hire_date', $currentDate->year)
                ->count(),
            'team_attendance_today' => Attendance::where('date', $currentDate->format('Y-m-d'))
                ->whereHas('employee', function ($q) use ($employee) {
                    $q->where('department_id', $employee->department_id);
                })->count(),
            'team_on_leave_today' => Leave::where('status', 'approved')
                ->where('start_date', '<=', $currentDate->format('Y-m-d'))
                ->where('end_date', '>=', $currentDate->format('Y-m-d'))
                ->whereHas('employee', function ($q) use ($employee) {
                    $q->where('department_id', $employee->department_id);
                })->count(),
        ];

        // Pending Approvals
        $pendingApprovals = [
            'leave_requests' => Leave::where('status', 'pending')
                ->whereHas('employee', function ($q) use ($employee) {
                    $q->where('department_id', $employee->department_id);
                })->with(['employee'])
                ->orderBy('created_at', 'desc')
                ->limit(5)
                ->get(),
            'excuse_requests' => Excuse::where('status', 'pending')
                ->whereHas('employee', function ($q) use ($employee) {
                    $q->where('department_id', $employee->department_id);
                })->with(['employee'])
                ->orderBy('created_at', 'desc')
                ->limit(5)
                ->get(),
        ];

        // Team Performance
        $teamPerformance = [
            'pending_reviews' => Performance::where('status', 'pending')
                ->whereHas('employee', function ($q) use ($employee) {
                    $q->where('department_id', $employee->department_id);
                })->with(['employee'])
                ->orderBy('review_date')
                ->limit(5)
                ->get(),
            'average_team_rating' => Performance::where('status', 'completed')
                ->whereHas('employee', function ($q) use ($employee) {
                    $q->where('department_id', $employee->department_id);
                })->avg('overall_rating'),
        ];

        // Department Leave Statistics
        $departmentLeaveStats = [
            'total_leave_days_this_month' => Leave::where('status', 'approved')
                ->whereMonth('start_date', $currentDate->month)
                ->whereYear('start_date', $currentDate->year)
                ->whereHas('employee', function ($q) use ($employee) {
                    $q->where('department_id', $employee->department_id);
                })->sum('total_days'),
            'leave_requests_by_type' => Leave::selectRaw('leave_type, COUNT(*) as count')
                ->where('status', 'pending')
                ->whereHas('employee', function ($q) use ($employee) {
                    $q->where('department_id', $employee->department_id);
                })->groupBy('leave_type')
                ->orderBy('count', 'desc')
                ->get(),
        ];

        // Recent Team Activities
        $recentTeamActivities = $this->getTeamRecentActivities($employee);

        // Quick Actions for Managers
        $quickActions = [
            'approve_leaves' => route('hr.leaves.index'),
            'approve_excuses' => route('hr.excuses.index'),
            'view_team_performance' => route('hr.performances.index'),
            'view_team_attendance' => route('hr.attendances.index'),
            'create_team_report' => route('hr.reports.index'),
        ];

        return view('hr::dashboard.manager', compact(
            'department',
            'teamStats',
            'pendingApprovals',
            'teamPerformance',
            'departmentLeaveStats',
            'recentTeamActivities',
            'quickActions'
        ));
    }

    /**
     * Employee Dashboard
     */
    public function employeeDashboard($employee)
    {
        $currentDate = Carbon::now();
        $currentMonth = $currentDate->format('Y-m-d');
        $currentYear = $currentDate->year;

        // Personal Information
        $personalInfo = [
            'employee_id' => $employee->employee_id,
            'department' => $employee->department->name ?? 'N/A',
            'position' => $employee->position->title ?? 'N/A',
            'hire_date' => $employee->hire_date,
            'employment_status' => $employee->employment_status,
        ];

        // Leave Information
        $leaveInfo = [
            'pending_requests' => Leave::where('employee_id', $employee->id)
                ->where('status', 'pending')
                ->count(),
            'approved_leaves_this_year' => Leave::where('employee_id', $employee->id)
                ->where('status', 'approved')
                ->whereYear('start_date', $currentYear)
                ->sum('total_days'),
            'recent_leave_requests' => Leave::where('employee_id', $employee->id)
                ->with(['manager'])
                ->orderBy('created_at', 'desc')
                ->limit(5)
                ->get(),
        ];

        // Attendance Information
        $attendanceInfo = [
            'today_status' => Attendance::where('employee_id', $employee->id)
                ->where('date', $currentDate->format('Y-m-d'))
                ->first(),
            'this_week_hours' => Attendance::where('employee_id', $employee->id)
                ->whereBetween('date', [$currentDate->startOfWeek()->format('Y-m-d'), $currentDate->endOfWeek()->format('Y-m-d')])
                ->sum('total_working_hours'),
            'overtime_this_month' => Attendance::where('employee_id', $employee->id)
                ->whereMonth('date', $currentDate->month)
                ->whereYear('date', $currentDate->year)
                ->sum('overtime_hours'),
        ];

        // Performance Information
        $performanceInfo = [
            'last_review' => Performance::where('employee_id', $employee->id)
                ->where('status', 'completed')
                ->orderBy('review_date', 'desc')
                ->first(),
            'pending_reviews' => Performance::where('employee_id', $employee->id)
                ->where('status', 'pending')
                ->count(),
            'average_rating' => Performance::where('employee_id', $employee->id)
                ->where('status', 'completed')
                ->avg('overall_rating'),
        ];

        // Training Information
        $trainingInfo = [
            'enrolled_programs' => DB::table('hr_training_enrollments')
                ->where('employee_id', $employee->id)
                ->where('status', 'enrolled')
                ->count(),
            'completed_programs' => DB::table('hr_training_enrollments')
                ->where('employee_id', $employee->id)
                ->where('status', 'completed')
                ->count(),
            'upcoming_trainings' => Training::whereHas('enrollments', function ($q) use ($employee) {
                $q->where('hr_training_enrollments.employee_id', $employee->id)
                  ->where('hr_training_enrollments.status', 'enrolled');
            })->where('start_date', '>=', $currentDate->format('Y-m-d'))
            ->orderBy('start_date')
            ->limit(5)
            ->get(),
        ];

        // Benefits Information
        $benefitsInfo = [
            'enrolled_benefits' => DB::table('hr_benefit_enrollments')
                ->where('employee_id', $employee->id)
                ->where('status', 'active')
                ->count(),
            'total_benefits_value' => Benefit::whereHas('enrollments', function ($q) use ($employee) {
                $q->where('hr_benefit_enrollments.employee_id', $employee->id)
                  ->where('hr_benefit_enrollments.status', 'active');
            })->sum('cost_value'),
        ];

        // Work Schedule Information
        $workScheduleInfo = [
            'current_schedule' => null, // Temporarily disabled - WorkSchedule entity not yet created
            'upcoming_shifts' => collect(), // Would be populated from shifts table
        ];

        // Recent Activities
        $recentActivities = $this->getEmployeeRecentActivities($employee);

        // Quick Actions for Employees
        $quickActions = [
            'request_leave' => route('hr.leaves.create'),
            'request_excuse' => route('hr.excuses.create'),
            'view_payroll' => route('hr.payrolls.index'),
            'view_benefits' => route('hr.benefits.index'),
            'update_profile' => route('hr.employees.profile', $employee->id),
        ];

        return view('hr::dashboard.employee', compact(
            'personalInfo',
            'leaveInfo',
            'attendanceInfo',
            'performanceInfo',
            'trainingInfo',
            'benefitsInfo',
            'workScheduleInfo',
            'recentActivities',
            'quickActions'
        ));
    }

    /**
     * Get recent activities for HR Team
     */
    private function getRecentActivities()
    {
        $activities = collect();

        // Recent employee hires
        $recentHires = Employee::where('hire_date', '>=', Carbon::now()->subDays(30))
            ->with(['department'])
            ->orderBy('hire_date', 'desc')
            ->limit(5)
            ->get();

        foreach ($recentHires as $hire) {
            $activities->push([
                'type' => 'employee_hired',
                'message' => "{$hire->first_name} {$hire->last_name} was hired as " . ($hire->position->title ?? 'Employee'),
                'timestamp' => $hire->hire_date,
                'data' => $hire,
                'icon' => 'fas fa-user-plus',
                'color' => 'success',
            ]);
        }

        // Recent leave approvals/rejections
        $recentLeaves = Leave::where('updated_at', '>=', Carbon::now()->subDays(7))
            ->whereIn('status', ['approved', 'rejected'])
            ->with(['employee', 'manager'])
            ->orderBy('updated_at', 'desc')
            ->limit(5)
            ->get();

        foreach ($recentLeaves as $leave) {
            $status = $leave->status === 'approved' ? 'approved' : 'rejected';
            $activities->push([
                'type' => 'leave_' . $status,
                'message' => "Leave request for {$leave->employee->first_name} {$leave->employee->last_name} was {$status}",
                'timestamp' => $leave->updated_at,
                'data' => $leave,
                'icon' => $status === 'approved' ? 'fas fa-check-circle' : 'fas fa-times-circle',
                'color' => $status === 'approved' ? 'success' : 'danger',
            ]);
        }

        // Recent performance reviews
        $recentPerformances = Performance::where('updated_at', '>=', Carbon::now()->subDays(7))
            ->where('status', 'completed')
            ->with(['employee', 'reviewer'])
            ->orderBy('updated_at', 'desc')
            ->limit(5)
            ->get();

        foreach ($recentPerformances as $performance) {
            $activities->push([
                'type' => 'performance_completed',
                'message' => "Performance review completed for {$performance->employee->first_name} {$performance->employee->last_name}",
                'timestamp' => $performance->updated_at,
                'data' => $performance,
                'icon' => 'fas fa-star',
                'color' => 'info',
            ]);
        }

        return $activities->sortByDesc('timestamp');
    }

    /**
     * Get recent team activities for managers
     */
    private function getTeamRecentActivities($employee)
    {
        $activities = collect();

        // Recent team leave requests
        $recentTeamLeaves = Leave::where('created_at', '>=', Carbon::now()->subDays(7))
            ->whereHas('employee', function ($q) use ($employee) {
                $q->where('department_id', $employee->department_id);
            })->with(['employee'])
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get();

        foreach ($recentTeamLeaves as $leave) {
            $activities->push([
                'type' => 'team_leave_request',
                'message' => "{$leave->employee->first_name} {$leave->employee->last_name} requested {$leave->total_days} days of {$leave->leave_type} leave",
                'timestamp' => $leave->created_at,
                'data' => $leave,
                'icon' => 'fas fa-calendar-alt',
                'color' => 'warning',
            ]);
        }

        // Recent team attendance issues
        $recentAttendanceIssues = Attendance::where('date', '>=', Carbon::now()->subDays(7))
            ->where(function ($q) {
                $q->where('is_late', true)
                  ->orWhere('status', 'absent');
            })->whereHas('employee', function ($q) use ($employee) {
                $q->where('department_id', $employee->department_id);
            })->with(['employee'])
            ->orderBy('date', 'desc')
            ->limit(5)
            ->get();

        foreach ($recentAttendanceIssues as $attendance) {
            $issue = $attendance->is_late ? 'was late' : 'was absent';
            $activities->push([
                'type' => 'attendance_issue',
                'message' => "{$attendance->employee->first_name} {$attendance->employee->last_name} {$issue} on {$attendance->date}",
                'timestamp' => $attendance->date,
                'data' => $attendance,
                'icon' => 'fas fa-clock',
                'color' => 'danger',
            ]);
        }

        return $activities->sortByDesc('timestamp');
    }

    /**
     * Get recent activities for employees
     */
    private function getEmployeeRecentActivities($employee)
    {
        $activities = collect();

        // Recent leave status updates
        $recentLeaveUpdates = Leave::where('employee_id', $employee->id)
            ->where('updated_at', '>=', Carbon::now()->subDays(7))
            ->whereIn('status', ['approved', 'rejected'])
            ->orderBy('updated_at', 'desc')
            ->limit(5)
            ->get();

        foreach ($recentLeaveUpdates as $leave) {
            $status = $leave->status === 'approved' ? 'approved' : 'rejected';
            $activities->push([
                'type' => 'leave_' . $status,
                'message' => "Your {$leave->leave_type} leave request was {$status}",
                'timestamp' => $leave->updated_at,
                'data' => $leave,
                'icon' => $status === 'approved' ? 'fas fa-check-circle' : 'fas fa-times-circle',
                'color' => $status === 'approved' ? 'success' : 'danger',
            ]);
        }

        // Recent excuse status updates
        $recentExcuseUpdates = Excuse::where('employee_id', $employee->id)
            ->where('updated_at', '>=', Carbon::now()->subDays(7))
            ->whereIn('status', ['approved', 'rejected'])
            ->orderBy('updated_at', 'desc')
            ->limit(5)
            ->get();

        foreach ($recentExcuseUpdates as $excuse) {
            $status = $excuse->status === 'approved' ? 'approved' : 'rejected';
            $activities->push([
                'type' => 'excuse_' . $status,
                'message' => "Your excuse request for {$excuse->date} was {$status}",
                'timestamp' => $excuse->updated_at,
                'data' => $excuse,
                'icon' => $status === 'approved' ? 'fas fa-check-circle' : 'fas fa-times-circle',
                'color' => $status === 'approved' ? 'success' : 'danger',
            ]);
        }

        // Recent performance reviews
        $recentPerformanceUpdates = Performance::where('employee_id', $employee->id)
            ->where('updated_at', '>=', Carbon::now()->subDays(7))
            ->where('status', 'completed')
            ->orderBy('updated_at', 'desc')
            ->limit(5)
            ->get();

        foreach ($recentPerformanceUpdates as $performance) {
            $activities->push([
                'type' => 'performance_completed',
                'message' => "Your performance review for {$performance->review_period} was completed",
                'timestamp' => $performance->updated_at,
                'data' => $performance,
                'icon' => 'fas fa-star',
                'color' => 'info',
            ]);
        }

        return $activities->sortByDesc('timestamp');
    }

    /**
     * Get dashboard statistics for AJAX requests
     */
    public function getStats(Request $request)
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $type = $request->get('type', 'general');
        $period = $request->get('period', 'month');

        switch ($type) {
            case 'employee_count':
                return $this->getEmployeeCountStats($period);
            case 'leave_stats':
                return $this->getLeaveStats($period);
            case 'attendance_stats':
                return $this->getAttendanceStats($period);
            case 'performance_stats':
                return $this->getPerformanceStats($period);
            default:
                return response()->json(['error' => 'Invalid stat type'], 400);
        }
    }

    /**
     * Get employee count statistics
     */
    private function getEmployeeCountStats($period)
    {
        $stats = [];
        $currentDate = Carbon::now();

        switch ($period) {
            case 'week':
                $startDate = $currentDate->copy()->subWeeks(4)->startOfWeek();
                $endDate = $currentDate->copy()->endOfWeek();
                break;
            case 'month':
                $startDate = $currentDate->copy()->subMonths(6)->startOfMonth();
                $endDate = $currentDate->copy()->endOfMonth();
                break;
            case 'year':
                $startDate = $currentDate->copy()->subYears(2)->startOfYear();
                $endDate = $currentDate->copy()->endOfYear();
                break;
            default:
                $startDate = $currentDate->copy()->subMonths(6)->startOfMonth();
                $endDate = $currentDate->copy()->endOfMonth();
        }

        $dates = [];
        $counts = [];

        $current = $startDate->copy();
        while ($current <= $endDate) {
            $dates[] = $current->format($period === 'week' ? 'W' : ($period === 'month' ? 'M Y' : 'Y'));
            
            if ($period === 'week') {
                $counts[] = Employee::whereBetween('hire_date', [
                    $current->copy()->startOfWeek(),
                    $current->copy()->endOfWeek()
                ])->count();
            } elseif ($period === 'month') {
                $counts[] = Employee::whereMonth('hire_date', $current->month)
                    ->whereYear('hire_date', $current->year)
                    ->count();
            } else {
                $counts[] = Employee::whereYear('hire_date', $current->year)->count();
            }

            if ($period === 'week') {
                $current->addWeek();
            } elseif ($period === 'month') {
                $current->addMonth();
            } else {
                $current->addYear();
            }
        }

        return response()->json([
            'labels' => $dates,
            'data' => $counts,
        ]);
    }

    /**
     * Get leave statistics
     */
    private function getLeaveStats($period)
    {
        $currentDate = Carbon::now();
        $stats = [];

        switch ($period) {
            case 'week':
                $startDate = $currentDate->copy()->subWeeks(4)->startOfWeek();
                $endDate = $currentDate->copy()->endOfWeek();
                break;
            case 'month':
                $startDate = $currentDate->copy()->subMonths(6)->startOfMonth();
                $endDate = $currentDate->copy()->endOfMonth();
                break;
            case 'year':
                $startDate = $currentDate->copy()->subYears(2)->startOfYear();
                $endDate = $currentDate->copy()->endOfYear();
                break;
            default:
                $startDate = $currentDate->copy()->subMonths(6)->startOfMonth();
                $endDate = $currentDate->copy()->endOfMonth();
        }

        $dates = [];
        $pendingCounts = [];
        $approvedCounts = [];
        $rejectedCounts = [];

        $current = $startDate->copy();
        while ($current <= $endDate) {
            $dates[] = $current->format($period === 'week' ? 'W' : ($period === 'month' ? 'M Y' : 'Y'));
            
            if ($period === 'week') {
                $pendingCounts[] = Leave::whereBetween('created_at', [
                    $current->copy()->startOfWeek(),
                    $current->copy()->endOfWeek()
                ])->where('status', 'pending')->count();
                
                $approvedCounts[] = Leave::whereBetween('start_date', [
                    $current->copy()->startOfWeek(),
                    $current->copy()->endOfWeek()
                ])->where('status', 'approved')->count();
                
                $rejectedCounts[] = Leave::whereBetween('updated_at', [
                    $current->copy()->startOfWeek(),
                    $current->copy()->endOfWeek()
                ])->where('status', 'rejected')->count();
            } elseif ($period === 'month') {
                $pendingCounts[] = Leave::whereMonth('created_at', $current->month)
                    ->whereYear('created_at', $current->year)
                    ->where('status', 'pending')->count();
                
                $approvedCounts[] = Leave::whereMonth('start_date', $current->month)
                    ->whereYear('start_date', $current->year)
                    ->where('status', 'approved')->count();
                
                $rejectedCounts[] = Leave::whereMonth('updated_at', $current->month)
                    ->whereYear('updated_at', $current->year)
                    ->where('status', 'rejected')->count();
            } else {
                $pendingCounts[] = Leave::whereYear('created_at', $current->year)
                    ->where('status', 'pending')->count();
                
                $approvedCounts[] = Leave::whereYear('start_date', $current->year)
                    ->where('status', 'approved')->count();
                
                $rejectedCounts[] = Leave::whereYear('updated_at', $current->year)
                    ->where('status', 'rejected')->count();
            }

            if ($period === 'week') {
                $current->addWeek();
            } elseif ($period === 'month') {
                $current->addMonth();
            } else {
                $current->addYear();
            }
        }

        return response()->json([
            'labels' => $dates,
            'datasets' => [
                [
                    'label' => 'Pending',
                    'data' => $pendingCounts,
                    'borderColor' => '#ffc107',
                    'backgroundColor' => 'rgba(255, 193, 7, 0.1)',
                ],
                [
                    'label' => 'Approved',
                    'data' => $approvedCounts,
                    'borderColor' => '#28a745',
                    'backgroundColor' => 'rgba(40, 167, 69, 0.1)',
                ],
                [
                    'label' => 'Rejected',
                    'data' => $rejectedCounts,
                    'borderColor' => '#dc3545',
                    'backgroundColor' => 'rgba(220, 53, 69, 0.1)',
                ],
            ],
        ]);
    }

    /**
     * Get attendance statistics
     */
    private function getAttendanceStats($period)
    {
        $currentDate = Carbon::now();
        $stats = [];

        switch ($period) {
            case 'week':
                $startDate = $currentDate->copy()->subWeeks(4)->startOfWeek();
                $endDate = $currentDate->copy()->endOfWeek();
                break;
            case 'month':
                $startDate = $currentDate->copy()->subMonths(6)->startOfMonth();
                $endDate = $currentDate->copy()->endOfMonth();
                break;
            case 'year':
                $startDate = $currentDate->copy()->subYears(2)->startOfYear();
                $endDate = $currentDate->copy()->endOfYear();
                break;
            default:
                $startDate = $currentDate->copy()->subMonths(6)->startOfMonth();
                $endDate = $currentDate->copy()->endOfMonth();
        }

        $dates = [];
        $totalHours = [];
        $overtimeHours = [];
        $lateCounts = [];

        $current = $startDate->copy();
        while ($current <= $endDate) {
            $dates[] = $current->format($period === 'week' ? 'W' : ($period === 'month' ? 'M Y' : 'Y'));
            
            if ($period === 'week') {
                $totalHours[] = Attendance::whereBetween('date', [
                    $current->copy()->startOfWeek(),
                    $current->copy()->endOfWeek()
                ])->sum('total_working_hours');
                
                $overtimeHours[] = Attendance::whereBetween('date', [
                    $current->copy()->startOfWeek(),
                    $current->copy()->endOfWeek()
                ])->sum('overtime_hours');
                
                $lateCounts[] = Attendance::whereBetween('date', [
                    $current->copy()->startOfWeek(),
                    $current->copy()->endOfWeek()
                ])->where('is_late', true)->count();
            } elseif ($period === 'month') {
                $totalHours[] = Attendance::whereMonth('date', $current->month)
                    ->whereYear('date', $current->year)
                    ->sum('total_working_hours');
                
                $overtimeHours[] = Attendance::whereMonth('date', $current->month)
                    ->whereYear('date', $current->year)
                    ->sum('overtime_hours');
                
                $lateCounts[] = Attendance::whereMonth('date', $current->month)
                    ->whereYear('date', $current->year)
                    ->where('is_late', true)->count();
            } else {
                $totalHours[] = Attendance::whereYear('date', $current->year)
                    ->sum('total_working_hours');
                
                $overtimeHours[] = Attendance::whereYear('date', $current->year)
                    ->sum('overtime_hours');
                
                $lateCounts[] = Attendance::whereYear('date', $current->year)
                    ->where('is_late', true)->count();
            }

            if ($period === 'week') {
                $current->addWeek();
            } elseif ($period === 'month') {
                $current->addMonth();
            } else {
                $current->addYear();
            }
        }

        return response()->json([
            'labels' => $dates,
            'datasets' => [
                [
                    'label' => 'Total Hours',
                    'data' => $totalHours,
                    'borderColor' => '#007bff',
                    'backgroundColor' => 'rgba(0, 123, 255, 0.1)',
                ],
                [
                    'label' => 'Overtime Hours',
                    'data' => $overtimeHours,
                    'borderColor' => '#fd7e14',
                    'backgroundColor' => 'rgba(253, 126, 20, 0.1)',
                ],
                [
                    'label' => 'Late Arrivals',
                    'data' => $lateCounts,
                    'borderColor' => '#dc3545',
                    'backgroundColor' => 'rgba(220, 53, 69, 0.1)',
                ],
            ],
        ]);
    }

    /**
     * Get performance statistics
     */
    private function getPerformanceStats($period)
    {
        $currentDate = Carbon::now();
        $stats = [];

        switch ($period) {
            case 'week':
                $startDate = $currentDate->copy()->subWeeks(4)->startOfWeek();
                $endDate = $currentDate->copy()->endOfWeek();
                break;
            case 'month':
                $startDate = $currentDate->copy()->subMonths(6)->startOfMonth();
                $endDate = $currentDate->copy()->endOfMonth();
                break;
            case 'year':
                $startDate = $currentDate->copy()->subYears(2)->startOfYear();
                $endDate = $currentDate->copy()->endOfYear();
                break;
            default:
                $startDate = $currentDate->copy()->subMonths(6)->startOfMonth();
                $endDate = $currentDate->copy()->endOfMonth();
        }

        $dates = [];
        $averageRatings = [];
        $completedReviews = [];
        $pendingReviews = [];

        $current = $startDate->copy();
        while ($current <= $endDate) {
            $dates[] = $current->format($period === 'week' ? 'W' : ($period === 'month' ? 'M Y' : 'Y'));
            
            if ($period === 'week') {
                $averageRatings[] = round(Performance::whereBetween('review_date', [
                    $current->copy()->startOfWeek(),
                    $current->copy()->endOfWeek()
                ])->where('status', 'completed')->avg('overall_rating') ?? 0, 2);
                
                $completedReviews[] = Performance::whereBetween('review_date', [
                    $current->copy()->startOfWeek(),
                    $current->copy()->endOfWeek()
                ])->where('status', 'completed')->count();
                
                $pendingReviews[] = Performance::whereBetween('review_date', [
                    $current->copy()->startOfWeek(),
                    $current->copy()->endOfWeek()
                ])->where('status', 'pending')->count();
            } elseif ($period === 'month') {
                $averageRatings[] = round(Performance::whereMonth('review_date', $current->month)
                    ->whereYear('review_date', $current->year)
                    ->where('status', 'completed')->avg('overall_rating') ?? 0, 2);
                
                $completedReviews[] = Performance::whereMonth('review_date', $current->month)
                    ->whereYear('review_date', $current->year)
                    ->where('status', 'completed')->count();
                
                $pendingReviews[] = Performance::whereMonth('review_date', $current->month)
                    ->whereYear('review_date', $current->year)
                    ->where('status', 'pending')->count();
            } else {
                $averageRatings[] = round(Performance::whereYear('review_date', $current->year)
                    ->where('status', 'completed')->avg('overall_rating') ?? 0, 2);
                
                $completedReviews[] = Performance::whereYear('review_date', $current->year)
                    ->where('status', 'completed')->count();
                
                $pendingReviews[] = Performance::whereYear('review_date', $current->year)
                    ->where('status', 'pending')->count();
            }

            if ($period === 'week') {
                $current->addWeek();
            } elseif ($period === 'month') {
                $current->addMonth();
            } else {
                $current->addYear();
            }
        }

        return response()->json([
            'labels' => $dates,
            'datasets' => [
                [
                    'label' => 'Average Rating',
                    'data' => $averageRatings,
                    'borderColor' => '#28a745',
                    'backgroundColor' => 'rgba(40, 167, 69, 0.1)',
                ],
                [
                    'label' => 'Completed Reviews',
                    'data' => $completedReviews,
                    'borderColor' => '#007bff',
                    'backgroundColor' => 'rgba(0, 123, 255, 0.1)',
                ],
                [
                    'label' => 'Pending Reviews',
                    'data' => $pendingReviews,
                    'borderColor' => '#ffc107',
                    'backgroundColor' => 'rgba(255, 193, 7, 0.1)',
                ],
            ],
        ]);
    }
}
