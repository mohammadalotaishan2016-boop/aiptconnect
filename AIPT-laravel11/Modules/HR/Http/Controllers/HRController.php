<?php

namespace Modules\HR\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Modules\HR\Services\LeaveEntitlementService;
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
use Modules\HR\Entities\Document;
use Modules\HR\Entities\Contract;
use Carbon\Carbon;
use Modules\HR\Support\HrRole;

class HRController extends Controller
{
    /**
     * Display the main HR dashboard based on user role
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
            case HrRole::HR_TEAM:
                return $this->hrTeamDashboard();
            case HrRole::DIRECTOR:
                return $this->directorDashboard();
            case HrRole::MANAGER:
                return $this->managerDashboard();
            case HrRole::EMPLOYEE:
                return $this->employeeDashboard();
            default:
                return view('hr::access-denied');
        }
    }

    /**
     * HR Team Dashboard
     */
    public function hrTeamDashboard()
    {
        $stats = [
            'total_employees' => Employee::where('employment_status', 'active')->count(),
            'total_departments' => Department::count(),
            'pending_leaves' => Leave::where('status', 'pending')->count(),
            'pending_excuses' => Excuse::where('status', 'pending')->count(),
            'pending_salary_confirmations' => SalaryConfirmation::where('status', 'pending')->count(),
            'active_recruitments' => Recruitment::where('status', 'open')->count(),
            'active_onboardings' => Onboarding::where('status', 'in_progress')->count(),
            'active_contracts' => Contract::where('status', 'active')->count(),
            'expiring_contracts' => Contract::expiring(30)->count(),
            'contracts_requiring_review' => Contract::requiresReview()->count(),
        ];

        $recentActivities = $this->getRecentActivities();
        $departmentStats = $this->getDepartmentStats();
        $leaveRequests = Leave::with(['employee.department', 'employee.position'])
            ->where('status', 'pending')
            ->latest()
            ->take(10)
            ->get();
        $documentsForReview = $this->getDocumentsForReview();
        $expiringContracts = $this->getExpiringContracts();
        $contractsRequiringReview = $this->getContractsRequiringReview();

        return view('hr::dashboard.hr-team', compact('stats', 'recentActivities', 'departmentStats', 'leaveRequests', 'documentsForReview', 'expiringContracts', 'contractsRequiringReview'));
    }

    /**
     * Director Dashboard (organization-wide, same data scope as HR team overview)
     */
    public function directorDashboard()
    {
        return $this->hrTeamDashboard();
    }

    /**
     * Manager Dashboard
     */
    public function managerDashboard()
    {
        $user = Auth::user();
        $employee = $user->hrEmployee;
        
        if (!$employee) {
            return view('hr::access-denied');
        }

        // Check if user is a department manager (by user_id)
        $department = Department::where('manager_id', $employee->user_id)->first();
        
        // If not a department manager, check if they have manager role
        if (! $department && ! HrRole::isManager($employee->hr_role)) {
            return view('hr::access-denied');
        }

        // If they're a department manager but not assigned to a department, use their managed department
        if ($department && !$employee->department_id) {
            $employee->department_id = $department->id;
        }

        $employees = Employee::where('department_id', $employee->department_id)
            ->where('employment_status', 'active')
            ->get();

        $pendingRequests = $this->getPendingRequests($employee->department_id);
        $stats = $this->getManagerStats($employee->department_id);
        $departmentVacationStats = $this->getDepartmentVacationStats($employee->department_id);
        $recentActivities = $this->getRecentActivities($employee->department_id);
        $documentsForReview = $this->getDocumentsForReview();
        $departmentContracts = $this->getDepartmentContracts($employee->department_id);

        return view('hr::dashboard.manager', compact(
            'department', 
            'employees', 
            'pendingRequests', 
            'stats',
            'departmentVacationStats', 
            'recentActivities',
            'documentsForReview',
            'departmentContracts'
        ));
    }

