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

class ReportController extends Controller
{
    public function __construct()
    {
        // Temporarily disabled for development
        // $this->middleware('auth');
    }

    /**
     * Display the main reports dashboard
     */
    public function index()
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee || $employee->hr_role !== 'hr_team') {
            return view('hr::access-denied');
        }

        $quickStats = $this->getQuickStats();
        $recentReports = $this->getRecentReports();

        return view('hr::reports.index', compact('quickStats', 'recentReports'));
    }

    /**
     * Employee reports
     */
    public function employees(Request $request)
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee || $employee->hr_role !== 'hr_team') {
            return view('hr::access-denied');
        }

        $startDate = $request->get('start_date', Carbon::now()->startOfYear()->format('Y-m-d'));
        $endDate = $request->get('end_date', Carbon::now()->endOfYear()->format('Y-m-d'));
        $departmentId = $request->get('department_id');
        $employmentStatus = $request->get('employment_status');

        $query = Employee::with(['department', 'position', 'manager']);

        if ($departmentId) {
            $query->where('department_id', $departmentId);
        }

        if ($employmentStatus) {
            $query->where('employment_status', $employmentStatus);
        }

        $employees = $query->get();

        $totalEmployees = $employees->count();
        $report = [
            'total_employees' => $totalEmployees,
            'by_department' => $employees->groupBy('department.name')
                ->map(function ($group) use ($totalEmployees) {
                    return [
                        'count' => (int)$group->count(),
                        'percentage' => $totalEmployees > 0 ? round(($group->count() / $totalEmployees) * 100, 2) : 0,
                    ];
                }),
            'by_position' => $employees->groupBy('position.title')
                ->map(function ($group) use ($totalEmployees) {
                    return [
                        'count' => (int)$group->count(),
                        'percentage' => $totalEmployees > 0 ? round(($group->count() / $totalEmployees) * 100, 2) : 0,
                    ];
                }),
            'by_status' => $employees->groupBy('employment_status')
                ->map(function ($group) use ($totalEmployees) {
                    return [
                        'count' => (int)$group->count(),
                        'percentage' => $totalEmployees > 0 ? round(($group->count() / $totalEmployees) * 100, 2) : 0,
                    ];
                }),
            'by_role' => $employees->groupBy('hr_role')
                ->map(function ($group) use ($totalEmployees) {
                    return [
                        'count' => (int)$group->count(),
                        'percentage' => $totalEmployees > 0 ? round(($group->count() / $totalEmployees) * 100, 2) : 0,
                    ];
                }),
            'hire_trends' => $this->getHireTrends($startDate, $endDate),
            'salary_distribution' => $this->getSalaryDistribution($employees),
        ];

        $departments = Department::where('status', 'active')->excludeExcluded()->get();
        $employmentStatuses = ['active', 'inactive', 'terminated', 'resigned', 'retired', 'suspended'];

        return view('hr::reports.employees', compact('report', 'startDate', 'endDate', 'departments', 'departmentId', 'employmentStatuses', 'employmentStatus'));
    }

    /**
     * Attendance reports
     */
    public function attendance(Request $request)
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee || $employee->hr_role !== 'hr_team') {
            return view('hr::access-denied');
        }

        $startDate = $request->get('start_date', Carbon::now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->get('end_date', Carbon::now()->endOfMonth()->format('Y-m-d'));
        $departmentId = $request->get('department_id');

        $query = Attendance::with(['employee.department'])
            ->whereBetween('date', [$startDate, $endDate]);

        if ($departmentId) {
            $query->whereHas('employee', function ($q) use ($departmentId) {
                $q->where('department_id', $departmentId);
            });
        }

        $attendances = $query->get();

        $totalRecords = $attendances->count();
        $report = [
            'total_records' => $totalRecords,
            'total_hours' => (float)($attendances->sum('total_working_hours') ?: 0),
            'average_hours_per_day' => $totalRecords > 0 ? (float)($attendances->avg('total_working_hours') ?: 0) : 0,
            'by_department' => $attendances->groupBy('employee.department.name')
                ->map(function ($group) {
                    return [
                        'count' => (int)$group->count(),
                        'total_hours' => (float)($group->sum('total_working_hours') ?: 0),
                        'average_hours' => $group->count() > 0 ? round((float)($group->avg('total_working_hours') ?: 0), 2) : 0,
                    ];
                }),
            'daily_trends' => $this->getDailyAttendanceTrends($startDate, $endDate, $departmentId),
            'late_arrivals' => (int)$attendances->where('is_late', true)->count(),
            'early_departures' => (int)$attendances->where('is_early_departure', true)->count(),
            'overtime_hours' => (float)($attendances->sum('overtime_hours') ?: 0),
        ];

        $departments = Department::where('status', 'active')->excludeExcluded()->get();

        return view('hr::reports.attendance', compact('report', 'startDate', 'endDate', 'departments', 'departmentId'));
    }

    /**
     * Leave reports
     */
    public function leaves(Request $request)
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee || $employee->hr_role !== 'hr_team') {
            return view('hr::access-denied');
        }

        $startDate = $request->get('start_date', Carbon::now()->startOfYear()->format('Y-m-d'));
        $endDate = $request->get('end_date', Carbon::now()->endOfYear()->format('Y-m-d'));
        $departmentId = $request->get('department_id');
        $leaveType = $request->get('leave_type');

        $query = Leave::with(['employee.department'])
            ->whereBetween('start_date', [$startDate, $endDate]);

        if ($departmentId) {
            $query->whereHas('employee', function ($q) use ($departmentId) {
                $q->where('department_id', $departmentId);
            });
        }

        if ($leaveType) {
            $query->where('leave_type', $leaveType);
        }

        $leaves = $query->get();
        $totalLeaves = $leaves->count();

        $report = [
            'total_leaves' => $totalLeaves,
            'total_days' => (float)($leaves->sum('total_days') ?: 0),
            'pending_leaves' => (int)$leaves->where('status', 'pending')->count(),
            'approved_leaves' => (int)$leaves->where('status', 'approved')->count(),
            'rejected_leaves' => (int)$leaves->where('status', 'rejected')->count(),
            'cancelled_leaves' => (int)$leaves->where('status', 'cancelled')->count(),
            'by_type' => $leaves->groupBy('leave_type')
                ->map(function ($group) {
                    return [
                        'count' => (int)$group->count(),
                        'total_days' => (float)($group->sum('total_days') ?: 0),
                        'average_days' => $group->count() > 0 ? round((float)($group->avg('total_days') ?: 0), 2) : 0,
                    ];
                }),
            'by_status' => $leaves->groupBy('status')
                ->map(function ($group) use ($totalLeaves) {
                    return [
                        'count' => (int)$group->count(),
                        'days' => (float)($group->sum('total_days') ?: 0),
                        'percentage' => $totalLeaves > 0 ? round(($group->count() / $totalLeaves) * 100, 2) : 0,
                    ];
                }),
            'by_department' => $leaves->groupBy('employee.department.name')
                ->map(function ($group) {
                    return [
                        'count' => (int)$group->count(),
                        'total_days' => (float)($group->sum('total_days') ?: 0),
                        'average_days' => $group->count() > 0 ? round((float)($group->avg('total_days') ?: 0), 2) : 0,
                    ];
                }),
            'monthly_trends' => $this->getMonthlyLeaveTrends($startDate, $endDate, $departmentId),
        ];

        $departments = Department::where('status', 'active')->excludeExcluded()->get();
        $leaveTypes = ['vacation', 'sick', 'personal', 'maternity', 'paternity', 'bereavement', 'other'];

        return view('hr::reports.leaves', compact('report', 'startDate', 'endDate', 'departments', 'departmentId', 'leaveTypes', 'leaveType'));
    }

    /**
     * Performance reports
     */
    public function performance(Request $request)
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee || !$employee->canManageEmployees()) {
            return view('hr::access-denied');
        }

        $startDate = $request->get('start_date', Carbon::now()->startOfYear()->format('Y-m-d'));
        $endDate = $request->get('end_date', Carbon::now()->endOfYear()->format('Y-m-d'));
        $departmentId = $request->get('department_id');

        $query = Performance::with(['employee.department', 'reviewer'])
            ->whereBetween('review_date', [$startDate, $endDate]);

        // Role-based data filtering
        if ($employee->isDepartmentScoped()) {
            // Managers can only see performance data from their department
            $query->whereHas('employee', function ($q) use ($employee) {
                $q->where('department_id', $employee->department_id);
            });
            
            // Override department filter for managers - they can only see their own department
            $departmentId = $employee->department_id;
        } elseif ($departmentId) {
            // HR team can filter by any department
            $query->whereHas('employee', function ($q) use ($departmentId) {
                $q->where('department_id', $departmentId);
            });
        }

        $performances = $query->get();

        $totalPerformances = $performances->count();
        $report = [
            'total_reviews' => $totalPerformances,
            'average_rating' => $totalPerformances > 0 ? round((float)($performances->avg('overall_score') ?: 0), 2) : 0,
            'by_rating' => $performances->groupBy('overall_rating')
                ->map(function ($group) use ($totalPerformances) {
                    return [
                        'count' => (int)$group->count(),
                        'percentage' => $totalPerformances > 0 ? round(($group->count() / $totalPerformances) * 100, 2) : 0,
                    ];
                }),
            'by_department' => $performances->groupBy('employee.department.name')
                ->map(function ($group) {
                    return [
                        'count' => (int)$group->count(),
                        'average_rating' => $group->count() > 0 ? round((float)($group->avg('overall_score') ?: 0), 2) : 0,
                    ];
                }),
            'by_status' => $performances->groupBy('status')
                ->map(function ($group) use ($totalPerformances) {
                    return [
                        'count' => (int)$group->count(),
                        'percentage' => $totalPerformances > 0 ? round(($group->count() / $totalPerformances) * 100, 2) : 0,
                    ];
                }),
            'rating_trends' => $this->getRatingTrends($startDate, $endDate, $departmentId),
        ];

        // Get departments based on role
        if ($employee->isDepartmentScoped()) {
            // Managers can only see their own department
            $departments = Department::where('id', $employee->department_id)
                ->where('status', 'active')
                ->excludeExcluded()
                ->get();
        } else {
            // HR team can see all active departments
            $departments = Department::where('status', 'active')->excludeExcluded()->get();
        }

        return view('hr::reports.performance', compact('report', 'startDate', 'endDate', 'departments', 'departmentId', 'employee'));
    }

    /**
     * Training reports
     */
    public function training(Request $request)
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee || $employee->hr_role !== 'hr_team') {
            return view('hr::access-denied');
        }

        $startDate = $request->get('start_date', Carbon::now()->startOfYear()->format('Y-m-d'));
        $endDate = $request->get('end_date', Carbon::now()->endOfYear()->format('Y-m-d'));
        $departmentId = $request->get('department_id');

        $query = Training::with(['department', 'enrollments.employee'])
            ->whereBetween('start_date', [$startDate, $endDate]);

        if ($departmentId) {
            $query->where('department_id', $departmentId);
        }

        $trainings = $query->get();

        $totalTrainings = $trainings->count();
        $report = [
            'total_trainings' => $totalTrainings,
            'total_enrollments' => $trainings->sum(function ($training) {
                return (int)$training->enrollments->count();
            }),
            'completion_rate' => $this->calculateCompletionRate($trainings),
            'by_type' => $trainings->groupBy('training_type')
                ->map(function ($group) {
                    return [
                        'count' => (int)$group->count(),
                        'enrollments' => $group->sum(function ($training) {
                            return (int)$training->enrollments->count();
                        }),
                    ];
                }),
            'by_department' => $trainings->groupBy('department.name')
                ->map(function ($group) {
                    return [
                        'count' => (int)$group->count(),
                        'enrollments' => $group->sum(function ($training) {
                            return (int)$training->enrollments->count();
                        }),
                    ];
                }),
            'by_status' => $trainings->groupBy('status')
                ->map(function ($group) use ($totalTrainings) {
                    return [
                        'count' => (int)$group->count(),
                        'percentage' => $totalTrainings > 0 ? round(($group->count() / $totalTrainings) * 100, 2) : 0,
                    ];
                }),
        ];

        $departments = Department::where('status', 'active')->excludeExcluded()->get();

        return view('hr::reports.training', compact('report', 'startDate', 'endDate', 'departments', 'departmentId', 'employee'));
    }

    /**
     * Payroll reports
     */
    public function payroll(Request $request)
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee || $employee->hr_role !== 'hr_team') {
            return view('hr::access-denied');
        }

        $startDate = $request->get('start_date', Carbon::now()->startOfYear()->format('Y-m-d'));
        $endDate = $request->get('end_date', Carbon::now()->endOfYear()->format('Y-m-d'));
        $departmentId = $request->get('department_id');

        $query = Payroll::with(['employee.department'])
            ->whereBetween('pay_date', [$startDate, $endDate]);

        if ($departmentId) {
            $query->whereHas('employee', function ($q) use ($departmentId) {
                $q->where('department_id', $departmentId);
            });
        }

        $payrolls = $query->get();

        $report = [
            'total_payrolls' => $payrolls->count(),
            'total_gross_pay' => $payrolls->sum('gross_salary'),
            'total_net_pay' => $payrolls->sum('net_salary'),
            'total_taxes' => $payrolls->sum('tax_amount'),
            'total_deductions' => $payrolls->sum('insurance_amount'),
            'by_department' => $payrolls->groupBy('employee.department.name')
                ->map(function ($group) {
                    return [
                        'count' => $group->count(),
                        'gross_pay' => $group->sum('gross_salary'),
                        'net_pay' => $group->sum('net_salary'),
                        'average_net_pay' => round($group->avg('net_salary'), 2),
                    ];
                }),
            'by_status' => $payrolls->groupBy('status')
                ->map(function ($group) {
                    return [
                        'count' => $group->count(),
                        'total_amount' => $group->sum('net_salary'),
                    ];
                }),
            'monthly_trends' => $this->getMonthlyPayrollTrends($startDate, $endDate, $departmentId),
        ];

        $departments = Department::where('status', 'active')->excludeExcluded()->get();

        return view('hr::reports.payroll', compact('report', 'startDate', 'endDate', 'departments', 'departmentId'));
    }

    /**
     * Comprehensive HR dashboard report
     */
    public function dashboard(Request $request)
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee || $employee->hr_role !== 'hr_team') {
            return view('hr::access-denied');
        }

        $startDate = $request->get('start_date', Carbon::now()->startOfYear()->format('Y-m-d'));
        $endDate = $request->get('end_date', Carbon::now()->endOfYear()->format('Y-m-d'));

        $report = [
            'employee_overview' => $this->getEmployeeOverview($startDate, $endDate),
            'attendance_summary' => $this->getAttendanceSummary($startDate, $endDate),
            'leave_summary' => $this->getLeaveSummary($startDate, $endDate),
            'performance_summary' => $this->getPerformanceSummary($startDate, $endDate),
            'training_summary' => $this->getTrainingSummary($startDate, $endDate),
            'payroll_summary' => $this->getPayrollSummary($startDate, $endDate),
            'department_comparison' => $this->getDepartmentComparison($startDate, $endDate),
            'monthly_trends' => $this->getMonthlyTrends($startDate, $endDate),
        ];

        return view('hr::reports.dashboard', compact('report', 'startDate', 'endDate'));
    }

    /**
     * Export report data
     */
    public function export(Request $request)
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee || $employee->hr_role !== 'hr_team') {
            return view('hr::access-denied');
        }

        $reportType = $request->get('report_type');
        $startDate = $request->get('start_date');
        $endDate = $request->get('end_date');
        $departmentId = $request->get('department_id');

        $filename = "hr_{$reportType}_report_{$startDate}_to_{$endDate}.csv";
        
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function() use ($reportType, $startDate, $endDate, $departmentId) {
            $file = fopen('php://output', 'w');
            
            switch ($reportType) {
                case 'employees':
                    $this->exportEmployeeData($file, $startDate, $endDate, $departmentId);
                    break;
                case 'attendance':
                    $this->exportAttendanceData($file, $startDate, $endDate, $departmentId);
                    break;
                case 'leaves':
                    $this->exportLeaveData($file, $startDate, $endDate, $departmentId);
                    break;
                case 'performance':
                    $this->exportPerformanceData($file, $startDate, $endDate, $departmentId);
                    break;
                case 'training':
                    $this->exportTrainingData($file, $startDate, $endDate, $departmentId);
                    break;
                case 'payroll':
                    $this->exportPayrollData($file, $startDate, $endDate, $departmentId);
                    break;
                default:
                    fputcsv($file, ['Report type not supported']);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    // Helper methods for generating report data
    private function getQuickStats()
    {
        return [
            'total_employees' => Employee::count(),
            'active_employees' => Employee::where('employment_status', 'active')->count(),
            'total_departments' => Department::excludeExcluded()->count(),
            'pending_leaves' => Leave::where('status', 'pending')->count(),
            'pending_performances' => Performance::where('status', 'pending')->count(),
            'total_trainings' => Training::count(),
        ];
    }

    private function getRecentReports()
    {
        // This would typically come from a reports log table
        return collect([
            ['type' => 'Employee Report', 'generated_at' => Carbon::now()->subDays(1)],
            ['type' => 'Attendance Report', 'generated_at' => Carbon::now()->subDays(2)],
            ['type' => 'Leave Report', 'generated_at' => Carbon::now()->subDays(3)],
        ]);
    }

    private function getHireTrends($startDate, $endDate)
    {
        return Employee::selectRaw('MONTH(hire_date) as month, COUNT(*) as count')
            ->whereBetween('hire_date', [$startDate, $endDate])
            ->groupBy('month')
            ->orderBy('month')
            ->get()
            ->map(function ($item) {
                return [
                    'month' => Carbon::createFromDate(null, $item->month, 1)->format('M'),
                    'count' => $item->count,
                ];
            });
    }

    private function getSalaryDistribution($employees)
    {
        $ranges = [
            '0-50000' => 0,
            '50001-75000' => 0,
            '75001-100000' => 0,
            '100001-125000' => 0,
            '125001-150000' => 0,
            '150001+' => 0,
        ];

        foreach ($employees as $employee) {
            $salary = $employee->base_salary;
            if ($salary <= 50000) $ranges['0-50000']++;
            elseif ($salary <= 75000) $ranges['50001-75000']++;
            elseif ($salary <= 100000) $ranges['75001-100000']++;
            elseif ($salary <= 125000) $ranges['100001-125000']++;
            elseif ($salary <= 150000) $ranges['125001-150000']++;
            else $ranges['150001+']++;
        }

        return $ranges;
    }

    private function getDailyAttendanceTrends($startDate, $endDate, $departmentId)
    {
        $query = Attendance::selectRaw('DATE(date) as date, AVG(total_working_hours) as avg_hours, COUNT(*) as count')
            ->whereBetween('date', [$startDate, $endDate])
            ->groupBy('date')
            ->orderBy('date');

        if ($departmentId) {
            $query->whereHas('employee', function ($q) use ($departmentId) {
                $q->where('department_id', $departmentId);
            });
        }

        return $query->get();
    }

    private function getMonthlyLeaveTrends($startDate, $endDate, $departmentId)
    {
        $query = Leave::selectRaw('MONTH(start_date) as month, COUNT(*) as count, SUM(total_days) as total_days')
            ->whereBetween('start_date', [$startDate, $endDate])
            ->groupBy('month')
            ->orderBy('month');

        if ($departmentId) {
            $query->whereHas('employee', function ($q) use ($departmentId) {
                $q->where('department_id', $departmentId);
            });
        }

        return $query->get()->map(function ($item) {
            return [
                'month' => Carbon::createFromDate(null, $item->month, 1)->format('M'),
                'count' => $item->count,
                'total_days' => $item->total_days,
            ];
        });
    }

    private function getRatingTrends($startDate, $endDate, $departmentId)
    {
        $query = Performance::selectRaw('MONTH(review_date) as month, AVG(overall_score) as avg_rating, COUNT(*) as count')
            ->whereBetween('review_date', [$startDate, $endDate])
            ->groupBy('month')
            ->orderBy('month');

        if ($departmentId) {
            $query->whereHas('employee', function ($q) use ($departmentId) {
                $q->where('department_id', $departmentId);
            });
        }

        return $query->get()->map(function ($item) {
            return [
                'month' => Carbon::createFromDate(null, $item->month, 1)->format('M'),
                'avg_rating' => round($item->avg_rating, 2),
                'count' => $item->count,
            ];
        });
    }

    private function calculateCompletionRate($trainings)
    {
        $totalEnrollments = $trainings->sum(function ($training) {
            return $training->enrollments->count();
        });

        $completedEnrollments = $trainings->sum(function ($training) {
            return $training->enrollments->where('status', 'completed')->count();
        });

        return $totalEnrollments > 0 ? round(($completedEnrollments / $totalEnrollments) * 100, 2) : 0;
    }

    private function getMonthlyPayrollTrends($startDate, $endDate, $departmentId)
    {
        $query = Payroll::selectRaw('MONTH(pay_date) as month, SUM(gross_salary) as total_gross, SUM(net_salary) as total_net, COUNT(*) as count')
            ->whereBetween('pay_date', [$startDate, $endDate])
            ->groupBy('month')
            ->orderBy('month');

        if ($departmentId) {
            $query->whereHas('employee', function ($q) use ($departmentId) {
                $q->where('department_id', $departmentId);
            });
        }

        return $query->get()->map(function ($item) {
            return [
                'month' => Carbon::createFromDate(null, $item->month, 1)->format('M'),
                'total_gross' => $item->total_gross,
                'total_net' => $item->total_net,
                'count' => $item->count,
            ];
        });
    }

    // Summary methods for dashboard report
    private function getEmployeeOverview($startDate, $endDate)
    {
        return [
            'total' => Employee::count(),
            'active' => Employee::where('employment_status', 'active')->count(),
            'new_hires' => Employee::whereBetween('hire_date', [$startDate, $endDate])->count(),
            'terminations' => Employee::whereBetween('termination_date', [$startDate, $endDate])->count(),
        ];
    }

    private function getAttendanceSummary($startDate, $endDate)
    {
        $attendances = Attendance::whereBetween('date', [$startDate, $endDate])->get();
        
        return [
            'total_records' => $attendances->count(),
            'total_hours' => $attendances->sum('total_working_hours'),
            'average_hours' => round($attendances->avg('total_working_hours'), 2),
            'overtime_hours' => $attendances->sum('overtime_hours'),
        ];
    }

    private function getLeaveSummary($startDate, $endDate)
    {
        $leaves = Leave::whereBetween('start_date', [$startDate, $endDate])->get();
        
        return [
            'total_requests' => $leaves->count(),
            'approved' => $leaves->where('status', 'approved')->count(),
            'pending' => $leaves->where('status', 'pending')->count(),
            'rejected' => $leaves->where('status', 'rejected')->count(),
            'total_days' => $leaves->sum('total_days'),
        ];
    }

    private function getPerformanceSummary($startDate, $endDate)
    {
        $performances = Performance::whereBetween('review_date', [$startDate, $endDate])->get();
        
        return [
            'total_reviews' => $performances->count(),
            'average_rating' => round($performances->avg('overall_score'), 2),
            'pending' => $performances->where('status', 'pending')->count(),
            'completed' => $performances->where('status', 'completed')->count(),
        ];
    }

    private function getTrainingSummary($startDate, $endDate)
    {
        $trainings = Training::whereBetween('start_date', [$startDate, $endDate])->get();
        
        return [
            'total_programs' => $trainings->count(),
            'active' => $trainings->where('status', 'active')->count(),
            'completed' => $trainings->where('status', 'completed')->count(),
            'total_enrollments' => $trainings->sum(function ($training) {
                return $training->enrollments->count();
            }),
        ];
    }

    private function getPayrollSummary($startDate, $endDate)
    {
        $payrolls = Payroll::whereBetween('pay_date', [$startDate, $endDate])->get();
        
        return [
            'total_payrolls' => $payrolls->count(),
            'total_gross' => $payrolls->sum('gross_salary'),
            'total_net' => $payrolls->sum('net_salary'),
            'total_taxes' => $payrolls->sum('tax_amount'),
        ];
    }

    private function getDepartmentComparison($startDate, $endDate)
    {
        return Department::with(['employees'])
            ->get()
            ->map(function ($department) use ($startDate, $endDate) {
                $employees = $department->employees;
                $activeEmployees = $employees->where('employment_status', 'active');
                
                return [
                    'name' => $department->name,
                    'total_employees' => $employees->count(),
                    'active_employees' => $activeEmployees->count(),
                    'average_salary' => $activeEmployees->count() > 0 ? 
                        round($activeEmployees->avg('base_salary'), 2) : 0,
                ];
            });
    }

    private function getMonthlyTrends($startDate, $endDate)
    {
        $months = [];
        $currentDate = Carbon::parse($startDate);
        $endDate = Carbon::parse($endDate);

        while ($currentDate <= $endDate) {
            $monthKey = $currentDate->format('Y-m');
            $months[$monthKey] = [
                'month' => $currentDate->format('M Y'),
                'employees' => Employee::whereYear('hire_date', $currentDate->year)
                    ->whereMonth('hire_date', $currentDate->month)
                    ->count(),
                'leaves' => Leave::whereYear('start_date', $currentDate->year)
                    ->whereMonth('start_date', $currentDate->month)
                    ->count(),
                'performances' => Performance::whereYear('review_date', $currentDate->year)
                    ->whereMonth('review_date', $currentDate->month)
                    ->count(),
            ];
            
            $currentDate->addMonth();
        }

        return $months;
    }

    // Export methods
    private function exportEmployeeData($file, $startDate, $endDate, $departmentId)
    {
        fputcsv($file, ['ID', 'Name', 'Email', 'Department', 'Position', 'Status', 'Hire Date', 'Salary']);
        
        $query = Employee::with(['department', 'position'])
            ->whereBetween('hire_date', [$startDate, $endDate]);

        if ($departmentId) {
            $query->where('department_id', $departmentId);
        }

        $employees = $query->get();

        foreach ($employees as $employee) {
            fputcsv($file, [
                $employee->id,
                $employee->first_name . ' ' . $employee->last_name,
                $employee->email,
                $employee->department ? $employee->department->name : 'N/A',
                $employee->position ? $employee->position->title : 'N/A',
                $employee->employment_status,
                $employee->hire_date,
                $employee->base_salary,
            ]);
        }
    }

    private function exportAttendanceData($file, $startDate, $endDate, $departmentId)
    {
        fputcsv($file, ['Date', 'Employee', 'Department', 'Check In', 'Check Out', 'Total Hours', 'Overtime']);
        
        $query = Attendance::with(['employee.department'])
            ->whereBetween('date', [$startDate, $endDate]);

        if ($departmentId) {
            $query->whereHas('employee', function ($q) use ($departmentId) {
                $q->where('department_id', $departmentId);
            });
        }

        $attendances = $query->get();

        foreach ($attendances as $attendance) {
            fputcsv($file, [
                $attendance->date,
                $attendance->employee->first_name . ' ' . $attendance->employee->last_name,
                $attendance->employee->department ? $attendance->employee->department->name : 'N/A',
                $attendance->check_in_time,
                $attendance->check_out_time,
                $attendance->total_working_hours,
                $attendance->overtime_hours,
            ]);
        }
    }

    private function exportLeaveData($file, $startDate, $endDate, $departmentId)
    {
        fputcsv($file, ['Employee', 'Department', 'Leave Type', 'Start Date', 'End Date', 'Total Days', 'Status']);
        
        $query = Leave::with(['employee.department'])
            ->whereBetween('start_date', [$startDate, $endDate]);

        if ($departmentId) {
            $query->whereHas('employee', function ($q) use ($departmentId) {
                $q->where('department_id', $departmentId);
            });
        }

        $leaves = $query->get();

        foreach ($leaves as $leave) {
            fputcsv($file, [
                $leave->employee->first_name . ' ' . $leave->employee->last_name,
                $leave->employee->department ? $leave->employee->department->name : 'N/A',
                $leave->leave_type,
                $leave->start_date,
                $leave->end_date,
                $leave->total_days,
                $leave->status,
            ]);
        }
    }

    private function exportPerformanceData($file, $startDate, $endDate, $departmentId)
    {
        fputcsv($file, ['Employee', 'Department', 'Review Date', 'Overall Rating', 'Status', 'Reviewer']);
        
        $query = Performance::with(['employee.department', 'reviewer'])
            ->whereBetween('review_date', [$startDate, $endDate]);

        if ($departmentId) {
            $query->whereHas('employee', function ($q) use ($departmentId) {
                $q->where('department_id', $departmentId);
            });
        }

        $performances = $query->get();

        foreach ($performances as $performance) {
            fputcsv($file, [
                $performance->employee->first_name . ' ' . $performance->employee->last_name,
                $performance->employee->department ? $performance->employee->department->name : 'N/A',
                $performance->review_date,
                $performance->overall_rating,
                $performance->status,
                $performance->reviewer ? $performance->reviewer->first_name . ' ' . $performance->reviewer->last_name : 'N/A',
            ]);
        }
    }

    private function exportTrainingData($file, $startDate, $endDate, $departmentId)
    {
        fputcsv($file, ['Training Name', 'Type', 'Department', 'Start Date', 'End Date', 'Status', 'Enrollments']);
        
        $query = Training::with(['department', 'enrollments'])
            ->whereBetween('start_date', [$startDate, $endDate]);

        if ($departmentId) {
            $query->where('department_id', $departmentId);
        }

        $trainings = $query->get();

        foreach ($trainings as $training) {
            fputcsv($file, [
                $training->name,
                $training->training_type,
                $training->department ? $training->department->name : 'N/A',
                $training->start_date,
                $training->end_date,
                $training->status,
                $training->enrollments->count(),
            ]);
        }
    }

    private function exportPayrollData($file, $startDate, $endDate, $departmentId)
    {
        fputcsv($file, ['Employee', 'Department', 'Payroll Date', 'Gross Pay', 'Net Pay', 'Taxes', 'Deductions', 'Status']);
        
        $query = Payroll::with(['employee.department'])
            ->whereBetween('pay_date', [$startDate, $endDate]);

        if ($departmentId) {
            $query->whereHas('employee', function ($q) use ($departmentId) {
                $q->where('department_id', $departmentId);
            });
        }

        $payrolls = $query->get();

        foreach ($payrolls as $payroll) {
            fputcsv($file, [
                $payroll->employee->first_name . ' ' . $payroll->employee->last_name,
                $payroll->employee->department ? $payroll->employee->department->name : 'N/A',
                $payroll->pay_date,
                $payroll->gross_salary,
                $payroll->net_salary,
                $payroll->tax_amount,
                $payroll->insurance_amount,
                $payroll->status,
            ]);
        }
    }

    /**
     * Recruitment reports
     */
    public function recruitment(Request $request)
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee || $employee->hr_role !== 'hr_team') {
            return view('hr::access-denied');
        }

        $startDate = $request->get('start_date', Carbon::now()->startOfYear()->format('Y-m-d'));
        $endDate = $request->get('end_date', Carbon::now()->endOfYear()->format('Y-m-d'));
        $departmentId = $request->get('department_id');
        $status = $request->get('status');

        $query = Recruitment::with(['position.department', 'hiringManager', 'recruiter']);

        if ($departmentId) {
            $query->where('department_id', $departmentId);
        }

        if ($status) {
            $query->where('status', $status);
        }

        $recruitments = $query->get();
        $totalRecruitments = $recruitments->count();

        $report = [
            'total_recruitments' => $totalRecruitments,
            'total_positions' => (int)$recruitments->sum('headcount'),
            'total_applications' => 0, // Not available in current schema
            'total_shortlisted' => 0, // Not available in current schema
            'total_interviews' => 0, // Not available in current schema
            'total_offers' => 0, // Not available in current schema
            'total_hired' => (int)$recruitments->sum('filled_count'),
            'total_rejections' => 0, // Not available in current schema
            'by_status' => $recruitments->groupBy('status')
                ->map(function ($group) use ($totalRecruitments) {
                    return [
                        'count' => (int)$group->count(),
                        'positions' => (int)$group->sum('headcount'),
                        'applications' => 0, // Not available in current schema
                        'percentage' => $totalRecruitments > 0 ? round(($group->count() / $totalRecruitments) * 100, 2) : 0,
                    ];
                }),
            'by_department' => $recruitments->groupBy('position.department.name')
                ->map(function ($group) {
                    return [
                        'count' => (int)$group->count(),
                        'positions' => (int)$group->sum('headcount'),
                        'applications' => 0, // Not available in current schema
                        'hired' => (int)$group->sum('filled_count'),
                        'average_time_to_hire' => 0, // Not available in current schema
                    ];
                }),
            'by_position' => $recruitments->groupBy('position.title')
                ->map(function ($group) {
                    return [
                        'count' => (int)$group->count(),
                        'positions' => (int)$group->sum('headcount'),
                        'applications' => 0, // Not available in current schema
                        'hired' => (int)$group->sum('filled_count'),
                        'success_rate' => $group->sum('headcount') > 0 ? round(($group->sum('filled_count') / $group->sum('headcount')) * 100, 2) : 0,
                    ];
                }),
            'monthly_trends' => $this->getMonthlyRecruitmentTrends($startDate, $endDate, $departmentId),
        ];

        $departments = Department::where('status', 'active')->excludeExcluded()->get();
        $statuses = ['draft', 'published', 'active', 'closed', 'cancelled'];

        return view('hr::reports.recruitment', compact('report', 'startDate', 'endDate', 'departments', 'departmentId', 'statuses', 'status'));
    }

    /**
     * Get monthly recruitment trends
     */
    private function getMonthlyRecruitmentTrends($startDate, $endDate, $departmentId = null)
    {
        $query = Recruitment::selectRaw('
            DATE_FORMAT(created_at, "%Y-%m") as month,
            COUNT(*) as count,
            SUM(headcount) as positions,
            0 as applications,
            SUM(filled_count) as hired
        ')
        ->whereBetween('created_at', [$startDate, $endDate])
        ->groupBy('month')
        ->orderBy('month');

        if ($departmentId) {
            $query->where('department_id', $departmentId);
        }

        return $query->get()->map(function ($item) {
            return [
                'month' => $item->month,
                'count' => (int)$item->count,
                'positions' => (int)$item->positions,
                'applications' => (int)$item->applications,
                'hired' => (int)$item->hired,
            ];
        });
    }
}