    /**
     * Employee Dashboard
     * Note: Accessible by all employees regardless of their primary role
     */
    public function employeeDashboard()
    {
        $user = Auth::user();
        $employee = $user->hrEmployee;
        
        // Allow all employees to access their personal dashboard
        if (!$employee) {
            return view('hr::access-denied');
        }

        $leaveBalance = $this->getLeaveBalance($employee->id);
        $vacationRequests = Leave::where('employee_id', $employee->id)
            ->latest()
            ->take(5)
            ->get();
        
        $attendanceStats = $this->getAttendanceStats($employee->id);
        $performanceStats = $this->getPerformanceStats($employee->id);
        $trainingProgress = $this->getTrainingProgress($employee->id);
        $upcomingTrainings = Training::where('status', 'planned')
            ->where('start_date', '>=', Carbon::today())
            ->take(5)
            ->get();

        // Add excuses data for employee dashboard
        $excuses = \Modules\HR\Entities\Excuse::where('employee_id', $employee->id)
            ->latest()
            ->take(5)
            ->get();
        
        $excuseStats = $this->getExcuseStats($employee->id);
        $documentsForReview = $this->getDocumentsForReview();
        $employeeContracts = $this->getEmployeeContracts($employee->id);

        $taskopsStats = \Modules\HR\Support\TaskOpsStats::forEmployee($employee);

        return view('hr::dashboard.employee', compact(
            'employee',
            'leaveBalance',
            'vacationRequests',
            'attendanceStats',
            'performanceStats',
            'trainingProgress',
            'upcomingTrainings',
            'excuses',
            'excuseStats',
            'documentsForReview',
            'employeeContracts',
            'taskopsStats'
        ));
    }

    /**
     * Get recent activities
     */
    private function getRecentActivities($departmentId = null)
    {
        $leaves = Leave::with(['employee.department', 'employee.position'])
            ->latest();

        if ($departmentId) {
            $leaves->whereHas('employee', function($q) use ($departmentId) {
                $q->where('department_id', $departmentId);
            });
        }

        $leaves = $leaves->take(5)->get()->map(function($leave) {
            return [
                'message' => $leave->employee ? "Leave request from {$leave->employee->first_name} {$leave->employee->last_name}" : 'Leave request',
                'timestamp' => $leave->created_at,
                'type' => 'leave'
            ];
        });

        $excuses = Excuse::with(['employee.department', 'employee.position'])
            ->latest();

        if ($departmentId) {
            $excuses->whereHas('employee', function($q) use ($departmentId) {
                $q->where('department_id', $departmentId);
            });
        }

        $excuses = $excuses->take(5)->get()->map(function($excuse) {
            return [
                'message' => $excuse->employee ? "Excuse request from {$excuse->employee->first_name} {$excuse->employee->last_name}" : 'Excuse request',
                'timestamp' => $excuse->created_at,
                'type' => 'excuse'
            ];
        });

        return $leaves->concat($excuses)->sortByDesc('timestamp')->take(5);
    }

    /**
     * Get department statistics
     */
    private function getDepartmentStats()
    {
        return Department::withCount(['employees' => function($query) {
            $query->where('employment_status', 'active');
        }])->get();
    }

    /**
     * Get pending requests for manager's department
     */
    private function getPendingRequests($departmentId)
    {
        $leaves = Leave::with(['employee'])
            ->whereHas('employee', function($query) use ($departmentId) {
                $query->where('department_id', $departmentId);
            })
            ->where('status', 'pending')
            ->latest()
            ->take(5)
            ->get()
            ->map(function($leave) {
                $leave->type = 'leave';
                return $leave;
            });

        $excuses = Excuse::with(['employee'])
            ->whereHas('employee', function($query) use ($departmentId) {
                $query->where('department_id', $departmentId);
            })
            ->where('status', 'pending')
            ->latest()
            ->take(5)
            ->get()
            ->map(function($excuse) {
                $excuse->type = 'excuse';
                return $excuse;
            });

        return $leaves->concat($excuses)->sortByDesc('created_at')->take(5);
    }

    /**
     * Get manager statistics
     */
    private function getManagerStats($departmentId)
    {
        $employeeCount = Employee::where('department_id', $departmentId)
            ->where('employment_status', 'active')
            ->count();

        $pendingLeaves = Leave::whereHas('employee', function($query) use ($departmentId) {
            $query->where('department_id', $departmentId);
        })->where('status', 'pending')->count();

        $pendingExcuses = Excuse::whereHas('employee', function($query) use ($departmentId) {
            $query->where('department_id', $departmentId);
        })->where('status', 'pending')->count();

        $attendanceRate = $this->calculateAttendanceRate($departmentId);

        return [
            'team_size' => $employeeCount,
            'pending_leaves' => $pendingLeaves,
            'pending_excuses' => $pendingExcuses,
            'attendance_rate' => $attendanceRate
        ];
    }

    /**
     * Calculate attendance rate for department
     */
    private function calculateAttendanceRate($departmentId)
    {
        $currentMonth = Carbon::now()->startOfMonth();
        $endOfMonth = Carbon::now()->endOfMonth();
        
        $totalDays = (int) $currentMonth->diffInDays($endOfMonth, true) + 1;
        $presentDays = Attendance::whereHas('employee', function($query) use ($departmentId) {
            $query->where('department_id', $departmentId);
        })
        ->whereBetween('date', [$currentMonth, $endOfMonth])
        ->where('status', 'present')
        ->count();

        $totalExpectedDays = Employee::where('department_id', $departmentId)
            ->where('employment_status', 'active')
            ->count() * $totalDays;

        if ($totalExpectedDays == 0) return 0;
        
        return round(($presentDays / $totalExpectedDays) * 100, 1);
    }

    /**
     * Get department vacation statistics
     */
    private function getDepartmentVacationStats($departmentId)
    {
        return Employee::where('department_id', $departmentId)
            ->where('employment_status', 'active')
            ->get()
            ->map(function($employee) {
                $summary = app(LeaveEntitlementService::class)->annualSummary($employee);

                return (object) [
                    'employee_name' => $employee->first_name . ' ' . $employee->last_name,
                    'used_days' => $summary['used'],
                    'remaining_days' => $summary['available']
                ];
            });
    }

    /**
     * Get leave balance for employee
     */
    private function getLeaveBalance($employeeId)
    {
        $employee = Employee::find($employeeId);
        $summary = $employee ? app(LeaveEntitlementService::class)->annualSummary($employee) : null;

        return (object) [
            'total_days' => $summary ? $summary['entitlement'] + $summary['carried_over'] : 0,
            'used_days' => $summary['used'] ?? 0,
            'remaining_days' => $summary['available'] ?? 0
        ];
    }

    /**
     * Get attendance statistics for employee
     */
    private function getAttendanceStats($employeeId)
    {
        $currentMonth = Carbon::now()->startOfMonth();
        $endOfMonth = Carbon::now()->endOfMonth();
        
        $totalDays = (int) $currentMonth->diffInDays($endOfMonth, true) + 1;
        $presentDays = Attendance::where('employee_id', $employeeId)
            ->whereBetween('date', [$currentMonth, $endOfMonth])
            ->where('status', 'present')
            ->count();
        
        $absentDays = Attendance::where('employee_id', $employeeId)
            ->whereBetween('date', [$currentMonth, $endOfMonth])
            ->where('status', 'absent')
            ->count();
        
        $lateDays = Attendance::where('employee_id', $employeeId)
            ->whereBetween('date', [$currentMonth, $endOfMonth])
            ->where('status', 'late')
            ->count();
        
        return [
            'total_days' => $totalDays,
            'present_days' => $presentDays,
            'absent_days' => $absentDays,
            'late_days' => $lateDays
        ];
    }

    /**
     * Get performance statistics for employee
     */
    private function getPerformanceStats($employeeId)
    {
        $latestPerformance = Performance::where('employee_id', $employeeId)
            ->latest()
            ->first();
        
        return [
            'rating' => $latestPerformance ? $latestPerformance->rating : 'N/A',
            'reviews_count' => Performance::where('employee_id', $employeeId)->count(),
            'last_review_date' => $latestPerformance ? $latestPerformance->review_date : 'N/A'
        ];
    }

    /**
     * Get training progress for employee
     */
    private function getTrainingProgress($employeeId)
    {
        $totalTrainings = Training::where('status', 'completed')->count();
        $completedTrainings = Training::whereHas('enrollments', function($query) use ($employeeId) {
            $query->where('hr_training_enrollments.employee_id', $employeeId)
                  ->where('hr_training_enrollments.status', 'completed');
        })->count();
        
        return [
            'total' => $totalTrainings,
            'completed' => $completedTrainings,
            'in_progress' => Training::whereHas('enrollments', function($query) use ($employeeId) {
                $query->where('hr_training_enrollments.employee_id', $employeeId)
                      ->where('hr_training_enrollments.status', 'in_progress');
            })->count()
        ];
    }

    /**
     * Get excuse statistics for an employee
     */
    private function getExcuseStats($employeeId)
    {
        $currentMonth = Carbon::now()->startOfMonth();
        $nextMonth = Carbon::now()->addMonth()->startOfMonth();
        
        $monthlyExcuses = \Modules\HR\Entities\Excuse::where('employee_id', $employeeId)
            ->whereBetween('date', [$currentMonth, $nextMonth])
            ->get();
        
        $totalHours = $monthlyExcuses->sum('duration_hours');
        $totalExcuses = $monthlyExcuses->count();
        $pendingExcuses = $monthlyExcuses->where('status', 'pending')->count();
        $approvedExcuses = $monthlyExcuses->where('status', 'approved')->count();
        
        // Get monthly limit (you can adjust this based on your business rules)
        $monthlyLimit = 24; // hours per month
        $remainingHours = max(0, $monthlyLimit - $totalHours);
        
        return [
            'total_hours' => $totalHours,
            'total_excuses' => $totalExcuses,
            'pending_excuses' => $pendingExcuses,
            'approved_excuses' => $approvedExcuses,
            'monthly_limit' => $monthlyLimit,
            'remaining_hours' => $remainingHours,
            'limit_percentage' => $monthlyLimit > 0 ? round(($totalHours / $monthlyLimit) * 100, 1) : 0
        ];
    }

    /**
     * Demo Dashboard for development/testing
     */
    private function demoDashboard()
    {
        // Create demo data for testing
        $stats = [
            'total_employees' => 25,
            'total_departments' => 5,
            'pending_leaves' => 3,
            'pending_excuses' => 2,
            'pending_salary_confirmations' => 8,
            'active_recruitments' => 2,
            'active_onboardings' => 1,
        ];

        $recentActivities = collect([
            (object) ['message' => 'New employee John Doe joined', 'timestamp' => Carbon::now()->subHours(2)],
            (object) ['message' => 'Leave request approved for Jane Smith', 'timestamp' => Carbon::now()->subHours(4)],
            (object) ['message' => 'Performance review completed for Mike Johnson', 'timestamp' => Carbon::now()->subHours(6)],
            (object) ['message' => 'Training session scheduled for next week', 'timestamp' => Carbon::now()->subHours(8)],
        ]);

        $departmentStats = collect([
            (object) ['name' => 'Engineering', 'employee_count' => 8, 'manager_name' => 'Sarah Wilson'],
            (object) ['name' => 'Marketing', 'employee_count' => 6, 'manager_name' => 'David Brown'],
            (object) ['name' => 'Sales', 'employee_count' => 7, 'manager_name' => 'Lisa Davis'],
        ]);

        $leaveRequests = collect([
            (object) [
                'id' => 1,
                'employee' => (object) [
                    'first_name' => 'John',
                    'last_name' => 'Doe',
                    'department' => (object) ['name' => 'Engineering']
                ],
                'leave_type' => 'vacation',
                'total_days' => 5,
                'status' => 'pending'
            ],
            (object) [
                'id' => 2,
                'employee' => (object) [
                    'first_name' => 'Jane',
                    'last_name' => 'Smith',
                    'department' => (object) ['name' => 'Marketing']
                ],
                'leave_type' => 'sick',
                'total_days' => 2,
                'status' => 'pending'
            ],
        ]);

        return view('hr::dashboard.hr-team', compact('stats', 'recentActivities', 'departmentStats', 'leaveRequests'));
    }

    /**
     * Get documents that need review (review_date is approaching or past)
     */
    private function getDocumentsForReview()
    {
        $today = Carbon::today();
        $thirtyDaysFromNow = Carbon::today()->addDays(30);
        
        return Document::where('status', 'active')
            ->whereNotNull('review_date')
            ->where('review_date', '<=', $thirtyDaysFromNow)
            ->with(['uploadedBy', 'branch', 'documentable'])
            ->orderBy('review_date', 'asc')
            ->take(10)
            ->get();
    }

    /**
     * Get expiring contracts (within 30 days)
     */
    private function getExpiringContracts()
    {
        return Contract::expiring(30)
            ->with(['employee', 'department', 'position'])
            ->orderBy('end_date', 'asc')
            ->take(10)
            ->get();
    }

    /**
     * Get contracts requiring review
     */
    private function getContractsRequiringReview()
    {
        return Contract::requiresReview()
            ->with(['employee', 'department', 'position'])
            ->orderBy('next_review_date', 'asc')
            ->take(10)
            ->get();
    }

    /**
     * Get department contracts
     */
    private function getDepartmentContracts($departmentId)
    {
        return Contract::where('department_id', $departmentId)
            ->where('status', 'active')
            ->with(['employee', 'position'])
            ->orderBy('end_date', 'asc')
            ->take(10)
            ->get();
    }

    /**
     * Get employee contracts
     */
    private function getEmployeeContracts($employeeId)
    {
        return Contract::where('employee_id', $employeeId)
            ->with(['department', 'position'])
            ->orderBy('end_date', 'desc')
            ->take(5)
            ->get();
    }
}
